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
 * Backup activity task.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/coursekit/backup/moodle2/backup_coursekit_stepslib.php');

/**
 * Backup task for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_coursekit_activity_task extends backup_activity_task {
    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Define the backup steps.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_coursekit_activity_structure_step('coursekit_structure', 'coursekit.xml'));
    }

    /**
     * Encode links to this module.
     *
     * @param string $content
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace("/(" . $base . "\/mod\/coursekit\/index.php\?id\=)([0-9]+)/", '$@COURSEKITINDEX*$2@$', $content);
        $content = preg_replace("/(" . $base . "\/mod\/coursekit\/view.php\?id\=)([0-9]+)/", '$@COURSEKITVIEWBYID*$2@$', $content);
        return $content;
    }
}
