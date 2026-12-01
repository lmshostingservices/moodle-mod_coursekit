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
 * Content block settings form.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

use mod_coursekit\local\content;
use mod_coursekit\local\design_system;
use mod_coursekit\local\template_manager;

/**
 * Settings form for a Course Kit content block.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_coursekit_mod_form extends moodleform_mod {
    /**
     * Form definition.
     */
    public function definition() {
        global $PAGE;
        $mform = $this->_form;
        $PAGE->add_body_class('coursekit-modform');

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name', 'mod_coursekit'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        // Templates grouped by type.
        $groups = [get_string('notemplate', 'mod_coursekit') => [0 => get_string('blankcontent', 'mod_coursekit')]];
        $categories = template_manager::get_categories();
        $current = (int) ($this->current->templateid ?? 0);
        foreach (template_manager::get_all(null, true) as $template) {
            if (!$template->enabled && (int) $template->id !== $current) {
                continue;
            }
            $groups[$categories[$template->category]][$template->id] = format_string($template->name);
        }
        $mform->addElement('selectgroups', 'templateid', get_string('template', 'mod_coursekit'), $groups);
        $mform->addHelpButton('templateid', 'template', 'mod_coursekit');

        $mform->addElement('select', 'mode', get_string('mode', 'mod_coursekit'), [
            content::MODE_LINKED => get_string('mode_linked', 'mod_coursekit'),
            content::MODE_COPY => get_string('mode_copy', 'mod_coursekit'),
        ]);
        $mform->addHelpButton('mode', 'mode', 'mod_coursekit');
        $mform->hideIf('mode', 'templateid', 'eq', 0);

        // Visual picker. The selects above stay as the source of truth and keep working without JavaScript.
        $mform->addElement('html', $this->picker_html($groups, $current));
        $PAGE->requires->js_call_amd('mod_coursekit/picker', 'init');

        $mform->addElement(
            'editor',
            'contenteditor',
            get_string('content', 'mod_coursekit'),
            ['rows' => 18],
            template_manager::editor_options($this->context)
        );
        $mform->setType('contenteditor', PARAM_RAW); // Pipeline-ignore: PARAM_RAW — editor HTML, format_text() on output.
        $mform->addHelpButton('contenteditor', 'content', 'mod_coursekit');
        $mform->hideIf('contenteditor', 'mode', 'eq', content::MODE_LINKED);

        $mform->addElement(
            'advcheckbox',
            'aiassisted',
            get_string('aiassisted_field', 'mod_coursekit'),
            get_string('aiassisted_confirm', 'mod_coursekit')
        );
        $mform->addHelpButton('aiassisted', 'aiassisted_field', 'mod_coursekit');
        $mform->hideIf('aiassisted', 'mode', 'eq', content::MODE_LINKED);

        $mform->addElement('select', 'display', get_string('display', 'mod_coursekit'), [
            content::DISPLAY_COURSEPAGE => get_string('display_coursepage', 'mod_coursekit'),
            content::DISPLAY_PAGE => get_string('display_ownpage', 'mod_coursekit'),
        ]);

        $this->standard_coursemodule_elements();
        // Blocks shown on the course page have no page to open, so "view" completion could never be met.
        if ($mform->elementExists('completionview')) {
            $mform->disabledIf('completionview', 'display', 'eq', content::DISPLAY_COURSEPAGE);
        }
        $this->add_action_buttons();
    }

    /**
     * Validate the form.
     *
     * @param array $data
     * @param array $files
     * @return array Errors keyed by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $display = (int) ($data['display'] ?? content::DISPLAY_COURSEPAGE);
        $automatic = (int) ($data['completion'] ?? COMPLETION_TRACKING_NONE) === COMPLETION_TRACKING_AUTOMATIC;
        if ($display === content::DISPLAY_COURSEPAGE && $automatic && !empty($data['completionview'])) {
            $errors['display'] = get_string('error_completionview', 'mod_coursekit');
        }
        return $errors;
    }

    /**
     * Render the visual template picker.
     *
     * @param array $groups Select groups, keyed by category label.
     * @param int $current Current template id.
     * @return string
     */
    protected function picker_html(array $groups, int $current): string {
        global $OUTPUT, $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $course = get_course($this->current->course ?? $this->_course->id);
        $values = content::placeholder_values($course);
        $syscontextid = \context_system::instance()->id;
        $categories = array_flip(template_manager::get_categories());
        $context = [
            'tokens' => design_system::style_tokens(),
            'groups' => [],
            'blankselected' => $current === 0,
            'showsearch' => count($groups, COUNT_RECURSIVE) - count($groups) > 7,
        ];
        $templates = template_manager::get_all(null, true);
        $count = 0;
        foreach ($groups as $label => $options) {
            $category = $categories[$label] ?? null;
            if ($category === null) {
                continue;
            }
            $cards = [];
            foreach (array_keys($options) as $id) {
                $template = $templates[(int) $id] ?? null;
                if (!$template) {
                    continue;
                }
                $preview = '';
                if ($count++ < 50) {
                    $html = file_rewrite_pluginfile_urls(
                        $template->content,
                        'pluginfile.php',
                        $syscontextid,
                        'mod_coursekit',
                        template_manager::FILEAREA,
                        $template->id
                    );
                    $preview = content::format(
                        content::apply_outcomes(content::apply_placeholders($html, $values), $course),
                        (int) $template->contentformat,
                        $this->context ?? \context_course::instance($course->id)
                    );
                }
                $cards[] = [
                    'id' => (int) $template->id,
                    'name' => format_string($template->name),
                    'description' => shorten_text(format_string($template->description ?? ''), 90),
                    'category' => $category,
                    'icon' => template_manager::ICONS[$category] ?? 'fa-file-lines',
                    'version' => get_string('version', 'mod_coursekit', $template->version),
                    'selected' => (int) $template->id === $current,
                    'preview' => $preview,
                ];
            }
            if ($cards) {
                $context['groups'][] = ['name' => $label, 'cards' => $cards];
            }
        }
        return $OUTPUT->render_from_template('mod_coursekit/template_picker', $context);
    }

    /**
     * Load existing content into the editor.
     *
     * @param array $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        $draftitemid = file_get_submitted_draft_itemid('contenteditor');
        $text = '';
        $format = FORMAT_HTML;
        $contextid = null;
        if (!empty($defaultvalues['id'])) {
            $contextid = $this->context->id;
            $text = $defaultvalues['content'] ?? '';
            $format = $defaultvalues['contentformat'] ?? FORMAT_HTML;
        }
        $defaultvalues['contenteditor'] = [
            'text' => file_prepare_draft_area(
                $draftitemid,
                $contextid,
                'mod_coursekit',
                content::FILEAREA,
                0,
                template_manager::editor_options($this->context),
                $text
            ),
            'format' => $format,
            'itemid' => $draftitemid,
        ];
        if (!isset($defaultvalues['mode'])) {
            $defaultvalues['mode'] = content::MODE_LINKED;
        }
    }
}
