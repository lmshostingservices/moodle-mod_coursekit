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

namespace mod_coursekit\task;

use mod_coursekit\local\content;
use mod_coursekit\local\template_manager;

/**
 * Refresh the saved snapshot of every block linked to a template after the template changes.
 *
 * Linked blocks always show the live template. The snapshot is what a course keeps when it is restored on another
 * site or when the template is deleted, so it should match the latest version.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class refresh_linked_blocks extends \core\task\adhoc_task {
    /**
     * Queue a refresh for one template.
     *
     * @param int $templateid
     */
    public static function queue(int $templateid): void {
        $task = new self();
        $task->set_custom_data(['templateid' => $templateid]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Run the task.
     */
    public function execute() {
        global $DB;
        $templateid = (int) ($this->get_custom_data()->templateid ?? 0);
        $template = template_manager::get($templateid);
        if (!$template) {
            return;
        }
        $instances = $DB->get_recordset('coursekit', ['templateid' => $templateid, 'mode' => content::MODE_LINKED]);
        foreach ($instances as $instance) {
            if ((int) $instance->templateversion === (int) $template->version) {
                continue;
            }
            $cm = get_coursemodule_from_instance('coursekit', $instance->id, $instance->course, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }
            content::copy_from_template($instance, $template, \context_module::instance($cm->id));
        }
        $instances->close();
    }
}
