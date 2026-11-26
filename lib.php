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
 * Library functions for Course Kit.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_coursekit\local\content;
use mod_coursekit\local\template_manager;

/**
 * Which Moodle features this module supports.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed True, false, null or a value for the feature.
 */
function coursekit_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_ARCHETYPE:
            return MOD_ARCHETYPE_RESOURCE;
        case FEATURE_MOD_INTRO:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GRADE_OUTCOMES:
        case FEATURE_SHOW_DESCRIPTION:
            return false;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Save the content of a block after the settings form is submitted.
 *
 * @param stdClass $data Form data with id and coursemodule set.
 * @param stdClass|null $previous The record before this save, or null for a new block.
 */
function coursekit_save_content(stdClass $data, ?stdClass $previous = null): void {
    global $DB, $USER;
    $context = context_module::instance($data->coursemodule);
    $instance = $DB->get_record('coursekit', ['id' => $data->id], '*', MUST_EXIST);
    $template = template_manager::get((int) $instance->templateid);

    if ((int) $instance->mode === content::MODE_LINKED && !$template) {
        $instance->mode = content::MODE_COPY;
        $DB->set_field('coursekit', 'mode', content::MODE_COPY, ['id' => $instance->id]);
    }

    if ((int) $instance->mode === content::MODE_LINKED) {
        // Keep a snapshot so the block still works if the template is deleted or the course is moved.
        content::copy_from_template($instance, $template, $context);
        return;
    }

    $editor = $data->contenteditor ?? null;
    $editortext = is_array($editor) ? trim(strip_tags($editor['text'] ?? '', '<img><video><audio><iframe>')) : '';
    $templatechanged = $template && (!$previous || (int) $previous->templateid !== (int) $template->id
        || (int) $previous->mode !== content::MODE_COPY);

    if ($template && ($templatechanged && ($previous || $editortext === ''))) {
        content::copy_from_template($instance, $template, $context);
        return;
    }

    if (is_array($editor)) {
        $options = template_manager::editor_options($context);
        $instance->content = file_save_draft_area_files(
            $editor['itemid'],
            $context->id,
            'mod_coursekit',
            content::FILEAREA,
            0,
            $options,
            $editor['text']
        );
        $instance->contentformat = $editor['format'] ?? FORMAT_HTML;
        if (!empty($data->aiassisted)) {
            // Transparency: AI text must use the approved design system and show the learner label. The person's own
            // images, video and audio are kept.
            $instance->content = \mod_coursekit\local\design_system::enforce($instance->content, true)[0];
            if (empty($instance->aiassisted) || empty($instance->aiapprovedby)) {
                $instance->aiapprovedby = $USER->id;
                $instance->aiapprovedat = time();
            }
            $instance->aiassisted = 1;
        } else if (isset($data->aiassisted)) {
            $instance->aiassisted = 0;
            $instance->aiapprovedby = 0;
            $instance->aiapprovedat = 0;
        }
        $instance->timemodified = time();
        $DB->update_record('coursekit', $instance);
    }
    template_manager::purge_caches();
}

/**
 * Add a new block.
 *
 * @param stdClass $data Form data.
 * @param mod_coursekit_mod_form|null $mform
 * @return int New instance id.
 */
function coursekit_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    $record = coursekit_record_from_form($data);
    $record->timecreated = $record->timemodified = time();
    $data->id = $DB->insert_record('coursekit', $record);
    coursekit_save_content($data, null);
    return $data->id;
}

/**
 * Update a block.
 *
 * @param stdClass $data Form data.
 * @param mod_coursekit_mod_form|null $mform
 * @return bool
 */
function coursekit_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    $previous = $DB->get_record('coursekit', ['id' => $data->instance], '*', MUST_EXIST);
    $record = coursekit_record_from_form($data);
    $record->id = $data->id = $data->instance;
    $record->timemodified = time();
    $DB->update_record('coursekit', $record);
    coursekit_save_content($data, $previous);
    return true;
}

/**
 * Pick the settings fields from form data.
 *
 * @param stdClass $data
 * @return stdClass
 */
function coursekit_record_from_form(stdClass $data): stdClass {
    return (object) [
        'course' => $data->course,
        'name' => $data->name,
        'templateid' => (int) ($data->templateid ?? 0),
        'mode' => (int) ($data->mode ?? content::MODE_LINKED),
        'display' => (int) ($data->display ?? content::DISPLAY_COURSEPAGE),
    ];
}

/**
 * Delete a block.
 *
 * @param int $id Instance id.
 * @return bool
 */
function coursekit_delete_instance($id): bool {
    global $DB;
    if (!$DB->record_exists('coursekit', ['id' => $id])) {
        return false;
    }
    // Keep the AI record for its retention period. The activity's context is about to go, so the entries move to
    // the system context where the privacy API and the AI activity log can still reach them.
    $DB->set_field_select(
        'coursekit_ailog',
        'contextid',
        context_system::instance()->id,
        'target = :target AND targetid = :targetid',
        ['target' => 'instance', 'targetid' => $id]
    );
    $DB->delete_records('coursekit', ['id' => $id]);
    template_manager::purge_caches();
    return true;
}

/**
 * Course module info cached in modinfo.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function coursekit_get_coursemodule_info($coursemodule) {
    global $DB;
    $instance = $DB->get_record('coursekit', ['id' => $coursemodule->instance], 'id, name, display');
    if (!$instance) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $instance->name;
    $info->customdata = ['display' => (int) $instance->display];
    return $info;
}

/**
 * Hide the view link for blocks shown on the course page.
 *
 * @param cm_info $cm
 */
function coursekit_cm_info_dynamic(cm_info $cm): void {
    $customdata = $cm->customdata;
    if (is_array($customdata) && (int) ($customdata['display'] ?? 0) === content::DISPLAY_COURSEPAGE) {
        $cm->set_no_view_link();
    }
}

/**
 * Show the content on the course page.
 *
 * @param cm_info $cm
 */
function coursekit_cm_info_view(cm_info $cm): void {
    global $DB;
    $customdata = $cm->customdata;
    if (!is_array($customdata) || (int) ($customdata['display'] ?? 0) !== content::DISPLAY_COURSEPAGE) {
        return;
    }
    // Load every block of the course at once: a course page shows them all.
    $cache = cache::make('mod_coursekit', 'courseblocks');
    $blocks = $cache->get($cm->course);
    if ($blocks === false) {
        $blocks = $DB->get_records('coursekit', ['course' => $cm->course]);
        $cache->set($cm->course, $blocks);
    }
    $instance = isset($blocks[$cm->instance]) ? clone $blocks[$cm->instance] : null;
    if (!$instance) {
        return;
    }
    $cm->set_content(content::render($instance, $cm->context, $cm->get_course()), true);
}

/**
 * Trigger the viewed event and mark the block as viewed for completion.
 *
 * @param stdClass $instance
 * @param stdClass $course
 * @param stdClass|cm_info $cm
 * @param context_module $context
 */
function coursekit_view(stdClass $instance, stdClass $course, $cm, context_module $context): void {
    $event = \mod_coursekit\event\course_module_viewed::create([
        'objectid' => $instance->id,
        'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('coursekit', $instance);
    $event->trigger();
    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

/**
 * Serve embedded files.
 *
 * @param stdClass|null $course
 * @param stdClass|null $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool False if the file was not found.
 */
function mod_coursekit_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;
    if ($filearea === template_manager::FILEAREA && $context->contextlevel == CONTEXT_SYSTEM) {
        // Template files show inside linked blocks, so any signed-in user may see files of templates in use or
        // offered to teachers. Files of hidden, unused templates are for template managers only.
        require_login(null, true);
        $templateid = (int) reset($args);
        $template = template_manager::get($templateid);
        if (
            !$template || (!$template->enabled && !has_capability('mod/coursekit:managetemplates', $context)
                && !$DB->record_exists('coursekit', ['templateid' => $templateid, 'mode' => content::MODE_LINKED]))
        ) {
            return false;
        }
    } else if ($filearea === content::FILEAREA && $context->contextlevel == CONTEXT_MODULE) {
        require_course_login($course, true, $cm);
        require_capability('mod/coursekit:view', $context);
    } else {
        return false;
    }
    $itemid = (int) array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_coursekit', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, null, 0, $forcedownload, $options);
}

/**
 * Add Course Kit links to the activity's settings menu.
 *
 * @param settings_navigation $settings
 * @param navigation_node $node
 */
function coursekit_extend_settings_navigation(settings_navigation $settings, navigation_node $node): void {
    global $DB;
    $cm = $settings->get_page()->cm;
    if (!$cm) {
        return;
    }
    $context = $cm->context;
    $instance = $DB->get_record('coursekit', ['id' => $cm->instance], 'id, mode');
    if (
        $instance && (int) $instance->mode === content::MODE_COPY
            && \mod_coursekit\local\ai::available($context)
    ) {
        $node->add(
            get_string('ai_draftwith', 'mod_coursekit'),
            new moodle_url('/mod/coursekit/ai.php', ['target' => 'instance', 'id' => $instance->id]),
            navigation_node::TYPE_SETTING,
            null,
            'coursekitai',
            new pix_icon('i/edit', '')
        );
    }
    if (has_capability('mod/coursekit:managetemplates', context_system::instance())) {
        $node->add(
            get_string('library', 'mod_coursekit'),
            new moodle_url('/mod/coursekit/admin.php', ['tab' => 'templates']),
            navigation_node::TYPE_SETTING,
            null,
            'coursekitlibrary',
            new pix_icon('i/settings', '')
        );
    }
}
