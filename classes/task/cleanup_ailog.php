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
 * Delete old AI log entries.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\task;

/**
 * Delete AI log entries older than the retention period. Pending drafts older than a day are closed too.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_ailog extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskcleanupailog', 'mod_coursekit');
    }

    /**
     * Run the task.
     */
    public function execute() {
        global $DB;
        $days = max(180, (int) (get_config('mod_coursekit', 'logretention') ?: 365));
        $DB->delete_records_select('coursekit_ailog', 'timecreated < :cutoff', ['cutoff' => time() - $days * DAYSECS]);
        $DB->set_field_select(
            'coursekit_ailog',
            'status',
            \mod_coursekit\local\ai::STATUS_EXPIRED,
            'status = :pending AND timecreated < :stale',
            ['pending' => \mod_coursekit\local\ai::STATUS_PENDING, 'stale' => time() - DAYSECS]
        );
    }
}
