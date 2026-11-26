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
 * Upgrade steps for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_coursekit_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112410) {
        // Responsible AI record keeping: what was published, whether the reviewer changed it, and the model used.
        $table = new xmldb_table('coursekit_ailog');
        $fields = [
            new xmldb_field('finalcontent', XMLDB_TYPE_TEXT, null, null, null, null, null, 'response'),
            new xmldb_field('edited', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'finalcontent'),
            new xmldb_field('model', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'provider'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $index = new xmldb_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Retention below six months is no longer offered.
        $retention = (int) get_config('mod_coursekit', 'logretention');
        if ($retention && $retention < 180) {
            set_config('logretention', 180, 'mod_coursekit');
        }

        upgrade_mod_savepoint(true, 2026112410, 'coursekit');
    }

    if ($oldversion < 2026112601) {
        // Moodle AI is now part of Bring your own AI, which needs a yearly LMS Labs licence. Sites that were
        // drafting with Moodle AI keep it for 30 days, so nobody loses AI drafting the day they upgrade.
        $provider = get_config('mod_coursekit', 'aiprovider');
        if ($provider !== 'lmslabs') {
            set_config('aiprovider', 'byok', 'mod_coursekit');
            if (get_config('mod_coursekit', 'enableai')) {
                set_config('moodleaiuntil', time() + 30 * DAYSECS, 'mod_coursekit');
            }
        }
        upgrade_mod_savepoint(true, 2026112601, 'coursekit');
    }

    return true;
}
