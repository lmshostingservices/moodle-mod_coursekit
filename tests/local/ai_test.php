<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Tests for AI drafting safeguards.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\local\ai::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\local\lmslabs_client::class)]
/**
 * AI safeguard tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\local\ai
 * @covers     \mod_coursekit\local\lmslabs_client
 */
final class ai_test extends \advanced_testcase {
    /**
     * Add a log entry.
     *
     * @param array $fields
     * @return \stdClass
     */
    protected function add_log(array $fields = []): \stdClass {
        global $DB, $USER;
        $log = (object) ($fields + ['userid' => $USER->id, 'contextid' => \context_system::instance()->id,
            'target' => 'template', 'targetid' => 1, 'prompt' => 'p', 'response' => '<p>Draft</p>',
            'provider' => 'core', 'status' => ai::STATUS_PENDING, 'timecreated' => time()]);
        $log->id = $DB->insert_record('coursekit_ailog', $log);
        return $log;
    }

    /**
     * The daily request limit stops new requests once reached.
     */
    public function test_daily_limit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('aidailylimit', 2, 'mod_coursekit');
        $this->assertSame(2, ai::requests_left(2));
        $this->add_log();
        $this->add_log(['timecreated' => time() - 2 * DAYSECS]);
        $this->assertSame(1, ai::requests_left(2));
        $this->add_log();
        $this->assertSame(0, ai::requests_left(2));
        $this->expectException(\moodle_exception::class);
        ai::generate(\context_system::instance(), 'prompt', 'newtemplate', 0);
    }

    /**
     * Approval records the published text and whether the reviewer changed the draft.
     */
    public function test_close_records_review(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $unchanged = $this->add_log();
        ai::close($unchanged, ai::STATUS_APPROVED, 0, "<p>Draft</p>\n");
        $changed = $this->add_log();
        ai::close($changed, ai::STATUS_APPROVED, 0, '<p>Draft, checked and fixed</p>');
        $this->assertEquals(0, $DB->get_field('coursekit_ailog', 'edited', ['id' => $unchanged->id]));
        $this->assertEquals(1, $DB->get_field('coursekit_ailog', 'edited', ['id' => $changed->id]));
        $final = $DB->get_field('coursekit_ailog', 'finalcontent', ['id' => $changed->id]);
        $this->assertSame('<p>Draft, checked and fixed</p>', $final);
        $stats = ai::oversight_stats();
        $this->assertSame(2, $stats['approved']);
        $this->assertSame(50, $stats['percent']);
    }

    /**
     * Stale drafts expire rather than being recorded as rejected.
     */
    public function test_cleanup_expires_drafts(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $stale = $this->add_log(['timecreated' => time() - 2 * DAYSECS]);
        $old = $this->add_log(['timecreated' => time() - 400 * DAYSECS]);
        (new \mod_coursekit\task\cleanup_ailog())->execute();
        $this->assertSame(ai::STATUS_EXPIRED, $DB->get_field('coursekit_ailog', 'status', ['id' => $stale->id]));
        $this->assertFalse($DB->record_exists('coursekit_ailog', ['id' => $old->id]));
    }

    /**
     * The LMS Labs API key is only ever sent over https.
     */
    public function test_lmslabs_requires_https(): void {
        $this->resetAfterTest();
        set_config('lmslabsapikey', 'secret', 'mod_coursekit');
        set_config('lmslabsapiurl', 'http://api.example.com', 'mod_coursekit');
        $this->assertFalse(lmslabs_client::configured());
        set_config('lmslabsapiurl', 'https://api.example.com', 'mod_coursekit');
        $this->assertTrue(lmslabs_client::configured());
        $this->assertFalse(lmslabs_client::valid_url('https://'));
    }

    /**
     * An empty API URL means the live LMS Labs service, so only the API key is needed.
     */
    public function test_lmslabs_defaults_to_live_service(): void {
        $this->resetAfterTest();
        $this->assertFalse(lmslabs_client::configured());
        set_config('lmslabsapikey', 'secret', 'mod_coursekit');
        $this->assertTrue(lmslabs_client::configured());
        $this->assertSame('/api/moodle/coursekit/generate', lmslabs_client::PATH_GENERATE);
        $this->assertSame('/api/moodle/credits', lmslabs_client::PATH_CREDITS);
    }

    /**
     * Generate reads the LMS Labs Moodle plugin answer: content, credits used and the new balance.
     */
    public function test_lmslabs_generate_reads_answer(): void {
        $this->resetAfterTest();
        set_config('lmslabsapikey', 'secret', 'mod_coursekit');
        \curl::mock_response(json_encode([
            'success' => true, 'content' => '<p>Hello</p>', 'creditsUsed' => 2, 'creditsRemaining' => 98,
            'model' => 'claude-sonnet-5-5',
        ]));
        $result = lmslabs_client::generate('Write a welcome.');
        $this->assertSame('<p>Hello</p>', $result['content']);
        $this->assertSame(2, $result['credits']);
        $this->assertSame(98, $result['balance']);
        $this->assertSame('claude-sonnet-5-5', $result['model']);
        $this->assertSame(98, lmslabs_client::balance(), 'The balance from the last answer is cached.');
    }

    /**
     * Running out of credits is a 200 answer with INSUFFICIENT_CREDITS, and gets a clear message.
     */
    public function test_lmslabs_insufficient_credits(): void {
        $this->resetAfterTest();
        set_config('lmslabsapikey', 'secret', 'mod_coursekit');
        \curl::mock_response(json_encode([
            'success' => false, 'error' => 'INSUFFICIENT_CREDITS', 'purchaseUrl' => 'https://lms-labs.com/pricing',
        ]));
        try {
            lmslabs_client::generate('Write a welcome.');
            $this->fail('Expected an exception.');
        } catch (\moodle_exception $e) {
            $this->assertSame('lmslabs_nocredits', $e->errorcode);
        }
    }

    /**
     * The balance endpoint answers {success, credits, isUnlimited}; unlimited sites show as unlimited.
     */
    public function test_lmslabs_balance_and_unlimited(): void {
        $this->resetAfterTest();
        set_config('lmslabsapikey', 'secret', 'mod_coursekit');
        \curl::mock_response(json_encode(['success' => true, 'credits' => 40, 'isUnlimited' => false]));
        $this->assertSame(40, lmslabs_client::balance());

        \cache::make('mod_coursekit', 'credits')->purge();
        \curl::mock_response(json_encode(['success' => true, 'credits' => 999999, 'isUnlimited' => true]));
        $this->assertSame(lmslabs_client::UNLIMITED, lmslabs_client::balance());

        \cache::make('mod_coursekit', 'credits')->purge();
        \curl::mock_response(json_encode(['success' => true, 'credits' => -1]));
        $this->assertSame(lmslabs_client::UNLIMITED, lmslabs_client::balance());

        \cache::make('mod_coursekit', 'credits')->purge();
        \curl::mock_response(json_encode(['success' => false, 'error' => 'Invalid credentials']));
        $this->assertNull(lmslabs_client::balance(), 'A refused key shows no balance instead of an error.');
    }
}
