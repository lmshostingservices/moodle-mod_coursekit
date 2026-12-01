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
 * Course Kit admin centre: overview, template library, design studio, AI and compliance, AI log.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use mod_coursekit\local\ai;
use mod_coursekit\local\content;
use mod_coursekit\local\design_system;
use mod_coursekit\local\lmslabs_client;
use mod_coursekit\local\template_manager;

$tab = optional_param('tab', 'overview', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$tabs = [
    'overview' => ['icon' => 'fa-gauge-high', 'cap' => 'mod/coursekit:managetemplates'],
    'templates' => ['icon' => 'fa-layer-group', 'cap' => 'mod/coursekit:managetemplates'],
    'design' => ['icon' => 'fa-palette', 'cap' => 'moodle/site:config'],
    'ai' => ['icon' => 'fa-wand-magic-sparkles', 'cap' => 'moodle/site:config'],
    'log' => ['icon' => 'fa-clipboard-list', 'cap' => 'mod/coursekit:viewailog'],
];
if (!isset($tabs[$tab])) {
    $tab = 'overview';
}
// People who may only read the AI log (for example a compliance officer) land on the log.
if ($tab === 'overview' && !has_capability('mod/coursekit:managetemplates', context_system::instance())) {
    $tab = 'log';
}

require_login();
admin_externalpage_setup('mod_coursekit_admin', '', ['tab' => $tab]);
$syscontext = context_system::instance();
require_capability($tabs[$tab]['cap'], $syscontext);
$baseurl = new moodle_url('/mod/coursekit/admin.php', ['tab' => $tab]);
$PAGE->set_url($baseurl);
$PAGE->set_heading(get_string('pluginname', 'mod_coursekit'));
$PAGE->add_body_class('coursekit-admin');

// Actions.
if ($action !== '') {
    require_sesskey();
    switch ($tab . '/' . $action) {
        case 'design/save':
        case 'design/approve':
            $accent = strtolower(trim(optional_param('accent', '#0f6cbf', PARAM_TEXT)));
            if (!preg_match('/^#[0-9a-f]{6}$/', $accent)) {
                $accent = '#0f6cbf';
            }
            $radius = optional_param('radius', '12', PARAM_ALPHANUM);
            $radius = array_key_exists($radius, design_system::RADII) ? $radius : '12';
            $components = optional_param_array('components', [], PARAM_ALPHA);
            $components = array_intersect(array_keys(design_system::components()), $components);
            set_config('dsaccent', $accent, 'mod_coursekit');
            set_config('dsradius', $radius, 'mod_coursekit');
            set_config('dscomponents', implode(',', $components), 'mod_coursekit');
            if ($action === 'approve') {
                design_system::approve($USER->id);
                redirect(
                    $baseurl,
                    get_string('ds_approved_done', 'mod_coursekit'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
            }
            redirect($baseurl, get_string('ds_saved', 'mod_coursekit'), null, \core\output\notification::NOTIFY_SUCCESS);
            break;
        case 'ai/save':
            set_config('enableai', optional_param('enableai', 0, PARAM_BOOL), 'mod_coursekit');
            $provider = optional_param('aiprovider', ai::PROVIDER_LMSLABS, PARAM_ALPHA);
            set_config(
                'aiprovider',
                $provider === ai::PROVIDER_BYOK ? ai::PROVIDER_BYOK : ai::PROVIDER_LMSLABS,
                'mod_coursekit'
            );
            $apiurl = trim(optional_param('lmslabsapiurl', '', PARAM_TEXT));
            $message = get_string('changessaved');
            $tone = \core\output\notification::NOTIFY_SUCCESS;
            if ($apiurl === '' || lmslabs_client::valid_url($apiurl)) {
                set_config('lmslabsapiurl', $apiurl, 'mod_coursekit');
            } else {
                $message = get_string('lmslabs_httpsonly', 'mod_coursekit');
                $tone = \core\output\notification::NOTIFY_WARNING;
            }
            $key = trim(optional_param('lmslabsapikey', '', PARAM_TEXT));
            if (optional_param('removekey', 0, PARAM_BOOL)) {
                set_config('lmslabsapikey', '', 'mod_coursekit');
            } else if ($key !== '') {
                set_config('lmslabsapikey', $key, 'mod_coursekit');
            }
            \cache::make('mod_coursekit', 'credits')->purge();
            $retention = optional_param('logretention', 365, PARAM_INT);
            set_config('logretention', in_array($retention, ai::RETENTIONS) ? $retention : 365, 'mod_coursekit');
            set_config('aidailylimit', max(0, min(1000, optional_param('aidailylimit', 0, PARAM_INT))), 'mod_coursekit');
            $literacy = optional_param('ailiteracyurl', '', PARAM_URL);
            set_config('ailiteracyurl', preg_match('~^https?://~i', $literacy) ? $literacy : '', 'mod_coursekit');
            redirect($baseurl, $message, null, $tone);
            break;
        case 'design/downloadprompt':
            send_file(design_system::ai_prompt(), 'course-kit-ai-style-prompt.md', 0, 0, true, true, 'text/markdown');
            die();
        case 'templates/duplicate':
            template_manager::duplicate(required_param('id', PARAM_INT));
            redirect(
                $baseurl,
                get_string('templatecreated', 'mod_coursekit'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;
        case 'templates/toggle':
            $template = template_manager::get(required_param('id', PARAM_INT));
            if ($template) {
                template_manager::update((object) ['id' => $template->id, 'enabled' => $template->enabled ? 0 : 1]);
            }
            redirect($baseurl);
            break;
        case 'templates/delete':
            $id = required_param('id', PARAM_INT);
            if (optional_param('confirm', 0, PARAM_BOOL)) {
                template_manager::delete($id);
                redirect(
                    $baseurl,
                    get_string('templatedeleted', 'mod_coursekit'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
            }
            $template = template_manager::get($id);
            if (!$template) {
                redirect($baseurl);
            }
            $counts = template_manager::usage_counts();
            echo $OUTPUT->header();
            echo $OUTPUT->confirm(
                get_string(
                    'deletetemplateconfirm',
                    'mod_coursekit',
                    ['name' => format_string($template->name), 'count' => $counts[$id] ?? 0]
                ),
                new moodle_url($baseurl, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
                $baseurl
            );
            echo $OUTPUT->footer();
            die();
    }
}

// Shared bits.
$categories = template_manager::get_categories();
$navtabs = [];
foreach ($tabs as $code => $info) {
    if (!has_capability($info['cap'], $syscontext)) {
        continue;
    }
    $navtabs[] = [
        'url' => (new moodle_url('/mod/coursekit/admin.php', ['tab' => $code]))->out(false),
        'label' => get_string('tab_' . $code, 'mod_coursekit'),
        'icon' => $info['icon'],
        'selected' => $code === $tab,
    ];
}
$context = [
    'tabs' => $navtabs,
    'title' => get_string('tab_' . $tab, 'mod_coursekit'),
    'intro' => get_string('tab_' . $tab . '_intro', 'mod_coursekit'),
    'sesskey' => sesskey(),
    'actionurl' => $baseurl->out(false),
];

switch ($tab) {
    case 'overview':
        $counts = template_manager::usage_counts();
        $alltemplates = template_manager::get_all(null, true);
        $approved = $DB->count_records('coursekit_ailog', ['status' => ai::STATUS_APPROVED]);
        $pending = $DB->count_records('coursekit_ailog', ['status' => ai::STATUS_PENDING]);
        $credits = (int) $DB->get_field_sql(
            'SELECT COALESCE(SUM(credits), 0) FROM {coursekit_ailog} WHERE timecreated > ?',
            [time() - 30 * DAYSECS]
        );
        $top = [];
        arsort($counts);
        foreach (array_slice($counts, 0, 5, true) as $id => $uses) {
            if (isset($alltemplates[$id])) {
                $t = $alltemplates[$id];
                $top[] = ['name' => format_string($t->name), 'uses' => $uses, 'category' => $t->category,
                    'icon' => template_manager::ICONS[$t->category] ?? 'fa-shapes',
                    'categoryname' => $categories[$t->category] ?? ''];
            }
        }
        $reason = ai::unavailable_reason();
        $context['overview'] = [
            'stats' => [
                ['label' => get_string('stat_templates', 'mod_coursekit'), 'value' => count($alltemplates),
                    'icon' => 'fa-layer-group', 'tone' => 'outline'],
                ['label' => get_string('stat_blocks', 'mod_coursekit'), 'value' => $DB->count_records('coursekit'),
                    'icon' => 'fa-cubes', 'tone' => 'weekly'],
                ['label' => get_string('stat_courses', 'mod_coursekit'),
                    'value' => (int) $DB->count_records_sql('SELECT COUNT(DISTINCT course) FROM {coursekit}'),
                    'icon' => 'fa-graduation-cap', 'tone' => 'gettingstarted'],
                ['label' => get_string('stat_aiapproved', 'mod_coursekit'), 'value' => $approved,
                    'icon' => 'fa-user-check', 'tone' => 'intro',
                    'note' => $pending ? get_string('stat_aipending', 'mod_coursekit', $pending) : ''],
            ],
            'top' => $top,
            'hastop' => !empty($top),
            'ds' => design_system::status(),
            'aiready' => $reason === null,
            'aireason' => $reason,
            'provider' => get_string('provider_' . ai::provider(), 'mod_coursekit'),
            'credits' => $credits,
            'showcredits' => ai::provider() === ai::PROVIDER_LMSLABS,
            'canconfig' => has_capability('moodle/site:config', $syscontext),
            'newurl' => (new moodle_url('/mod/coursekit/template.php'))->out(false),
            'designurl' => (new moodle_url('/mod/coursekit/admin.php', ['tab' => 'design']))->out(false),
            'aiurl' => (new moodle_url('/mod/coursekit/admin.php', ['tab' => 'ai']))->out(false),
            'templatesurl' => (new moodle_url('/mod/coursekit/admin.php', ['tab' => 'templates']))->out(false),
        ];
        break;

    case 'templates':
        $category = optional_param('category', '', PARAM_ALPHA);
        $counts = template_manager::usage_counts();
        $filters = [['label' => get_string('all', 'mod_coursekit'), 'selected' => $category === '',
            'url' => $baseurl->out(false)]];
        foreach ($categories as $code => $name) {
            $filters[] = ['label' => $name, 'selected' => $category === $code,
                'url' => (new moodle_url($baseurl, ['category' => $code]))->out(false)];
        }
        $cards = [];
        foreach (template_manager::get_all($category ?: null, true) as $t) {
            $idurl = fn($action) => (new moodle_url($baseurl, ['action' => $action, 'id' => $t->id,
                'sesskey' => sesskey()]))->out(false);
            $cards[] = [
                'id' => $t->id,
                'name' => format_string($t->name),
                'description' => format_string($t->description),
                'category' => $t->category,
                'categoryname' => $categories[$t->category] ?? '',
                'icon' => template_manager::ICONS[$t->category] ?? 'fa-shapes',
                'version' => get_string('version', 'mod_coursekit', $t->version),
                'uses' => get_string('usage', 'mod_coursekit', $counts[$t->id] ?? 0),
                'hidden' => !$t->enabled,
                'aiassisted' => (bool) $t->aiassisted,
                'editurl' => (new moodle_url('/mod/coursekit/template.php', ['id' => $t->id]))->out(false),
                'previewurl' => (new moodle_url('/mod/coursekit/preview.php', ['id' => $t->id]))->out(false),
                'duplicateurl' => $idurl('duplicate'),
                'toggleurl' => $idurl('toggle'),
                'deleteurl' => $idurl('delete'),
                'togglelabel' => get_string($t->enabled ? 'hide' : 'show'),
            ];
        }
        $aicontext = context_system::instance();
        $context['templates'] = [
            'filters' => $filters,
            'cards' => $cards,
            'hascards' => !empty($cards),
            'newurl' => (new moodle_url('/mod/coursekit/template.php', $category ? ['category' => $category] : []))
                ->out(false),
            'aiurl' => ai::available($aicontext) ? (new moodle_url(
                '/mod/coursekit/ai.php',
                ['target' => 'newtemplate', 'id' => 0]
            ))->out(false) : '',
        ];
        break;

    case 'design':
        $settings = design_system::settings();
        $presets = ['#0f6cbf', '#3d3791', '#0e7c6b', '#7c3aed', '#c2410c', '#be185d', '#1d2125'];
        $swatches = [];
        foreach ($presets as $hex) {
            $swatches[] = ['hex' => $hex, 'checked' => $hex === $settings['accent']];
        }
        $radii = [];
        foreach (design_system::RADII as $code => $px) {
            $radii[] = ['value' => $code, 'px' => $px, 'label' => get_string('ds_radius_' . $code, 'mod_coursekit'),
                'checked' => (string) $code === (string) $settings['radius']];
        }
        $components = [];
        $sample = content::sample_values();
        foreach (design_system::components() as $code => $component) {
            $components[] = [
                'code' => $code,
                'name' => get_string('ds_c_' . $code, 'mod_coursekit'),
                'description' => get_string('ds_c_' . $code . '_desc', 'mod_coursekit'),
                'enabled' => in_array($code, $settings['components']),
                'html' => content::apply_placeholders($component['html'], $sample),
            ];
        }
        $context['design'] = [
            'accent' => $settings['accent'],
            'customaccent' => !in_array($settings['accent'], $presets),
            'swatches' => $swatches,
            'radii' => $radii,
            'components' => $components,
            'tokens' => design_system::style_tokens(),
            'status' => design_system::status(),
            'contrastadjusted' => !design_system::accent_check()['lightok'],
            'aiprompt' => design_system::ai_prompt(),
            'downloadurl' => (new moodle_url($baseurl, ['action' => 'downloadprompt', 'sesskey' => sesskey()]))->out(false),
        ];
        $PAGE->requires->js_call_amd('mod_coursekit/designstudio', 'init');
        break;

    case 'ai':
        $provider = ai::provider();
        $balance = $provider === ai::PROVIDER_LMSLABS ? lmslabs_client::balance() : null;
        $ds = design_system::is_approved();
        $enabled = (bool) get_config('mod_coursekit', 'enableai');
        $retention = (int) (get_config('mod_coursekit', 'logretention') ?: 365);
        $retentions = [];
        foreach (ai::RETENTIONS as $days) {
            $retentions[] = ['days' => $days, 'label' => get_string('numdays', '', $days), 'selected' => $days === $retention];
        }
        $oversight = ai::oversight_stats();
        $check = fn($ok, $title, $ref) => ['ok' => $ok, 'title' => get_string('safeguard_' . $title, 'mod_coursekit'),
            'body' => get_string('safeguard_' . $title . '_desc', 'mod_coursekit'), 'ref' => $ref];
        $context['ai'] = [
            'enabled' => $enabled,
            'byok' => $provider === ai::PROVIDER_BYOK,
            'lmslabs' => $provider === ai::PROVIDER_LMSLABS,
            'licence' => ai::licence_panel($provider),
            'apiurl' => get_config('mod_coursekit', 'lmslabsapiurl'),
            'haskey' => (string) get_config('mod_coursekit', 'lmslabsapikey') !== '',
            'balance' => $balance === null ? '' : ($balance === lmslabs_client::UNLIMITED
                ? get_string('lmslabs_unlimited', 'mod_coursekit')
                : get_string('lmslabs_balance', 'mod_coursekit', $balance)),
            'hasbalance' => $balance !== null,
            'retentions' => $retentions,
            'dailylimit' => ai::daily_limit(),
            'literacyurl' => (string) get_config('mod_coursekit', 'ailiteracyurl'),
            'oversight' => $oversight,
            'oversightlow' => $oversight['percent'] !== null && $oversight['approved'] >= 10 && $oversight['percent'] < 5,
            'hasoversight' => $oversight['approved'] > 0,
            'designurl' => (new moodle_url('/mod/coursekit/admin.php', ['tab' => 'design']))->out(false),
            'reason' => ai::unavailable_reason(),
            'safeguards' => [
                $check($ds, 'design', ''),
                $check(true, 'human', get_string('ref_art14', 'mod_coursekit')),
                $check(true, 'oversight', get_string('ref_art14', 'mod_coursekit')),
                $check(true, 'label', get_string('ref_art50', 'mod_coursekit')),
                $check((bool) get_config('mod_coursekit', 'ailiteracyurl'), 'notice', get_string('ref_art4', 'mod_coursekit')),
                $check(true, 'log', get_string('ref_art12', 'mod_coursekit')),
                $check(true, 'data', get_string('ref_gdpr', 'mod_coursekit')),
                $check(true, 'optin', ''),
                $check(ai::daily_limit() > 0, 'limit', ''),
            ],
        ];
        break;

    case 'log':
        $page = optional_param('page', 0, PARAM_INT);
        $status = optional_param('status', '', PARAM_ALPHA);
        $download = optional_param('download', '', PARAM_ALPHA);
        $perpage = 25;
        $where = '';
        $params = [];
        if (in_array($status, ai::STATUSES)) {
            $where = 'WHERE l.status = :status';
            $params['status'] = $status;
        }
        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $sql = "SELECT l.*, $userfields
                  FROM {coursekit_ailog} l
             LEFT JOIN {user} u ON u.id = l.userid
                       $where
              ORDER BY l.timecreated DESC, l.id DESC";
        $reviewers = [];
        $reviewername = function (int $userid) use (&$reviewers): string {
            if (!$userid) {
                return '';
            }
            if (!isset($reviewers[$userid])) {
                $user = \core_user::get_user($userid);
                $reviewers[$userid] = $user ? fullname($user) : '';
            }
            return $reviewers[$userid];
        };
        $dateformat = get_string('strftimedatetimeshort', 'langconfig');
        $describe = fn($row) => [
            'time' => userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'user' => fullname($row),
            'target' => get_string('logtarget_' . $row->target, 'mod_coursekit'),
            'provider' => $row->provider ? get_string('provider_' . $row->provider, 'mod_coursekit') : '',
            'model' => (string) $row->model,
            'credits' => $row->credits,
            'status' => get_string('ailog_status_' . $row->status, 'mod_coursekit'),
            'reviewer' => $reviewername((int) $row->reviewedby),
            'reviewtime' => $row->timereviewed ? userdate($row->timereviewed, $dateformat) : '',
            'edited' => $row->status === ai::STATUS_APPROVED ? get_string($row->edited ? 'yes' : 'no') : '',
            'sanitised' => $row->sanitised,
            'prompt' => $row->prompt,
            'response' => $row->response,
            'final' => (string) $row->finalcontent,
        ];
        if ($download === 'csv') {
            $columns = ['time' => get_string('date'), 'user' => get_string('user'),
                'target' => get_string('ailog_target', 'mod_coursekit'), 'provider' => get_string('provider', 'mod_coursekit'),
                'model' => get_string('model', 'mod_coursekit'), 'credits' => get_string('credits', 'mod_coursekit'),
                'status' => get_string('status'), 'reviewer' => get_string('reviewer', 'mod_coursekit'),
                'reviewtime' => get_string('reviewedon', 'mod_coursekit'),
                'edited' => get_string('editedbyreviewer', 'mod_coursekit'),
                'sanitised' => get_string('ds_changes', 'mod_coursekit'), 'prompt' => get_string('prompt', 'mod_coursekit'),
                'response' => get_string('response', 'mod_coursekit'), 'final' => get_string('finalcontent', 'mod_coursekit')];
            $rs = $DB->get_recordset_sql($sql, $params);
            \core\dataformat::download_data(
                'coursekit-ai-log-' . date('Ymd'),
                'csv',
                $columns,
                $rs,
                fn($row) => array_intersect_key($describe($row), $columns)
            );
            $rs->close();
            die();
        }
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM {coursekit_ailog} l $where", $params);
        $rows = $DB->get_records_sql($sql, $params, $page * $perpage, $perpage);
        $tones = [ai::STATUS_APPROVED => 'success', ai::STATUS_PENDING => 'warning', ai::STATUS_REJECTED => 'secondary',
            ai::STATUS_FAILED => 'danger', ai::STATUS_EXPIRED => 'secondary'];
        $entries = [];
        foreach ($rows as $row) {
            $entries[] = ['tone' => $tones[$row->status] ?? 'secondary'] + $describe($row);
        }
        $statuses = [['value' => '', 'label' => get_string('all', 'mod_coursekit'), 'selected' => $status === '']];
        foreach (ai::STATUSES as $code) {
            $statuses[] = ['value' => $code, 'label' => get_string('ailog_status_' . $code, 'mod_coursekit'),
                'selected' => $status === $code];
        }
        $filterurl = new moodle_url($baseurl, $status ? ['status' => $status] : []);
        $context['log'] = [
            'entries' => $entries,
            'hasentries' => !empty($entries),
            'statuses' => $statuses,
            'filteraction' => $baseurl->out_omit_querystring(),
            'downloadurl' => (new moodle_url($filterurl, ['download' => 'csv']))->out(false),
            'paging' => $OUTPUT->paging_bar($total, $page, $perpage, $filterurl),
        ];
        break;
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_coursekit/admin', $context);
echo $OUTPUT->footer();
