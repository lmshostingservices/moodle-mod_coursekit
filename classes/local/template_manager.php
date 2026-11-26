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
 * Template library management.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

use core\context\system as context_system;

/**
 * Create, read, update and delete library templates.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class template_manager {
    /** @var string File area for template content. */
    public const FILEAREA = 'template';

    /** @var string[] Template categories in display order. */
    public const CATEGORIES = ['outline', 'intro', 'gettingstarted', 'assessment', 'weekly', 'custom'];

    /** @var array Font Awesome icon for each category. */
    public const ICONS = [
        'outline' => 'fa-list-check',
        'intro' => 'fa-hand-holding-heart',
        'gettingstarted' => 'fa-flag-checkered',
        'assessment' => 'fa-clipboard-check',
        'weekly' => 'fa-calendar-week',
        'custom' => 'fa-shapes',
    ];

    /**
     * Category names keyed by category code.
     *
     * @return string[]
     */
    public static function get_categories(): array {
        $out = [];
        foreach (self::CATEGORIES as $cat) {
            $out[$cat] = get_string('category_' . $cat, 'mod_coursekit');
        }
        return $out;
    }

    /**
     * Editor options for template and block content.
     *
     * @param \context $context
     * @return array
     */
    public static function editor_options(\context $context): array {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        return [
            'subdirs' => 0,
            'maxbytes' => $CFG->maxbytes,
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'changeformat' => 0,
            'context' => $context,
            'noclean' => 0,
            'trusttext' => 0,
        ];
    }

    /**
     * Get one template.
     *
     * @param int $id
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;
        if (!$id) {
            return null;
        }
        $cache = \cache::make('mod_coursekit', 'templates');
        $template = $cache->get($id);
        if ($template === false) {
            $template = $DB->get_record('coursekit_template', ['id' => $id]);
            if ($template) {
                $cache->set($id, $template);
            }
        }
        return $template ? clone $template : null;
    }

    /**
     * Forget templates and blocks read earlier in this request, after a change.
     */
    public static function purge_caches(): void {
        \cache::make('mod_coursekit', 'templates')->purge();
        \cache::make('mod_coursekit', 'courseblocks')->purge();
    }

    /**
     * List templates.
     *
     * @param string|null $category Only this category, or null for all.
     * @param bool $includehidden Include templates that are not available to teachers.
     * @return \stdClass[]
     */
    public static function get_all(?string $category = null, bool $includehidden = false): array {
        global $DB;
        $where = [];
        $params = [];
        if ($category !== null && $category !== '') {
            $where[] = 'category = :category';
            $params['category'] = $category;
        }
        if (!$includehidden) {
            $where[] = 'enabled = 1';
        }
        $select = $where ? implode(' AND ', $where) : '';
        return $DB->get_records_select('coursekit_template', $select, $params, 'name ASC');
    }

    /**
     * Number of content blocks using each template.
     *
     * @return int[] Keyed by template id.
     */
    public static function usage_counts(): array {
        global $DB;
        $sql = 'SELECT templateid, COUNT(1) AS uses FROM {coursekit} WHERE templateid > 0 GROUP BY templateid';
        return array_map('intval', $DB->get_records_sql_menu($sql));
    }

    /**
     * How many linked blocks and courses follow a template.
     *
     * @param int $id
     * @return array blocks (int), courses (int).
     */
    public static function linked_usage(int $id): array {
        global $DB;
        $params = ['templateid' => $id, 'mode' => content::MODE_LINKED];
        return [
            'blocks' => $DB->count_records('coursekit', $params),
            'courses' => (int) $DB->count_records_sql(
                'SELECT COUNT(DISTINCT course) FROM {coursekit} WHERE templateid = :templateid AND mode = :mode',
                $params
            ),
        ];
    }

    /**
     * Create a template.
     *
     * @param \stdClass $data name, category, description, content, contentformat, enabled.
     * @return int New id.
     */
    public static function create(\stdClass $data): int {
        global $DB, $USER;
        $now = time();
        $record = (object) [
            'name' => $data->name,
            'category' => in_array($data->category ?? '', self::CATEGORIES) ? $data->category : 'custom',
            'description' => $data->description ?? '',
            'content' => $data->content ?? '',
            'contentformat' => $data->contentformat ?? FORMAT_HTML,
            'version' => 1,
            'enabled' => isset($data->enabled) ? (int) $data->enabled : 1,
            'aiassisted' => (int) ($data->aiassisted ?? 0),
            'aiapprovedby' => (int) ($data->aiapprovedby ?? 0),
            'aiapprovedat' => (int) ($data->aiapprovedat ?? 0),
            'usermodified' => $USER->id ?? 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record('coursekit_template', $record);
        self::purge_caches();
        \mod_coursekit\event\template_created::create([
            'objectid' => $record->id,
            'context' => context_system::instance(),
        ])->trigger();
        return $record->id;
    }

    /**
     * Update a template. The version goes up when the content changes.
     *
     * @param \stdClass $data Must include id.
     * @param bool $bumpversion Raise the version when the content changes (false while creating a template).
     * @return \stdClass The saved record.
     */
    public static function update(\stdClass $data, bool $bumpversion = true): \stdClass {
        global $DB, $USER;
        $current = $DB->get_record('coursekit_template', ['id' => $data->id], '*', MUST_EXIST);
        $record = clone $current;
        foreach (
            ['name', 'category', 'description', 'content', 'contentformat', 'enabled',
                'aiassisted', 'aiapprovedby', 'aiapprovedat'] as $field
        ) {
            if (property_exists($data, $field)) {
                $record->$field = $data->$field;
            }
        }
        if (!in_array($record->category, self::CATEGORIES)) {
            $record->category = 'custom';
        }
        if ($bumpversion && $record->content !== $current->content) {
            $record->version = $current->version + 1;
        }
        $record->usermodified = $USER->id ?? 0;
        $record->timemodified = time();
        $DB->update_record('coursekit_template', $record);
        self::purge_caches();
        if ((int) $record->version !== (int) $current->version) {
            \mod_coursekit\task\refresh_linked_blocks::queue((int) $record->id);
        }
        \mod_coursekit\event\template_updated::create([
            'objectid' => $record->id,
            'context' => context_system::instance(),
            'other' => ['version' => (int) $record->version],
        ])->trigger();
        return $record;
    }

    /**
     * Delete a template. Linked blocks fall back to their saved snapshot.
     *
     * @param int $id
     */
    public static function delete(int $id): void {
        global $DB;
        $template = self::get($id);
        if (!$template) {
            return;
        }
        $DB->set_field('coursekit', 'mode', content::MODE_COPY, ['templateid' => $id]);
        $DB->set_field('coursekit', 'templateid', 0, ['templateid' => $id]);
        $context = context_system::instance();
        get_file_storage()->delete_area_files($context->id, 'mod_coursekit', self::FILEAREA, $id);
        $DB->delete_records('coursekit_template', ['id' => $id]);
        self::purge_caches();
        \mod_coursekit\event\template_deleted::create([
            'objectid' => $id,
            'context' => $context,
            'other' => ['name' => $template->name],
        ])->trigger();
    }

    /**
     * Duplicate a template, including its files.
     *
     * @param int $id
     * @return int New id.
     */
    public static function duplicate(int $id): int {
        $template = self::get($id);
        if (!$template) {
            throw new \moodle_exception('invalidrecord', 'error');
        }
        $copy = clone $template;
        unset($copy->id);
        $copy->name = get_string('duplicatesuffix', 'mod_coursekit', $template->name);
        $copy->enabled = 0;
        $newid = self::create($copy);
        self::copy_files(
            self::FILEAREA,
            context_system::instance()->id,
            $id,
            self::FILEAREA,
            context_system::instance()->id,
            $newid
        );
        return $newid;
    }

    /**
     * Copy embedded files between areas.
     *
     * @param string $fromarea
     * @param int $fromcontextid
     * @param int $fromitemid
     * @param string $toarea
     * @param int $tocontextid
     * @param int $toitemid
     */
    public static function copy_files(
        string $fromarea,
        int $fromcontextid,
        int $fromitemid,
        string $toarea,
        int $tocontextid,
        int $toitemid
    ): void {
        $fs = get_file_storage();
        $fs->delete_area_files($tocontextid, 'mod_coursekit', $toarea, $toitemid);
        $files = $fs->get_area_files($fromcontextid, 'mod_coursekit', $fromarea, $fromitemid, 'id', false);
        foreach ($files as $file) {
            $fs->create_file_from_storedfile([
                'contextid' => $tocontextid,
                'filearea' => $toarea,
                'itemid' => $toitemid,
            ], $file);
        }
    }

    /**
     * Install the starter templates.
     */
    public static function install_starters(): void {
        foreach (starter_templates::get() as $category => $content) {
            self::create((object) [
                'name' => get_string('starter_' . $category . '_name', 'mod_coursekit'),
                'category' => $category,
                'description' => get_string('starter_' . $category . '_desc', 'mod_coursekit'),
                'content' => $content,
                'contentformat' => FORMAT_HTML,
                'enabled' => 1,
            ]);
        }
    }
}
