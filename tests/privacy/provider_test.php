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
 * Privacy provider tests.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\privacy\provider::class)]
/**
 * Privacy provider tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Export and delete AI log data for a user.
     */
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $module = $this->getDataGenerator()->create_module('coursekit', ['course' => $course->id]);
        $context = \context_module::instance($module->cmid);
        $DB->insert_record('coursekit_ailog', (object) ['userid' => $user->id, 'contextid' => $context->id,
            'target' => 'instance', 'targetid' => $module->id, 'prompt' => 'Brief', 'response' => '<p>Draft</p>',
            'provider' => 'core', 'status' => 'approved', 'reviewedby' => $user->id, 'timecreated' => time()]);
        $DB->set_field('coursekit', 'aiapprovedby', $user->id, ['id' => $module->id]);

        $contextlist = provider::get_contexts_for_userid($user->id);
        $this->assertContains((int) $context->id, array_map('intval', $contextlist->get_contextids()));

        $approved = new approved_contextlist($user, 'mod_coursekit', [$context->id]);
        provider::export_user_data($approved);
        $this->assertTrue(writer::with_context($context)->has_any_data());

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('coursekit_ailog', ['userid' => $user->id]));
        $this->assertEquals(0, $DB->get_field('coursekit', 'aiapprovedby', ['id' => $module->id]));
    }
}
