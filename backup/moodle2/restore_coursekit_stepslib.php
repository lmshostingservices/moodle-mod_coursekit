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
 * Restore structure step.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_coursekit\local\content;

/**
 * Restore structure for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_coursekit_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the structure.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        return $this->prepare_activity_structure([new restore_path_element('coursekit', '/activity/coursekit')]);
    }

    /**
     * Restore a block. Links to templates that do not exist on this site become independent copies.
     *
     * @param array $data
     */
    protected function process_coursekit($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->aiapprovedby = $this->get_mappingid('user', $data->aiapprovedby, 0);
        $samesite = $this->task->is_samesite();
        if (!$samesite || empty($data->templateid) || !$DB->record_exists('coursekit_template', ['id' => $data->templateid])) {
            if (!$samesite) {
                $data->templateid = 0;
            }
            $data->mode = content::MODE_COPY;
        }
        $newid = $DB->insert_record('coursekit', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore files.
     */
    protected function after_execute() {
        $this->add_related_files('mod_coursekit', 'content', null);
    }
}
