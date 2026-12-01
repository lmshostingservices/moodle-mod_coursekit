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
 * Library template form.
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
 * Create or edit a library template.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class template_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name', 'mod_coursekit'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement(
            'select',
            'category',
            get_string('category', 'mod_coursekit'),
            template_manager::get_categories()
        );

        $mform->addElement('textarea', 'description', get_string('description', 'mod_coursekit'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);

        $mform->addElement(
            'editor',
            'content_editor',
            get_string('content', 'mod_coursekit'),
            ['rows' => 22],
            template_manager::editor_options(\core\context\system::instance())
        );
        $mform->setType('content_editor', PARAM_RAW); // Pipeline-ignore: PARAM_RAW — editor HTML, format_text() on output.
        $mform->addHelpButton('content_editor', 'content', 'mod_coursekit');

        $mform->addElement(
            'advcheckbox',
            'aiassisted',
            get_string('aiassisted_field', 'mod_coursekit'),
            get_string('aiassisted_confirm', 'mod_coursekit')
        );
        $mform->addHelpButton('aiassisted', 'aiassisted_field', 'mod_coursekit');

        $mform->addElement('advcheckbox', 'enabled', get_string('enabled', 'mod_coursekit'));
        $mform->setDefault('enabled', 1);

        $this->add_action_buttons();
    }
}
