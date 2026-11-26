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
 * Tests for Bring your own AI in Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\local\ai::class)]
/**
 * Bring your own AI tests: licence, routing, prompt parity, logging and the 1.2 transition.
 *
 * Tests that need the shared engine are skipped when AI Grader Central Config 1.1.0 is not installed.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\local\ai
 */
final class byok_test extends \advanced_testcase {
    /** @var string Ed25519 secret key used to sign test licences. */
    protected $secret = '';

    /**
     * Reset, and point the engine's licence check at a test key pair when it is installed.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        unset($GLOBALS['local_aiconfig_byok_mock']);
        if (ai::engine_installed()) {
            $pair = sodium_crypto_sign_keypair();
            $this->secret = sodium_crypto_sign_secretkey($pair);
            set_config('testpublickey', base64_encode(sodium_crypto_sign_publickey($pair)), 'local_aiconfig');
        }
    }

    /**
     * Remove the HTTP mock.
     */
    protected function tearDown(): void {
        unset($GLOBALS['local_aiconfig_byok_mock']);
        parent::tearDown();
    }

    /**
     * Skip a test that needs the shared engine.
     */
    protected function require_engine(): void {
        if (!ai::engine_installed()) {
            $this->markTestSkipped('AI Grader Central Config 1.1.0 or later is not installed.');
        }
    }

    /**
     * Install a signed licence key for this site.
     *
     * @param array $overrides Payload fields to change.
     */
    protected function install_licence(array $overrides = []): void {
        $payload = json_encode($overrides + [
            'v' => 1, 'id' => 'lic_test', 'site' => \local_aiconfig\byok\licence::site_host(), 'plan' => 'pro',
            'learners' => 0, 'aicredits' => false, 'byok' => true, 'products' => ['*'], 'sub' => 'sub_test',
            'term' => 'year', 'exp' => time() + 300 * DAYSECS, 'iat' => time(),
        ]);
        $b64 = fn(string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        set_config(
            'licencekey',
            $b64($payload) . '.' . $b64(sodium_crypto_sign_detached($payload, $this->secret)),
            'local_aiconfig'
        );
    }

    /**
     * Turn on AI drafting with Bring your own AI, an approved design system and an Anthropic key.
     */
    protected function setup_own_key(): void {
        set_config('enableai', 1, 'mod_coursekit');
        set_config('aiprovider', ai::PROVIDER_BYOK, 'mod_coursekit');
        design_system::approve(get_admin()->id);
        set_config('src_text', 'ownkey', 'local_aiconfig');
        set_config('vendor_text', 'anthropic', 'local_aiconfig');
        set_config('key_anthropic', 'sk-test', 'local_aiconfig');
    }

    /**
     * New sites start on LMS Labs credits; anything unknown is read as credits.
     */
    public function test_provider_defaults_to_credits(): void {
        unset_config('aiprovider', 'mod_coursekit');
        $this->assertSame(ai::PROVIDER_LMSLABS, ai::provider());
        set_config('aiprovider', 'core', 'mod_coursekit');
        $this->assertSame(ai::PROVIDER_LMSLABS, ai::provider());
        set_config('aiprovider', 'byok', 'mod_coursekit');
        $this->assertSame(ai::PROVIDER_BYOK, ai::provider());
    }

    /**
     * Own-AI calls get exactly the prompt LMS Labs credits get, split into system and request.
     */
    public function test_split_prompt_matches_credits_prompt(): void {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Coxswain Grade 1', 'shortname' => 'COX1']);
        foreach (template_manager::get_categories() as $category => $name) {
            $prompt = ai::build_prompt("Write a welcome.\n\nKeep it short.", $category, $course);
            [$system, $user] = ai::split_prompt($prompt);
            $this->assertSame($prompt, $system . "\n\n" . $user);
            $this->assertSame(get_string('ai_prompt_preamble', 'mod_coursekit'), $system);
            $this->assertStringContainsString('Coxswain Grade 1', $user);
            $this->assertStringEndsWith('Keep it short.', $user);
        }
        $this->assertSame(['', 'one block'], ai::split_prompt('one block'));
    }

    /**
     * Without a licence, Bring your own AI is unavailable and says why; credits are untouched.
     */
    public function test_no_licence_explains_and_never_uses_own_key(): void {
        set_config('moodleaiuntil', 0, 'mod_coursekit');
        if (ai::engine_installed()) {
            $this->setup_own_key();
        } else {
            set_config('enableai', 1, 'mod_coursekit');
            set_config('aiprovider', ai::PROVIDER_BYOK, 'mod_coursekit');
            design_system::approve(get_admin()->id);
        }
        $this->assertNull(ai::byok_route());
        $this->assertFalse(ai::enabled());
        $expected = ai::engine_installed() ? 'byok_licence_nokey' : 'byok_noengine';
        $this->assertSame(get_string($expected, 'mod_coursekit'), ai::unavailable_reason());
        $this->assertFalse(ai::available(\context_system::instance()));
    }

    /**
     * A Completion Coach only licence does not cover Course Kit.
     */
    public function test_coach_only_licence_does_not_cover_course_kit(): void {
        $this->require_engine();
        $this->setup_own_key();
        $this->install_licence(['products' => ['local_lmslabs_coach'], 'plan' => 'pro']);
        $this->assertNull(ai::byok_route());
        $this->assertSame(get_string('byok_licence_notcovered', 'mod_coursekit'), ai::unavailable_reason());
        $this->install_licence(['products' => ['mod_coursekit']]);
        $this->assertSame('engine', ai::byok_route());
    }

    /**
     * Text left on LMS Labs credits in the shared settings is reported, not silently charged.
     */
    public function test_text_on_credits_in_engine_is_explained(): void {
        $this->require_engine();
        $this->setup_own_key();
        $this->install_licence();
        set_config('src_text', 'credits', 'local_aiconfig');
        $this->assertNull(ai::byok_route());
        $this->assertSame(get_string('byok_textcredits', 'mod_coursekit'), ai::unavailable_reason());
        set_config('src_text', 'ownkey', 'local_aiconfig');
        unset_config('key_anthropic', 'local_aiconfig');
        $this->assertSame(get_string('byok_notready', 'mod_coursekit'), ai::unavailable_reason());
    }

    /**
     * A licensed draft goes from this site to the provider, passes the design system check and is logged.
     */
    public function test_generate_with_own_key(): void {
        global $DB;
        $this->require_engine();
        $this->setup_own_key();
        $this->install_licence();
        $this->assertTrue(ai::available(\context_system::instance()));
        $this->assertSame(ai::POLICY_PREFERENCES[1], ai::policy_preference());
        $this->assertSame(get_string('ai_policy_byok', 'mod_coursekit'), ai::policy_text());

        $seen = [];
        $GLOBALS['local_aiconfig_byok_mock'] = function ($url, $headers, $body) use (&$seen) {
            $seen = ['url' => $url, 'headers' => $headers, 'body' => $body];
            $html = '<h2>Welcome</h2><p style="color:red">Hello {coursefullname}</p><script>alert(1)</script>';
            return ['content' => [['type' => 'text', 'text' => $html]]];
        };
        $prompt = ai::build_prompt('Write a welcome.', 'intro', null);
        $logid = ai::generate(\context_system::instance(), $prompt, 'newtemplate', 0);

        $this->assertSame(\local_aiconfig\byok\provider\anthropic::ENDPOINT, $seen['url']);
        $this->assertContains('x-api-key: sk-test', $seen['headers']);
        [$system, $user] = ai::split_prompt($prompt);
        $this->assertStringStartsWith($system, $seen['body']['system']);
        $this->assertSame($user, $seen['body']['messages'][0]['content'][0]['text']);

        $log = $DB->get_record('coursekit_ailog', ['id' => $logid], '*', MUST_EXIST);
        $this->assertSame(ai::PROVIDER_BYOK, $log->provider);
        $this->assertSame('anthropic: claude-sonnet-5-5', $log->model);
        $this->assertSame(0, (int) $log->credits);
        $this->assertSame(ai::STATUS_PENDING, $log->status);
        $this->assertStringNotContainsString('<script', $log->response);
        $this->assertStringNotContainsString('sk-test', $log->prompt . $log->response . $log->model);
    }

    /**
     * Provider errors are logged as failed and shown to the teacher, with no credits fallback.
     */
    public function test_provider_error_is_logged_as_failed(): void {
        global $DB;
        $this->require_engine();
        $this->setup_own_key();
        $this->install_licence();
        $GLOBALS['local_aiconfig_byok_mock'] = function () {
            throw new \moodle_exception('byok_callfailed', 'local_aiconfig', '', (object) [
                'vendor' => 'Anthropic', 'detail' => 'overloaded',
            ]);
        };
        try {
            ai::generate(\context_system::instance(), ai::build_prompt('x', 'intro', null), 'newtemplate', 0);
            $this->fail('Expected an exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('byok_callfailed', $e->errorcode);
        }
        $this->assertSame(1, $DB->count_records('coursekit_ailog', ['status' => ai::STATUS_FAILED, 'provider' => 'byok']));
    }

    /**
     * After the paid period ends, drafting keeps working through the 14-day grace period, then stops.
     */
    public function test_grace_period_then_lapse(): void {
        $this->require_engine();
        $this->setup_own_key();
        $this->install_licence(['exp' => time() - 3 * DAYSECS]);
        $this->assertSame('engine', ai::byok_route());
        $panel = ai::licence_panel(ai::PROVIDER_BYOK);
        $this->assertTrue($panel['active']);
        $this->assertTrue($panel['ingrace']);
        $this->assertNotEmpty($panel['graceuntil']);

        $this->install_licence(['exp' => time() - 20 * DAYSECS]);
        $this->assertNull(ai::byok_route());
        $this->assertSame(get_string('byok_licence_expired', 'mod_coursekit'), ai::unavailable_reason());
        $this->assertFalse(ai::licence_panel(ai::PROVIDER_BYOK)['active']);
    }

    /**
     * Sites upgraded from 1.2 with Moodle AI only keep the direct route until the transition date.
     */
    public function test_transition_period_ends(): void {
        set_config('enableai', 1, 'mod_coursekit');
        set_config('aiprovider', ai::PROVIDER_BYOK, 'mod_coursekit');
        set_config('moodleaiuntil', time() - 1, 'mod_coursekit');
        $this->assertNull(ai::byok_route());
        $this->assertFalse(ai::licence_panel(ai::PROVIDER_BYOK)['transition']);
    }

    /**
     * Each provider has its own policy acceptance, so switching provider asks again.
     */
    public function test_policy_is_per_provider(): void {
        global $USER;
        set_config('aiprovider', ai::PROVIDER_LMSLABS, 'mod_coursekit');
        ai::accept_policy($USER->id, \context_system::instance()->id);
        $this->assertTrue(ai::policy_accepted($USER->id));
        set_config('aiprovider', ai::PROVIDER_BYOK, 'mod_coursekit');
        set_config('moodleaiuntil', 0, 'mod_coursekit');
        $this->assertFalse(ai::policy_accepted($USER->id));
        ai::accept_policy($USER->id, \context_system::instance()->id);
        $this->assertTrue(ai::policy_accepted($USER->id));
    }
}
