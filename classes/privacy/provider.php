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
 * Privacy API implementation for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: AI request log, AI approvals and template authorship.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe stored and exported data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('coursekit_ailog', [
            'userid' => 'privacy:metadata:coursekit_ailog:userid',
            'prompt' => 'privacy:metadata:coursekit_ailog:prompt',
            'response' => 'privacy:metadata:coursekit_ailog:response',
            'finalcontent' => 'privacy:metadata:coursekit_ailog:finalcontent',
            'status' => 'privacy:metadata:coursekit_ailog:status',
            'reviewedby' => 'privacy:metadata:coursekit_ailog:reviewedby',
            'timecreated' => 'privacy:metadata:coursekit_ailog:timecreated',
        ], 'privacy:metadata:coursekit_ailog');
        $collection->add_database_table('coursekit', [
            'aiapprovedby' => 'privacy:metadata:coursekit:aiapprovedby',
            'aiapprovedat' => 'privacy:metadata:coursekit:aiapprovedat',
        ], 'privacy:metadata:coursekit');
        $collection->add_database_table('coursekit_template', [
            'usermodified' => 'privacy:metadata:coursekit_template:usermodified',
            'aiapprovedby' => 'privacy:metadata:coursekit_template:aiapprovedby',
        ], 'privacy:metadata:coursekit_template');
        $collection->add_subsystem_link('core_ai', [], 'privacy:metadata:core_ai');
        $collection->add_external_location_link('lmslabs', [
            'prompt' => 'privacy:metadata:lmslabs:prompt',
            'coursedetails' => 'privacy:metadata:lmslabs:coursedetails',
            'siteid' => 'privacy:metadata:lmslabs:siteid',
        ], 'privacy:metadata:lmslabs');
        $collection->add_external_location_link('byok', [
            'prompt' => 'privacy:metadata:byok:prompt',
            'coursedetails' => 'privacy:metadata:byok:coursedetails',
        ], 'privacy:metadata:byok');
        $collection->add_user_preference('mod_coursekit_aipolicy', 'privacy:metadata:preference:aipolicy');
        $collection->add_user_preference('mod_coursekit_aipolicy_byok', 'privacy:metadata:preference:aipolicy_byok');
        return $collection;
    }

    /**
     * Contexts holding data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT contextid FROM {coursekit_ailog} WHERE userid = :u1 OR reviewedby = :u2',
            ['u1' => $userid, 'u2' => $userid]
        );
        $contextlist->add_from_sql(
            "SELECT ctx.id
                                      FROM {coursekit} ck
                                      JOIN {modules} m ON m.name = 'coursekit'
                                      JOIN {course_modules} cm ON cm.instance = ck.id AND cm.module = m.id
                                      JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :level
                                     WHERE ck.aiapprovedby = :userid",
            ['level' => CONTEXT_MODULE, 'userid' => $userid]
        );
        $contextlist->add_from_sql(
            "SELECT ctx.id
                                      FROM {context} ctx
                                     WHERE ctx.contextlevel = :level
                                       AND EXISTS (SELECT 1 FROM {coursekit_template} t
                                                    WHERE t.usermodified = :u1 OR t.aiapprovedby = :u2)",
            ['level' => CONTEXT_SYSTEM, 'u1' => $userid, 'u2' => $userid]
        );
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        $params = ['contextid' => $context->id];
        $userlist->add_from_sql('userid', 'SELECT userid FROM {coursekit_ailog} WHERE contextid = :contextid', $params);
        $userlist->add_from_sql(
            'reviewedby',
            'SELECT reviewedby FROM {coursekit_ailog} WHERE contextid = :contextid',
            $params
        );
        if ($context->contextlevel == CONTEXT_MODULE) {
            $userlist->add_from_sql('aiapprovedby', "SELECT ck.aiapprovedby
                                                       FROM {coursekit} ck
                                                       JOIN {modules} m ON m.name = 'coursekit'
                                                       JOIN {course_modules} cm ON cm.instance = ck.id AND cm.module = m.id
                                                      WHERE cm.id = :cmid", ['cmid' => $context->instanceid]);
        } else if ($context->contextlevel == CONTEXT_SYSTEM) {
            $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {coursekit_template}', []);
            $userlist->add_from_sql('aiapprovedby', 'SELECT aiapprovedby FROM {coursekit_template}', []);
        }
    }

    /**
     * Find the instance id for a module context.
     *
     * @param \context $context
     * @return int|null
     */
    protected static function instance_id(\context $context): ?int {
        if ($context->contextlevel != CONTEXT_MODULE) {
            return null;
        }
        $cm = get_coursemodule_from_id('coursekit', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }

    /**
     * Export a user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $area = [get_string('pluginname', 'mod_coursekit')];
        foreach ($contextlist->get_contexts() as $context) {
            $logs = $DB->get_records_select(
                'coursekit_ailog',
                'contextid = :contextid AND (userid = :u1 OR reviewedby = :u2)',
                ['contextid' => $context->id, 'u1' => $userid, 'u2' => $userid],
                'timecreated'
            );
            if ($logs) {
                $data = array_map(fn($log) => (object) [
                    'requestedbyyou' => transform::yesno($log->userid == $userid),
                    'reviewedbyyou' => transform::yesno($log->reviewedby == $userid),
                    'prompt' => $log->userid == $userid ? $log->prompt : '',
                    'response' => $log->userid == $userid ? $log->response : '',
                    'finalcontent' => (string) $log->finalcontent,
                    'status' => $log->status,
                    'timecreated' => transform::datetime($log->timecreated),
                ], array_values($logs));
                writer::with_context($context)->export_data(
                    array_merge($area, [get_string('ailog', 'mod_coursekit')]),
                    (object) ['requests' => $data]
                );
            }
            if ($instanceid = self::instance_id($context)) {
                $instance = $DB->get_record('coursekit', ['id' => $instanceid, 'aiapprovedby' => $userid]);
                if ($instance) {
                    writer::with_context($context)->export_data($area, (object) [
                        'name' => format_string($instance->name),
                        'aiapprovedbyyou' => transform::yesno(true),
                        'aiapprovedat' => transform::datetime($instance->aiapprovedat),
                    ]);
                }
            }
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                $templates = $DB->get_records_select(
                    'coursekit_template',
                    'usermodified = :u1 OR aiapprovedby = :u2',
                    ['u1' => $userid, 'u2' => $userid]
                );
                if ($templates) {
                    writer::with_context($context)->export_data(
                        array_merge($area, [get_string('library', 'mod_coursekit')]),
                        (object) ['templates' => array_map(
                            fn($t) => (object) [
                            'name' => $t->name,
                            'lastchangedbyyou' => transform::yesno($t->usermodified == $userid),
                            'aiapprovedbyyou' => transform::yesno($t->aiapprovedby == $userid),
                            ],
                            array_values($templates)
                        )]
                    );
                }
            }
        }
        self::export_user_preferences($userid);
    }

    /**
     * Export user preferences.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        foreach (\mod_coursekit\local\ai::POLICY_PREFERENCES as $name) {
            $pref = get_user_preferences($name, null, $userid);
            if ($pref !== null) {
                writer::export_user_preference(
                    'mod_coursekit',
                    $name,
                    transform::datetime($pref),
                    get_string('privacy:metadata:preference:' . substr($name, strlen('mod_coursekit_')), 'mod_coursekit')
                );
            }
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $DB->delete_records('coursekit_ailog', ['contextid' => $context->id]);
        if ($instanceid = self::instance_id($context)) {
            $DB->set_field('coursekit', 'aiapprovedby', 0, ['id' => $instanceid]);
        }
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field('coursekit_template', 'usermodified', 0);
            $DB->set_field('coursekit_template', 'aiapprovedby', 0);
        }
        \mod_coursekit\local\template_manager::purge_caches();
    }

    /**
     * Delete one user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_users_in_context($context, [$userid]);
        }
    }

    /**
     * Delete several users' data in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::delete_users_in_context($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Delete or anonymise data for users in a context.
     *
     * @param \context $context
     * @param int[] $userids
     */
    protected static function delete_users_in_context(\context $context, array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['contextid'] = $context->id;
        $DB->delete_records_select('coursekit_ailog', "contextid = :contextid AND userid $insql", $params);
        $DB->set_field_select('coursekit_ailog', 'reviewedby', 0, "contextid = :contextid AND reviewedby $insql", $params);
        if ($instanceid = self::instance_id($context)) {
            $params['instanceid'] = $instanceid;
            $DB->set_field_select('coursekit', 'aiapprovedby', 0, "id = :instanceid AND aiapprovedby $insql", $params);
        }
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field_select('coursekit_template', 'usermodified', 0, "usermodified $insql", $params);
            $DB->set_field_select('coursekit_template', 'aiapprovedby', 0, "aiapprovedby $insql", $params);
        }
        \mod_coursekit\local\template_manager::purge_caches();
    }
}
