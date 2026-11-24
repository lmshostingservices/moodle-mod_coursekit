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
 * AI brief form.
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
 * Ask for what the AI draft should cover.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_brief_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $custom = $this->_customdata;

        $mform->addElement('hidden', 'target', $custom['target']);
        $mform->setType('target', PARAM_ALPHA);
        $mform->addElement('hidden', 'id', $custom['id']);
        $mform->setType('id', PARAM_INT);

        if (!empty($custom['showcategory'])) {
            $mform->addElement(
                'select',
                'category',
                get_string('category', 'mod_coursekit'),
                template_manager::get_categories()
            );
        }

        $mform->addElement(
            'textarea',
            'brief',
            get_string('ai_brief', 'mod_coursekit'),
            ['rows' => 6, 'cols' => 70, 'maxlength' => 2000]
        );
        $mform->setType('brief', PARAM_TEXT);
        $mform->addRule('brief', null, 'required', null, 'client');
        $mform->addRule('brief', get_string('maximumchars', '', 2000), 'maxlength', 2000, 'client');
        $mform->addHelpButton('brief', 'ai_brief', 'mod_coursekit');

        if (!empty($custom['needpolicy'])) {
            $mform->addElement('checkbox', 'acceptpolicy', '', get_string('ai_policy_accept', 'mod_coursekit'));
            $mform->addRule('acceptpolicy', get_string('ai_policy_required', 'mod_coursekit'), 'required', null, 'client');
        }

        $this->add_action_buttons(true, get_string('ai_generate', 'mod_coursekit'));
    }

    /**
     * Server-side validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($this->_customdata['needpolicy']) && empty($data['acceptpolicy'])) {
            $errors['acceptpolicy'] = get_string('ai_policy_required', 'mod_coursekit');
        }
        if (trim($data['brief'] ?? '') === '') {
            $errors['brief'] = get_string('required');
        }
        return $errors;
    }
}
