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
 * Tests for the Course Kit library functions, capabilities and scheduled task.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit;

use mod_coursekit\local\ai;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\task\cleanup_ailog::class)]
/**
 * Library, capability and task tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\task\cleanup_ailog
 * @covers     ::coursekit_delete_instance
 * @covers     ::coursekit_supports
 * @covers     \mod_coursekit\event\course_module_instance_list_viewed
 */
final class lib_test extends \advanced_testcase {
    /**
     * Default roles get the capabilities the documentation promises, and no more.
     */
    public function test_default_capabilities(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $module = $generator->create_module('coursekit', ['course' => $course->id]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $coursecontext = \context_course::instance($course->id);
        $modcontext = \context_module::instance($module->cmid);
        $syscontext = \context_system::instance();

        $this->assertTrue(has_capability('mod/coursekit:addinstance', $coursecontext, $teacher));
        $this->assertTrue(has_capability('mod/coursekit:useai', $modcontext, $teacher));
        $this->assertTrue(has_capability('mod/coursekit:view', $modcontext, $teacher));
        $this->assertFalse(has_capability('mod/coursekit:managetemplates', $syscontext, $teacher));
        $this->assertFalse(has_capability('mod/coursekit:viewailog', $syscontext, $teacher));

        $this->assertTrue(has_capability('mod/coursekit:view', $modcontext, $student));
        $this->assertFalse(has_capability('mod/coursekit:addinstance', $coursecontext, $student));
        $this->assertFalse(has_capability('mod/coursekit:useai', $modcontext, $student));
    }

    /**
     * Supported features.
     */
    public function test_supports(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/coursekit/lib.php');
        $this->assertTrue((bool) coursekit_supports(FEATURE_BACKUP_MOODLE2));
        $this->assertFalse(coursekit_supports(FEATURE_MOD_INTRO));
        $this->assertNull(coursekit_supports('not_a_feature'));
    }

    /**
     * Deleting a block keeps its AI record, moved to the system context.
     */
    public function test_delete_instance_keeps_ai_log(): void {
        global $DB, $CFG;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $module = $generator->create_module('coursekit', ['course' => $course->id]);
        $user = $generator->create_user();
        $logid = $DB->insert_record('coursekit_ailog', (object) [
            'userid' => $user->id,
            'contextid' => \context_module::instance($module->cmid)->id,
            'target' => 'instance',
            'targetid' => $module->id,
            'provider' => ai::PROVIDER_CORE,
            'status' => ai::STATUS_APPROVED,
            'timecreated' => time(),
        ]);

        require_once($CFG->dirroot . '/mod/coursekit/lib.php');
        $this->assertTrue(coursekit_delete_instance($module->id));

        $this->assertFalse($DB->record_exists('coursekit', ['id' => $module->id]));
        $this->assertEquals(\context_system::instance()->id, $DB->get_field('coursekit_ailog', 'contextid', ['id' => $logid]));
    }

    /**
     * The clean-up task honours the retention floor and expires stale drafts.
     */
    public function test_cleanup_task(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $base = ['userid' => $user->id, 'contextid' => \context_system::instance()->id, 'target' => 'template',
            'targetid' => 1, 'provider' => ai::PROVIDER_CORE];
        $old = $DB->insert_record('coursekit_ailog', (object) ($base + ['status' => ai::STATUS_APPROVED,
            'timecreated' => time() - 400 * DAYSECS]));
        $kept = $DB->insert_record('coursekit_ailog', (object) ($base + ['status' => ai::STATUS_APPROVED,
            'timecreated' => time() - 150 * DAYSECS]));
        $stale = $DB->insert_record('coursekit_ailog', (object) ($base + ['status' => ai::STATUS_PENDING,
            'timecreated' => time() - 2 * DAYSECS]));
        $fresh = $DB->insert_record('coursekit_ailog', (object) ($base + ['status' => ai::STATUS_PENDING,
            'timecreated' => time()]));

        // A retention below the 180-day floor is raised to the floor.
        set_config('logretention', 30, 'mod_coursekit');
        (new \mod_coursekit\task\cleanup_ailog())->execute();
        $this->assertTrue($DB->record_exists('coursekit_ailog', ['id' => $kept]));

        set_config('logretention', 365, 'mod_coursekit');
        (new \mod_coursekit\task\cleanup_ailog())->execute();
        $this->assertFalse($DB->record_exists('coursekit_ailog', ['id' => $old]));
        $this->assertTrue($DB->record_exists('coursekit_ailog', ['id' => $kept]));
        $this->assertEquals(ai::STATUS_EXPIRED, $DB->get_field('coursekit_ailog', 'status', ['id' => $stale]));
        $this->assertEquals(ai::STATUS_PENDING, $DB->get_field('coursekit_ailog', 'status', ['id' => $fresh]));
    }

    /**
     * The instance list viewed event (index.php) can be created for a course.
     */
    public function test_instance_list_viewed_event(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $sink = $this->redirectEvents();
        \mod_coursekit\event\course_module_instance_list_viewed::create([
            'context' => \context_course::instance($course->id),
        ])->trigger();
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\mod_coursekit\event\course_module_instance_list_viewed::class, $events[0]);
        $this->assertEquals($course->id, $events[0]->courseid);
    }

    /**
     * Templates read earlier in a request are refreshed after a change.
     */
    public function test_template_cache_refreshes(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = \mod_coursekit\local\template_manager::create((object) ['name' => 'T', 'category' => 'intro',
            'content' => '<p>One</p>']);
        $this->assertStringContainsString('One', \mod_coursekit\local\template_manager::get($id)->content);
        \mod_coursekit\local\template_manager::update((object) ['id' => $id, 'content' => '<p>Two</p>']);
        $this->assertStringContainsString('Two', \mod_coursekit\local\template_manager::get($id)->content);
        \mod_coursekit\local\template_manager::delete($id);
        $this->assertNull(\mod_coursekit\local\template_manager::get($id));
    }

    /**
     * Course page blocks show the latest content after an edit in the same request.
     */
    public function test_course_page_content_after_edit(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/coursekit/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('coursekit', ['course' => $course->id]);
        $DB->set_field('coursekit', 'content', '<p>First</p>', ['id' => $module->id]);
        \mod_coursekit\local\template_manager::purge_caches();
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->assertStringContainsString('First', $cm->get_formatted_content());

        $record = $DB->get_record('coursekit', ['id' => $module->id]);
        $record->content = '<p>Second</p>';
        $data = (object) ['id' => $module->id, 'coursemodule' => $module->cmid,
            'contenteditor' => ['text' => '<p>Second</p>', 'format' => FORMAT_HTML, 'itemid' => file_get_unused_draft_itemid()]];
        coursekit_save_content($data, $record);
        get_fast_modinfo(0, 0, true);
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->assertStringContainsString('Second', $cm->get_formatted_content());
    }
}
