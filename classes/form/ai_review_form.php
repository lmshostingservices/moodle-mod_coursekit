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
 * AI review form.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\form;

use mod_coursekit\local\template_manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Review, edit and approve an AI draft. Nothing is published without the reviewer's confirmation.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_review_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $custom = $this->_customdata;

        foreach (['target' => PARAM_ALPHA, 'id' => PARAM_INT, 'logid' => PARAM_INT] as $field => $type) {
            $mform->addElement('hidden', $field, $custom[$field]);
            $mform->setType($field, $type);
        }

        if ($custom['target'] === 'newtemplate') {
            $mform->addElement('text', 'name', get_string('name', 'mod_coursekit'), ['size' => 60]);
            $mform->setType('name', PARAM_TEXT);
            $mform->addRule('name', null, 'required', null, 'client');
            $mform->addElement(
                'select',
                'category',
                get_string('category', 'mod_coursekit'),
                template_manager::get_categories()
            );
        }

        $mform->addElement(
            'editor',
            'content_editor',
            get_string('ai_review', 'mod_coursekit'),
            ['rows' => 22],
            $custom['editoroptions']
        );
        $mform->setType('content_editor', PARAM_RAW); // Pipeline-ignore: PARAM_RAW — editor HTML, format_text() on output.
        $mform->addHelpButton('content_editor', 'ai_review', 'mod_coursekit');

        $mform->addElement('advcheckbox', 'confirmreview', '', get_string('ai_confirmreview', 'mod_coursekit'));

        $buttons = [
            $mform->createElement('submit', 'submitbutton', get_string('ai_approve', 'mod_coursekit')),
            $mform->createElement('cancel', 'cancel', get_string('ai_discard', 'mod_coursekit')),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * The reviewer must confirm before publishing.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['confirmreview'])) {
            $errors['confirmreview'] = get_string('ai_confirmreview_required', 'mod_coursekit');
        }
        if (trim(strip_tags($data['content_editor']['text'] ?? '')) === '') {
            $errors['content_editor'] = get_string('required');
        }
        return $errors;
    }
}
