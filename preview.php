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
 * Preview a library template with sample course details.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use mod_coursekit\local\content;
use mod_coursekit\local\template_manager;

$id = required_param('id', PARAM_INT);

require_login();
$context = context_system::instance();
require_capability('mod/coursekit:managetemplates', $context);
$template = template_manager::get($id);
if (!$template) {
    throw new moodle_exception('invalidrecord', 'error');
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/mod/coursekit/preview.php', ['id' => $id]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(format_string($template->name));
$PAGE->set_heading(get_string('pluginname', 'mod_coursekit'));
$PAGE->navbar->add(
    get_string('library', 'mod_coursekit'),
    new moodle_url('/mod/coursekit/admin.php', ['tab' => 'templates'])
);
$PAGE->navbar->add(get_string('preview', 'mod_coursekit'));

$html = file_rewrite_pluginfile_urls(
    $template->content,
    'pluginfile.php',
    $context->id,
    'mod_coursekit',
    template_manager::FILEAREA,
    $template->id
);
$html = format_text(
    content::apply_placeholders($html, content::sample_values()),
    $template->contentformat,
    ['context' => $context]
);

echo $OUTPUT->header();
echo html_writer::start_div('coursekit-ui');
echo html_writer::div(
    html_writer::div(
        html_writer::tag('p', get_string('preview', 'mod_coursekit'), ['class' => 'lx-eyebrow']) .
        html_writer::tag('h2', format_string($template->name), ['class' => 'mb-0'])
    ) . html_writer::div(
        html_writer::link(
            new moodle_url('/mod/coursekit/admin.php', ['tab' => 'templates']),
            get_string('back'),
            ['class' => 'mds-btn btn btn-ghost']
        ) .
        html_writer::link(
            new moodle_url('/mod/coursekit/template.php', ['id' => $id]),
            get_string('edit'),
            ['class' => 'mds-btn btn btn-primary']
        ),
        'lx-actions'
    ),
    'lx-hero'
);
echo html_writer::div(
    html_writer::tag('i', '', ['class' => 'fa-solid fa-circle-info', 'aria-hidden' => 'true']) .
    html_writer::div(html_writer::tag('p', get_string('preview_notice', 'mod_coursekit'))),
    'mds-alert'
);
echo html_writer::div(content::wrap($html, (object) [
    'aiassisted' => !empty($template->aiassisted),
    'aiapprovedby' => (int) $template->aiapprovedby,
    'aiapprovedat' => (int) $template->aiapprovedat,
]), 'lx-card');
echo html_writer::end_div();
echo $OUTPUT->footer();
