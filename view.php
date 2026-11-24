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
 * View a Course Kit content block on its own page.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use mod_coursekit\local\ai;
use mod_coursekit\local\content;

$id = optional_param('id', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$cm = get_coursemodule_from_id('coursekit', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('coursekit', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/coursekit:view', $context);

$url = new moodle_url('/mod/coursekit/view.php', ['id' => $cm->id]);
$canedit = has_capability('moodle/course:manageactivities', $context);

if ($action === 'pull' && $canedit) {
    require_sesskey();
    $template = content::update_available($instance);
    if (!$template) {
        redirect($url);
    }
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        content::copy_from_template($instance, $template, $context);
        redirect($url, get_string('pulllatest_done', 'mod_coursekit'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    // Show the new version and warn that it replaces this course's own edits.
    $PAGE->set_url($url);
    $PAGE->set_title(format_string($instance->name));
    $PAGE->set_heading(format_string($course->fullname));
    $preview = (object) ['id' => $instance->id, 'mode' => content::MODE_LINKED, 'templateid' => $template->id,
        'content' => '', 'contentformat' => FORMAT_HTML];
    echo $OUTPUT->header();
    echo html_writer::start_div('coursekit-ui');
    echo html_writer::div(
        html_writer::tag('i', '', ['class' => 'fa-solid fa-triangle-exclamation', 'aria-hidden' => 'true']) .
        html_writer::div(
            html_writer::tag('p', get_string('pullconfirm_title', 'mod_coursekit', (int) $template->version), [
                'class' => 'mds-alert-title',
            ]) .
            html_writer::tag('p', get_string('pullconfirm_body', 'mod_coursekit'))
        ),
        'mds-alert mds-alert--warning',
        ['role' => 'alert']
    );
    echo html_writer::div(
        html_writer::link(
            new moodle_url($url, ['action' => 'pull', 'confirm' => 1, 'sesskey' => sesskey()]),
            get_string('pulllatest', 'mod_coursekit'),
            ['class' => 'mds-btn btn btn-primary']
        ) . html_writer::link($url, get_string('cancel'), ['class' => 'mds-btn btn btn-secondary']),
        'lx-actions mb-3'
    );
    echo html_writer::tag('h3', get_string('pullconfirm_preview', 'mod_coursekit'), ['class' => 'h5']);
    echo html_writer::div(content::render($preview, $context, $course), 'lx-card');
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    die();
}

coursekit_view($instance, $course, $cm, $context);

$PAGE->set_url($url);
$PAGE->set_title(format_string($course->shortname) . ': ' . format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($instance);

echo $OUTPUT->header();

if ($canedit) {
    $notices = [];
    if ($template = content::update_available($instance)) {
        $notices[] = html_writer::div(
            html_writer::tag('i', '', ['class' => 'fa-solid fa-arrows-rotate', 'aria-hidden' => 'true']) .
            html_writer::div(
                html_writer::tag(
                    'p',
                    get_string('newversionavailable', 'mod_coursekit', format_string($template->name)),
                    ['class' => 'mds-alert-title']
                ) .
                html_writer::link(
                    new moodle_url($url, ['action' => 'pull', 'sesskey' => sesskey()]),
                    get_string('pulllatest', 'mod_coursekit'),
                    ['class' => 'mds-btn btn btn-secondary btn-sm mt-2']
                )
            ),
            'mds-alert',
            ['role' => 'status']
        );
    }
    if ((int) $instance->mode === content::MODE_COPY && ai::available($context)) {
        $notices[] = html_writer::div(
            html_writer::link(
                new moodle_url('/mod/coursekit/ai.php', ['target' => 'instance', 'id' => $instance->id]),
                html_writer::tag('i', '', ['class' => 'fa-solid fa-wand-magic-sparkles', 'aria-hidden' => 'true']) . ' ' .
                get_string('ai_draftwith', 'mod_coursekit'),
                ['class' => 'mds-btn btn btn-secondary']
            ),
            'lx-actions mb-3'
        );
    }
    if ($notices) {
        echo html_writer::div(implode('', $notices), 'coursekit-ui');
    }
}

echo $OUTPUT->box(content::render($instance, $context, $course), 'generalbox');
echo $OUTPUT->footer();
