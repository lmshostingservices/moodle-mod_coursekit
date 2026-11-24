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
 * Content resolution and rendering for content blocks.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

use core\context\system as context_system;

/**
 * Works out what a content block shows and renders it.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content {
    /** @var int Block shows the latest library version. */
    public const MODE_LINKED = 0;
    /** @var int Block is an independent, editable copy. */
    public const MODE_COPY = 1;
    /** @var int Show on the course page. */
    public const DISPLAY_COURSEPAGE = 0;
    /** @var int Show on its own page. */
    public const DISPLAY_PAGE = 1;
    /** @var string File area for block content. */
    public const FILEAREA = 'content';
    /** @var string[] Supported placeholders. */
    public const PLACEHOLDERS = ['coursefullname', 'courseshortname', 'coursecategory', 'startdate', 'enddate',
        'teachers', 'sitename'];

    /**
     * Work out the source of a block's content.
     *
     * @param \stdClass $instance coursekit record.
     * @param \context $context Module context.
     * @return \stdClass html (pluginfile URLs rewritten), format, aiassisted, aiapprovedby, aiapprovedat, template.
     */
    public static function resolve(\stdClass $instance, \context $context): \stdClass {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $template = null;
        if ((int) $instance->mode === self::MODE_LINKED && !empty($instance->templateid)) {
            $template = template_manager::get((int) $instance->templateid);
        }
        if ($template) {
            $html = file_rewrite_pluginfile_urls(
                $template->content,
                'pluginfile.php',
                context_system::instance()->id,
                'mod_coursekit',
                template_manager::FILEAREA,
                $template->id
            );
            $source = $template;
        } else {
            $html = file_rewrite_pluginfile_urls(
                (string) $instance->content,
                'pluginfile.php',
                $context->id,
                'mod_coursekit',
                self::FILEAREA,
                0
            );
            $source = $instance;
            if (!empty($instance->templateid)) {
                $template = template_manager::get((int) $instance->templateid);
            }
        }
        return (object) [
            'html' => $html,
            'format' => (int) $source->contentformat,
            'aiassisted' => !empty($source->aiassisted),
            'aiapprovedby' => (int) $source->aiapprovedby,
            'aiapprovedat' => (int) $source->aiapprovedat,
            'template' => $template,
        ];
    }

    /**
     * Placeholder values for a course.
     *
     * @param \stdClass $course
     * @return string[] Keyed by placeholder name, already HTML escaped.
     */
    public static function placeholder_values(\stdClass $course): array {
        global $SITE;
        $dateformat = get_string('strftimedate', 'langconfig');
        $category = '';
        if (!empty($course->category)) {
            $cat = \core_course_category::get($course->category, IGNORE_MISSING, true);
            $category = $cat ? $cat->get_formatted_name() : '';
        }
        $teachers = [];
        if (!empty($course->id) && $course->id != SITEID) {
            $listelement = new \core_course_list_element($course);
            foreach ($listelement->get_course_contacts() as $contact) {
                $teachers[] = $contact['username'];
            }
        }
        // Values from format_string() are already safe HTML; the rest are escaped here.
        return [
            'coursefullname' => format_string($course->fullname),
            'courseshortname' => format_string($course->shortname),
            'coursecategory' => $category,
            'startdate' => !empty($course->startdate) ? s(userdate($course->startdate, $dateformat)) : '-',
            'enddate' => !empty($course->enddate) ? s(userdate($course->enddate, $dateformat)) : '-',
            'teachers' => $teachers ? s(implode(', ', array_unique($teachers))) : '-',
            'sitename' => format_string($SITE->fullname),
        ];
    }

    /**
     * Sample placeholder values used in previews.
     *
     * @return string[]
     */
    public static function sample_values(): array {
        global $SITE;
        $dateformat = get_string('strftimedate', 'langconfig');
        $start = strtotime('first monday of next month');
        return [
            'coursefullname' => s(get_string('sample_coursefullname', 'mod_coursekit')),
            'courseshortname' => s(get_string('sample_courseshortname', 'mod_coursekit')),
            'coursecategory' => s(get_string('sample_coursecategory', 'mod_coursekit')),
            'startdate' => s(userdate($start, $dateformat)),
            'enddate' => s(userdate($start + 26 * WEEKSECS, $dateformat)),
            'teachers' => s(get_string('sample_teachers', 'mod_coursekit')),
            'sitename' => format_string($SITE->fullname),
        ];
    }

    /**
     * Replace {placeholder} tokens.
     *
     * @param string $html
     * @param string[] $values
     * @return string
     */
    public static function apply_placeholders(string $html, array $values): string {
        $search = [];
        $replace = [];
        foreach ($values as $key => $value) {
            $search[] = '{' . $key . '}';
            $replace[] = $value;
        }
        return str_replace($search, $replace, $html);
    }

    /**
     * Render a block's content for display.
     *
     * @param \stdClass $instance coursekit record.
     * @param \context $context Module context.
     * @param \stdClass $course
     * @return string HTML.
     */
    public static function render(\stdClass $instance, \context $context, \stdClass $course): string {
        $resolved = self::resolve($instance, $context);
        $html = self::apply_placeholders($resolved->html, self::placeholder_values($course));
        $html = format_text($html, $resolved->format, ['context' => $context, 'overflowdiv' => true]);
        return self::wrap($html, $resolved);
    }

    /**
     * Wrap rendered HTML with the plugin shell and the AI transparency label.
     *
     * @param string $html Formatted HTML.
     * @param \stdClass $resolved From resolve(), or any object with aiassisted, aiapprovedby, aiapprovedat.
     * @return string
     */
    public static function wrap(string $html, \stdClass $resolved): string {
        global $OUTPUT;
        return $OUTPUT->render_from_template('mod_coursekit/content', [
            'html' => $html,
            'tokens' => design_system::style_tokens(),
            'ai' => $resolved->aiassisted ? self::ai_label_context($resolved) : null,
        ]);
    }

    /**
     * Template context for the learner-facing AI label.
     *
     * @param \stdClass $resolved
     * @return array
     */
    public static function ai_label_context(\stdClass $resolved): array {
        $details = get_string('ai_label_details_anon', 'mod_coursekit');
        if ($resolved->aiapprovedby && $resolved->aiapprovedat) {
            $user = \core_user::get_user($resolved->aiapprovedby);
            if ($user && !$user->deleted) {
                $details = get_string('ai_label_details', 'mod_coursekit', [
                    'name' => fullname($user),
                    'date' => userdate($resolved->aiapprovedat, get_string('strftimedate', 'langconfig')),
                ]);
            }
        }
        return [
            'label' => get_string('ai_label', 'mod_coursekit'),
            'details' => $details,
        ];
    }

    /**
     * Is a newer template version available for a copied block?
     *
     * @param \stdClass $instance
     * @return \stdClass|null The template when an update is available.
     */
    public static function update_available(\stdClass $instance): ?\stdClass {
        if ((int) $instance->mode !== self::MODE_COPY || empty($instance->templateid)) {
            return null;
        }
        $template = template_manager::get((int) $instance->templateid);
        if ($template && (int) $template->version > (int) $instance->templateversion) {
            return $template;
        }
        return null;
    }

    /**
     * Copy a template's content and files into a block.
     *
     * @param \stdClass $instance coursekit record, updated in place and saved.
     * @param \stdClass $template
     * @param \context $context Module context.
     */
    public static function copy_from_template(\stdClass $instance, \stdClass $template, \context $context): void {
        global $DB;
        $instance->content = $template->content;
        $instance->contentformat = $template->contentformat;
        $instance->templateversion = $template->version;
        $instance->aiassisted = $template->aiassisted;
        $instance->aiapprovedby = $template->aiapprovedby;
        $instance->aiapprovedat = $template->aiapprovedat;
        $instance->timemodified = time();
        template_manager::copy_files(
            template_manager::FILEAREA,
            context_system::instance()->id,
            $template->id,
            self::FILEAREA,
            $context->id,
            0
        );
        $DB->update_record('coursekit', $instance);
    }
}
