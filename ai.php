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
 * Draft content with AI, then review and approve it before anything is published.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_coursekit\local\ai;
use mod_coursekit\local\content;
use mod_coursekit\local\design_system;
use mod_coursekit\local\template_manager;

$target = required_param('target', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$logid = optional_param('logid', 0, PARAM_INT);

$course = null;
$instance = null;
$template = null;
$category = 'custom';

switch ($target) {
    case 'instance':
        $instance = $DB->get_record('coursekit', ['id' => $id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('coursekit', $instance->id, 0, false, MUST_EXIST);
        $course = get_course($cm->course);
        require_login($course, false, $cm);
        $context = context_module::instance($cm->id);
        require_capability('moodle/course:manageactivities', $context);
        $returnurl = new moodle_url('/mod/coursekit/view.php', ['id' => $cm->id]);
        $targetname = get_string('ai_target_instance', 'mod_coursekit', format_string($instance->name));
        if ($instance->templateid && ($t = template_manager::get((int) $instance->templateid))) {
            $category = $t->category;
        }
        if ((int) $instance->mode !== content::MODE_COPY) {
            throw new moodle_exception('invalidaccess');
        }
        $filecontext = $context;
        $filearea = content::FILEAREA;
        $PAGE->set_url(new moodle_url('/mod/coursekit/ai.php', ['target' => $target, 'id' => $id]));
        break;
    case 'template':
    case 'newtemplate':
        require_login();
        $context = context_system::instance();
        require_capability('mod/coursekit:managetemplates', $context);
        $returnurl = new moodle_url('/mod/coursekit/admin.php', ['tab' => 'templates']);
        if ($target === 'template') {
            $template = template_manager::get($id);
            if (!$template) {
                throw new moodle_exception('invalidrecord', 'error', $returnurl);
            }
            $category = $template->category;
            $targetname = get_string('ai_target_template', 'mod_coursekit', format_string($template->name));
        } else {
            $id = 0;
            $targetname = get_string('ai_target_newtemplate', 'mod_coursekit');
        }
        $filecontext = $context;
        $filearea = template_manager::FILEAREA;
        $PAGE->set_context($context);
        $PAGE->set_pagelayout('admin');
        $PAGE->set_url(new moodle_url('/mod/coursekit/ai.php', ['target' => $target, 'id' => $id]));
        $PAGE->navbar->add(get_string('library', 'mod_coursekit'), $returnurl);
        break;
    default:
        throw new moodle_exception('invalidparameter', 'debug');
}

$PAGE->set_title(get_string('ai_draftwith', 'mod_coursekit'));
$PAGE->set_heading($course ? format_string($course->fullname) : get_string('pluginname', 'mod_coursekit'));
if (!$course) {
    $PAGE->navbar->add(get_string('ai_draftwith', 'mod_coursekit'));
}
$pageurl = $PAGE->url;

// Print the page header with the plugin hero.
$printhead = function (string $eyebrow, string $title) use ($OUTPUT) {
    echo $OUTPUT->header();
    echo html_writer::start_div('coursekit-ui');
    echo html_writer::div(html_writer::div(
        html_writer::tag('p', $eyebrow, ['class' => 'lx-eyebrow']) .
        html_writer::tag('h2', $title, ['class' => 'mb-0'])
    ), 'lx-hero');
};
$alert = fn(string $tone, string $icon, string $title, string $body) => html_writer::div(
    html_writer::tag('i', '', ['class' => 'fa-solid ' . $icon, 'aria-hidden' => 'true']) .
    html_writer::div(html_writer::tag('p', $title, ['class' => 'mds-alert-title']) . html_writer::tag('p', $body)),
    'mds-alert' . ($tone ? ' mds-alert--' . $tone : ''),
    ['role' => 'status']
);

if (!ai::available($context)) {
    $printhead($targetname, get_string('ai_draftwith', 'mod_coursekit'));
    echo $alert(
        'warning',
        'fa-triangle-exclamation',
        get_string('ai_notready', 'mod_coursekit'),
        ai::unavailable_reason() ?? get_string('nopermissions', 'error', get_string('coursekit:useai', 'mod_coursekit'))
    );
    echo html_writer::link($returnurl, get_string('back'), ['class' => 'mds-btn btn btn-secondary']);
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    die();
}

$editoroptions = template_manager::editor_options($filecontext);

// Step 2: review the draft.
if ($logid) {
    $log = ai::get_pending($logid, $target, $id);
    $form = new \mod_coursekit\form\ai_review_form($pageurl, [
        'target' => $target, 'id' => $id, 'logid' => $logid, 'editoroptions' => $editoroptions,
    ]);
    if ($form->is_cancelled()) {
        ai::close($log, ai::STATUS_REJECTED);
        redirect($returnurl, get_string('ai_discarded', 'mod_coursekit'));
    }
    if ($data = $form->get_data()) {
        $now = time();
        $aifields = ['aiassisted' => 1, 'aiapprovedby' => $USER->id, 'aiapprovedat' => $now];
        if ($target === 'instance') {
            $data = file_postupdate_standard_editor(
                $data,
                'content',
                $editoroptions,
                $filecontext,
                'mod_coursekit',
                $filearea,
                0
            );
            // The reviewer may add their own images or media, but the result still follows the design system.
            [$data->content, $removed] = design_system::enforce($data->content, true);
            $DB->update_record('coursekit', (object) (['id' => $instance->id, 'content' => $data->content,
                'contentformat' => $data->contentformat, 'timemodified' => $now] + $aifields));
            template_manager::purge_caches();
            ai::close($log, ai::STATUS_APPROVED, 0, $data->content);
        } else {
            if ($target === 'newtemplate') {
                $id = template_manager::create((object) ['name' => $data->name, 'category' => $data->category,
                    'content' => '', 'enabled' => 0]);
            }
            $data = file_postupdate_standard_editor(
                $data,
                'content',
                $editoroptions,
                $filecontext,
                'mod_coursekit',
                $filearea,
                $id
            );
            [$data->content, $removed] = design_system::enforce($data->content, true);
            template_manager::update((object) (['id' => $id, 'content' => $data->content,
                'contentformat' => $data->contentformat] + $aifields));
            ai::close($log, ai::STATUS_APPROVED, $id, $data->content);
            if ($target === 'newtemplate') {
                $returnurl = new moodle_url('/mod/coursekit/preview.php', ['id' => $id]);
            }
        }
        $message = get_string('ai_approved', 'mod_coursekit');
        if ($removed) {
            $message .= ' ' . get_string('ds_removedonapprove', 'mod_coursekit', $removed);
        }
        redirect($returnurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $draftitemid = file_get_submitted_draft_itemid('content_editor');
    file_prepare_draft_area($draftitemid, null, 'mod_coursekit', $filearea, null, $editoroptions);
    $form->set_data([
        'content_editor' => ['text' => $log->response, 'format' => FORMAT_HTML, 'itemid' => $draftitemid],
        'category' => optional_param('category', $category, PARAM_ALPHA),
    ]);

    $printhead($targetname, get_string('ai_review', 'mod_coursekit'));
    echo $alert(
        'warning',
        'fa-user-pen',
        get_string('ai_reviewnotice', 'mod_coursekit'),
        get_string('ai_review_help', 'mod_coursekit')
    );
    $preview = content::apply_placeholders(
        $log->response,
        $course ? content::placeholder_values($course) : content::sample_values()
    );
    if ($course) {
        $preview = content::apply_outcomes($preview, $course);
    }
    $preview = content::format($preview, FORMAT_HTML, $context);
    $badges = html_writer::span(html_writer::tag('i', '', ['class' => 'fa-solid fa-palette', 'aria-hidden' => 'true']) .
        get_string('ds_checked', 'mod_coursekit', (int) $log->sanitised), 'mds-badge mds-badge--info');
    if ($log->credits) {
        $badges .= ' ' . html_writer::span(
            get_string('creditsused', 'mod_coursekit', (int) $log->credits),
            'mds-badge mds-badge--secondary'
        );
    }
    echo html_writer::div(
        html_writer::div(html_writer::tag('h3', get_string('ds_preview', 'mod_coursekit'), ['class' => 'h5 mb-0']) .
            html_writer::div($badges), 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-3') .
        html_writer::div(content::wrap($preview, (object) ['aiassisted' => true, 'aiapprovedby' => 0,
            'aiapprovedat' => 0]), 'lx-canvas'),
        'lx-card mb-4'
    );
    echo html_writer::start_div('lx-card');
    $form->display();
    echo html_writer::end_div();
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    die();
}

// Step 1: the brief.
$needpolicy = !ai::policy_accepted($USER->id);
$form = new \mod_coursekit\form\ai_brief_form($pageurl, [
    'target' => $target, 'id' => $id, 'showcategory' => $target === 'newtemplate', 'needpolicy' => $needpolicy,
]);
if ($form->is_cancelled()) {
    redirect($returnurl);
}
$error = '';
if ($data = $form->get_data()) {
    if ($needpolicy && !empty($data->acceptpolicy)) {
        ai::accept_policy($USER->id, $context->id);
    }
    if ($target === 'newtemplate' && !empty($data->category)) {
        $category = $data->category;
    }
    $prompt = ai::build_prompt($data->brief, $category, $course);
    try {
        $newlogid = ai::generate($context, $prompt, $target, $id);
        redirect(new moodle_url($pageurl, ['logid' => $newlogid, 'category' => $category]));
    } catch (moodle_exception $e) {
        $error = $e->getMessage();
    }
}

$printhead($targetname, get_string('ai_draftwith', 'mod_coursekit'));
if ($error !== '') {
    echo $alert('warning', 'fa-triangle-exclamation', get_string('error'), s($error));
}
$noticebody = get_string('ai_notice_body', 'mod_coursekit');
if ($literacyurl = get_config('mod_coursekit', 'ailiteracyurl')) {
    $noticebody .= ' ' . html_writer::link($literacyurl, get_string('ai_literacy_link', 'mod_coursekit'));
}
$left = ai::requests_left($USER->id);
if ($left !== null) {
    $noticebody .= ' ' . get_string('ai_requestsleft', 'mod_coursekit', $left);
}
echo $alert('', 'fa-circle-info', get_string('ai_notice_title', 'mod_coursekit'), $noticebody);
if ($needpolicy) {
    echo html_writer::div(
        html_writer::tag('h3', get_string('ai_policy_title', 'mod_coursekit'), ['class' => 'h5']) .
        html_writer::div(format_text(ai::policy_text(), FORMAT_HTML, ['context' => $context]), 'lx-policy'),
        'lx-card mb-4',
        ['id' => 'coursekit-aipolicy']
    );
}
$names = array_map(fn($c) => get_string('ds_c_' . $c, 'mod_coursekit'), design_system::enabled_components());
echo html_writer::div(
    html_writer::tag('i', '', ['class' => 'fa-solid fa-palette', 'aria-hidden' => 'true']) .
    html_writer::div(html_writer::tag('p', get_string('ds_willuse', 'mod_coursekit'), ['class' => 'mds-alert-title']) .
        html_writer::tag('p', implode(', ', $names))),
    'mds-alert mds-alert--success'
);
echo html_writer::start_div('lx-card');
$form->display();
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
