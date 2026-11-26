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
 * Backup and restore tests for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit;

use backup;
use backup_controller;
use mod_coursekit\local\content;
use mod_coursekit\local\template_manager;
use restore_controller;
use restore_dbops;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_coursekit_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_coursekit_activity_structure_step::class)]
/**
 * Backup and restore tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_coursekit_activity_structure_step
 * @covers     \restore_coursekit_activity_structure_step
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Back up a course and restore it as a new course.
     *
     * @param \stdClass $course
     * @return int New course id.
     */
    protected function backup_and_restore(\stdClass $course): int {
        global $USER, $CFG;
        $CFG->backup_file_logger_level = backup::LOG_NONE;
        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourseid = restore_dbops::create_new_course($course->fullname, $course->shortname . '_2', $course->category);
        $rc = new restore_controller(
            $backupid,
            $newcourseid,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newcourseid;
    }

    /**
     * Linked blocks stay linked, copies keep their own content and files.
     */
    public function test_backup_restore_same_site(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Coxswain essentials', 'shortname' => 'CX1']);
        $templateid = template_manager::create((object) ['name' => 'T', 'category' => 'intro', 'content' => '<p>Linked v1</p>']);
        $linked = $generator->create_module('coursekit', ['course' => $course->id, 'name' => 'Linked',
            'templateid' => $templateid, 'mode' => content::MODE_LINKED]);
        $copy = $generator->create_module('coursekit', ['course' => $course->id, 'name' => 'Copy', 'display' => 1]);
        $DB->set_field('coursekit', 'content', '<p>Own words <img src="@@PLUGINFILE@@/pic.png" alt="x"></p>', ['id' => $copy->id]);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_module::instance($copy->cmid)->id,
            'component' => 'mod_coursekit',
            'filearea' => content::FILEAREA,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'pic.png',
        ], 'not really a png');

        $newcourseid = $this->backup_and_restore($course);

        $restored = $DB->get_records('coursekit', ['course' => $newcourseid], 'name');
        $this->assertCount(2, $restored);
        $byname = [];
        foreach ($restored as $record) {
            $byname[$record->name] = $record;
        }
        $this->assertEquals(content::MODE_LINKED, $byname['Linked']->mode);
        $this->assertEquals($templateid, $byname['Linked']->templateid);
        $this->assertEquals(content::MODE_COPY, $byname['Copy']->mode);
        $this->assertEquals(1, $byname['Copy']->display);
        $this->assertStringContainsString('Own words', $byname['Copy']->content);

        $cm = get_coursemodule_from_instance('coursekit', $byname['Copy']->id, $newcourseid, false, MUST_EXIST);
        $files = get_file_storage()->get_area_files(
            \context_module::instance($cm->id)->id,
            'mod_coursekit',
            content::FILEAREA,
            0,
            'filename',
            false
        );
        $this->assertCount(1, $files);
        $this->assertSame('pic.png', reset($files)->get_filename());

        // The restored linked block follows later template changes.
        template_manager::update((object) ['id' => $templateid, 'content' => '<p>Linked v2</p>']);
        $linkedcm = get_coursemodule_from_instance('coursekit', $byname['Linked']->id, $newcourseid, false, MUST_EXIST);
        $html = content::render($byname['Linked'], \context_module::instance($linkedcm->id), get_course($newcourseid));
        $this->assertStringContainsString('Linked v2', $html);
    }

    /**
     * A block whose template is gone on restore becomes a copy that keeps its snapshot.
     */
    public function test_restore_without_template(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $templateid = template_manager::create((object) ['name' => 'T', 'category' => 'intro', 'content' => '<p>Snapshot</p>']);
        $generator->create_module('coursekit', ['course' => $course->id, 'templateid' => $templateid,
            'mode' => content::MODE_LINKED]);

        // Back up first, then remove the template before restoring.
        global $USER, $CFG;
        $CFG->backup_file_logger_level = backup::LOG_NONE;
        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $DB->delete_records('coursekit_template', ['id' => $templateid]);

        $newcourseid = restore_dbops::create_new_course('Restored', 'R1', $course->category);
        $rc = new restore_controller(
            $backupid,
            $newcourseid,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('coursekit', ['course' => $newcourseid], '*', MUST_EXIST);
        $this->assertEquals(content::MODE_COPY, $restored->mode);
        $cm = get_coursemodule_from_instance('coursekit', $restored->id, $newcourseid, false, MUST_EXIST);
        $html = content::render($restored, \context_module::instance($cm->id), get_course($newcourseid));
        $this->assertStringContainsString('Snapshot', $html);
    }
}
