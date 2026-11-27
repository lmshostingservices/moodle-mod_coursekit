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
 * Admin settings for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if (
    $hassiteconfig || has_any_capability(
        ['mod/coursekit:managetemplates', 'mod/coursekit:viewailog'],
        context_system::instance()
    )
) {
    $ADMIN->add('modsettings', new admin_category(
        'modcoursekitfolder',
        new lang_string('pluginname', 'mod_coursekit'),
        $module->is_enabled() === false
    ));

    $ADMIN->add('modcoursekitfolder', new admin_externalpage(
        'mod_coursekit_admin',
        new lang_string('admincentre', 'mod_coursekit'),
        new moodle_url('/mod/coursekit/admin.php'),
        ['mod/coursekit:managetemplates', 'mod/coursekit:viewailog']
    ));

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'mod_coursekit/visual',
            '',
            html_writer::div(
                html_writer::tag('p', get_string('admincentre_desc', 'mod_coursekit')) .
                html_writer::link(
                    new moodle_url('/mod/coursekit/admin.php'),
                    get_string('admincentre_open', 'mod_coursekit'),
                    ['class' => 'btn btn-primary']
                ),
                'alert alert-info'
            )
        ));
        $settings->add(new admin_setting_heading(
            'mod_coursekit/aiheading',
            get_string('settings_aiheading', 'mod_coursekit'),
            get_string('settings_aiheading_desc', 'mod_coursekit')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'mod_coursekit/enableai',
            get_string('settings_enableai', 'mod_coursekit'),
            get_string('settings_enableai_desc', 'mod_coursekit'),
            0
        ));
        $settings->add(new admin_setting_configselect(
            'mod_coursekit/aiprovider',
            get_string('provider', 'mod_coursekit'),
            get_string('provider_desc', 'mod_coursekit'),
            'lmslabs',
            [
                'lmslabs' => get_string('provider_lmslabs', 'mod_coursekit'),
                'byok' => get_string('provider_byok', 'mod_coursekit'),
            ]
        ));
        $settings->add(new \mod_coursekit\admin\setting_httpsurl(
            'mod_coursekit/lmslabsapiurl',
            get_string('settings_lmslabsapiurl', 'mod_coursekit'),
            get_string('settings_lmslabsapiurl_desc', 'mod_coursekit')
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'mod_coursekit/lmslabsapikey',
            get_string('settings_lmslabsapikey', 'mod_coursekit'),
            get_string('settings_lmslabsapikey_desc', 'mod_coursekit'),
            ''
        ));
        $settings->add(new admin_setting_configselect(
            'mod_coursekit/logretention',
            get_string('settings_retention', 'mod_coursekit'),
            get_string('settings_retention_desc', 'mod_coursekit'),
            365,
            array_combine(
                \mod_coursekit\local\ai::RETENTIONS,
                array_map(fn($days) => get_string('numdays', '', $days), \mod_coursekit\local\ai::RETENTIONS)
            )
        ));
        $settings->add(new admin_setting_configtext(
            'mod_coursekit/aidailylimit',
            get_string('settings_dailylimit', 'mod_coursekit'),
            get_string('settings_dailylimit_desc', 'mod_coursekit'),
            \mod_coursekit\local\ai::DEFAULT_DAILY_LIMIT,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            'mod_coursekit/ailiteracyurl',
            get_string('settings_literacyurl', 'mod_coursekit'),
            get_string('settings_literacyurl_desc', 'mod_coursekit'),
            '',
            PARAM_URL
        ));
    }
    $ADMIN->add('modcoursekitfolder', $settings);
    $settings = null;
}
