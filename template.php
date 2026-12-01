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
 * Template studio: create or edit a library template.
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

$id = optional_param('id', 0, PARAM_INT);
$from = optional_param('from', 0, PARAM_INT);
$start = optional_param('start', '', PARAM_ALPHA);
$category = optional_param('category', 'custom', PARAM_ALPHA);

require_login();
$context = context_system::instance();
require_capability('mod/coursekit:managetemplates', $context);

$url = new moodle_url('/mod/coursekit/template.php', ['id' => $id, 'from' => $from, 'start' => $start ?: null]);
$returnurl = new moodle_url('/mod/coursekit/admin.php', ['tab' => 'templates']);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$title = get_string($id ? 'edittemplate' : 'addtemplate', 'mod_coursekit');
$PAGE->set_title($title);
$PAGE->set_heading(get_string('pluginname', 'mod_coursekit'));
$PAGE->navbar->add(get_string('library', 'mod_coursekit'), $returnurl);
$PAGE->navbar->add($title);
$categories = template_manager::get_categories();

// Step 1 for a new template: choose how to start. Submitted forms are checked with sesskey() by moodleform's get_data().
if (!$id && !$from && $start === '' && !data_submitted()) {
    $starters = [];
    foreach (template_manager::get_all(null, true) as $t) {
        $starters[] = [
            'name' => format_string($t->name),
            'description' => format_string($t->description),
            'category' => $t->category,
            'categoryname' => $categories[$t->category] ?? '',
            'icon' => template_manager::ICONS[$t->category] ?? 'fa-shapes',
            'url' => (new moodle_url('/mod/coursekit/template.php', ['from' => $t->id]))->out(false),
            'previewurl' => (new moodle_url('/mod/coursekit/preview.php', ['id' => $t->id]))->out(false),
        ];
    }
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('mod_coursekit/template_start', [
        'blankurl' => (new moodle_url('/mod/coursekit/template.php', ['start' => 'blank', 'category' => $category]))
            ->out(false),
        'aiurl' => ai::available($context)
            ? (new moodle_url('/mod/coursekit/ai.php', ['target' => 'newtemplate', 'id' => 0]))->out(false) : '',
        'starters' => $starters,
        'returnurl' => $returnurl->out(false),
    ]);
    echo $OUTPUT->footer();
    die();
}

$options = template_manager::editor_options($context);
if ($id) {
    $template = template_manager::get($id);
    if (!$template) {
        throw new moodle_exception('invalidrecord', 'error', $returnurl);
    }
    $sourceitem = $id;
} else if ($from && ($source = template_manager::get($from))) {
    $template = (object) [
        'id' => 0,
        'name' => get_string('duplicatesuffix', 'mod_coursekit', $source->name),
        'category' => $source->category,
        'description' => $source->description,
        'content' => $source->content,
        'contentformat' => $source->contentformat,
        'enabled' => 1,
        'aiassisted' => $source->aiassisted,
    ];
    $sourceitem = $from;
} else {
    $template = (object) ['id' => 0, 'name' => '', 'category' => $category, 'description' => '', 'content' => '',
        'contentformat' => FORMAT_HTML, 'enabled' => 1, 'aiassisted' => 0];
    $sourceitem = null;
}
$template = file_prepare_standard_editor(
    $template,
    'content',
    $options,
    $context,
    'mod_coursekit',
    template_manager::FILEAREA,
    $sourceitem
);

$form = new \mod_coursekit\form\template_form($url);
$form->set_data($template);

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    if (!$data->id) {
        $data->content = '';
        $data->id = template_manager::create((object) ['name' => $data->name, 'category' => $data->category,
            'content' => '', 'enabled' => $data->enabled]);
    }
    $previous = template_manager::get($data->id);
    $data = file_postupdate_standard_editor(
        $data,
        'content',
        $options,
        $context,
        'mod_coursekit',
        template_manager::FILEAREA,
        $data->id
    );
    if (!empty($data->aiassisted)) {
        // Pasted AI content must follow the approved design system, and the saver takes responsibility for it.
        [$data->content] = design_system::enforce($data->content, true);
        if (!$previous->aiassisted || $previous->content !== $data->content) {
            $data->aiapprovedby = $USER->id;
            $data->aiapprovedat = time();
        }
    } else {
        $data->aiassisted = 0;
        $data->aiapprovedby = 0;
        $data->aiapprovedat = 0;
    }
    $saved = template_manager::update($data, (bool) $id);
    $message = $id ? get_string('templatesaved', 'mod_coursekit', $saved->version)
        : get_string('templatecreated', 'mod_coursekit');
    redirect($returnurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->requires->js_call_amd('mod_coursekit/templatestudio', 'init', ['id_content_editor', content::sample_values()]);

$snippets = [];
$components = design_system::components();
$sample = content::sample_values();
foreach (design_system::enabled_components() as $code) {
    $snippets[] = [
        'code' => $code,
        'name' => get_string('ds_c_' . $code, 'mod_coursekit'),
        'html' => $components[$code]['html'],
    ];
}
$placeholders = array_map(fn($p) => ['name' => $p, 'token' => '{' . $p . '}'], content::PLACEHOLDERS);

echo $OUTPUT->header();
echo html_writer::start_div('coursekit-ui');
echo html_writer::div(
    html_writer::div(
        html_writer::tag('p', get_string('templatestudio', 'mod_coursekit'), ['class' => 'lx-eyebrow']) .
        html_writer::tag('h2', $title, ['class' => 'mb-0']) .
        html_writer::tag('p', get_string('templatestudio_intro', 'mod_coursekit'))
    ) . ($id ? html_writer::link(
        new moodle_url('/mod/coursekit/preview.php', ['id' => $id]),
        get_string('preview', 'mod_coursekit'),
        ['class' => 'btn btn-secondary']
    ) : ''),
    'lx-hero'
);
if ($id) {
    $usage = template_manager::linked_usage($id);
    if ($usage['blocks']) {
        echo html_writer::div(
            html_writer::tag('i', '', ['class' => 'fa-solid fa-link', 'aria-hidden' => 'true']) .
            html_writer::div(html_writer::tag('p', get_string('template_impact', 'mod_coursekit', $usage), ['class' => 'mb-0'])),
            'mds-alert mds-alert--warning mb-3',
            ['role' => 'note']
        );
    }
}
echo html_writer::start_div('lx-split lx-split--studio');
echo html_writer::start_div('lx-card');
$form->display();
echo html_writer::end_div();
echo $OUTPUT->render_from_template('mod_coursekit/template_studio', [
    'snippets' => $snippets,
    'placeholders' => $placeholders,
    'tokens' => design_system::style_tokens(),
]);
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
