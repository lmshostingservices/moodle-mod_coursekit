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
 * List the Course Kit content blocks in a course.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_course_login($course, true);
$PAGE->set_pagelayout('incourse');

\mod_coursekit\event\course_module_instance_list_viewed::create([
    'context' => context_course::instance($course->id),
])->trigger();

$PAGE->set_url('/mod/coursekit/index.php', ['id' => $course->id]);
$PAGE->set_title(format_string($course->shortname) . ': ' . get_string('modulenameplural', 'mod_coursekit'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(get_string('modulenameplural', 'mod_coursekit'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_coursekit'));

$modinfo = get_fast_modinfo($course);
$rows = [];
foreach ($modinfo->get_instances_of('coursekit') as $cm) {
    if (!$cm->uservisible) {
        continue;
    }
    $rows[] = [
        get_section_name($course, $cm->sectionnum),
        html_writer::link(new moodle_url('/mod/coursekit/view.php', ['id' => $cm->id]), $cm->get_formatted_name()),
    ];
}
if (!$rows) {
    notice(get_string('noblocks', 'mod_coursekit'), new moodle_url('/course/view.php', ['id' => $course->id]));
}
$table = new html_table();
$table->head = [get_string('section'), get_string('name')];
$table->data = $rows;
echo html_writer::table($table);
echo $OUTPUT->footer();
