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
        $html = self::apply_outcomes($html, $course);
        $html = self::format($html, $resolved->format, $context, ['overflowdiv' => true]);
        return self::wrap($html, $resolved);
    }

    /**
     * Run format_text() while keeping native accordions (details and summary) working on every supported Moodle
     * version. Moodle's HTML cleaner only allows these elements from Moodle 5.3, so they are swapped for marked
     * divs before cleaning and swapped back afterwards. Only the element names change; attributes are cleaned.
     *
     * @param string $html
     * @param int $format
     * @param \context $context
     * @param array $options Extra format_text() options.
     * @return string
     */
    public static function format(string $html, int $format, \context $context, array $options = []): string {
        $html = self::protect_disclosures($html);
        $html = format_text($html, $format, ['context' => $context] + $options);
        return self::restore_disclosures($html);
    }

    /**
     * Clean HTML with Moodle's cleaner, keeping accordions on every supported version.
     *
     * @param string $html
     * @return string
     */
    public static function clean(string $html): string {
        return self::restore_disclosures(clean_text(self::protect_disclosures($html), FORMAT_HTML));
    }

    /**
     * Swap details and summary elements for divs carrying marker classes.
     *
     * @param string $html
     * @return string
     */
    public static function protect_disclosures(string $html): string {
        if (stripos($html, '<details') === false) {
            return $html;
        }
        $doc = self::load_fragment($html);
        if (!$doc) {
            return $html;
        }
        $xpath = new \DOMXPath($doc);
        foreach (iterator_to_array($xpath->query('//details | //summary')) as $element) {
            $isdetails = strtolower($element->nodeName) === 'details';
            $marker = $isdetails ? 'ck-x-details' : 'ck-x-summary';
            if ($isdetails && $element->hasAttribute('open')) {
                $marker .= ' ck-x-open';
            }
            $classes = trim($element->getAttribute('class') . ' ' . $marker);
            self::rename($element, 'div', $classes);
        }
        return self::save_fragment($doc);
    }

    /**
     * Turn marked divs back into details and summary elements after cleaning.
     *
     * @param string $html
     * @return string
     */
    public static function restore_disclosures(string $html): string {
        if (strpos($html, 'ck-x-') === false) {
            return $html;
        }
        $doc = self::load_fragment($html);
        if (!$doc) {
            return $html;
        }
        $xpath = new \DOMXPath($doc);
        $query = '//div[contains(concat(" ", normalize-space(@class), " "), " %s ")]';
        foreach (['ck-x-summary' => 'summary', 'ck-x-details' => 'details'] as $marker => $tag) {
            foreach (iterator_to_array($xpath->query(sprintf($query, $marker))) as $element) {
                $classes = preg_split('/\s+/', trim($element->getAttribute('class')));
                $open = in_array('ck-x-open', $classes);
                $classes = array_diff($classes, ['ck-x-details', 'ck-x-summary', 'ck-x-open']);
                $new = self::rename($element, $tag, implode(' ', $classes));
                if ($open) {
                    $new->setAttribute('open', 'open');
                }
            }
        }
        return self::save_fragment($doc);
    }

    /**
     * Replace an element with a new one of another name, keeping its children and only the given classes.
     *
     * @param \DOMElement $element
     * @param string $tag
     * @param string $classes
     * @return \DOMElement The new element.
     */
    protected static function rename(\DOMElement $element, string $tag, string $classes): \DOMElement {
        $new = $element->ownerDocument->createElement($tag);
        if ($classes !== '') {
            $new->setAttribute('class', $classes);
        }
        while ($element->firstChild) {
            $new->appendChild($element->firstChild);
        }
        $element->parentNode->replaceChild($new, $element);
        return $new;
    }

    /**
     * Parse an HTML fragment into a document with a known root.
     *
     * @param string $html
     * @return \DOMDocument|null
     */
    public static function load_fragment(string $html): ?\DOMDocument {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="ckfragment">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $doc->getElementById('ckfragment') ? $doc : null;
    }

    /**
     * Serialise a fragment loaded with load_fragment().
     *
     * @param \DOMDocument $doc
     * @return string
     */
    public static function save_fragment(\DOMDocument $doc): string {
        $out = '';
        foreach ($doc->getElementById('ckfragment')->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    /**
     * Is Moodle's learning outcomes feature switched on?
     *
     * @return bool
     */
    public static function outcomes_enabled(): bool {
        global $CFG;
        return !empty($CFG->enableoutcomes);
    }

    /**
     * The course's learning outcomes from Moodle (site and course outcomes used in the course).
     *
     * @param \stdClass $course
     * @return array Each with name (plain text), description (plain text) and activities (count, Moodle 5.3+).
     */
    public static function course_outcomes(\stdClass $course): array {
        global $CFG;
        if (!self::outcomes_enabled() || empty($course->id) || $course->id == SITEID) {
            return [];
        }
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->libdir . '/grade/grade_outcome.php');
        $out = [];
        foreach (\grade_outcome::fetch_all_available($course->id) ?: [] as $outcome) {
            $activities = null;
            if (method_exists('\grade_outcome', 'get_modules_mapped_to_course_outcomes')) {
                $activities = count(\grade_outcome::get_modules_mapped_to_course_outcomes((int) $outcome->id, (int) $course->id));
            }
            $out[] = [
                'name' => trim(html_entity_decode(strip_tags($outcome->get_name()), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'description' => trim(html_entity_decode(
                    strip_tags((string) $outcome->description),
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8'
                )),
                'activities' => $activities,
            ];
        }
        return $out;
    }

    /**
     * URL of Moodle's learning outcomes page for a course (Moodle 5.3 and later), or null.
     *
     * @param \stdClass $course
     * @return \moodle_url|null
     */
    public static function outcomes_page(\stdClass $course): ?\moodle_url {
        global $CFG;
        $public = is_dir($CFG->dirroot . '/public') ? $CFG->dirroot . '/public' : $CFG->dirroot;
        if (
            !self::outcomes_enabled() || empty($course->id)
                || !(file_exists($CFG->dirroot . '/course/learningoutcomes.php')
                    || file_exists($public . '/course/learningoutcomes.php'))
        ) {
            return null;
        }
        return new \moodle_url('/course/learningoutcomes.php', ['id' => $course->id]);
    }

    /**
     * Fill "live" learning outcome components with the course's real outcomes from Moodle. When the course has
     * none, or outcomes are switched off, the list the author wrote stays as it is.
     *
     * @param string $html
     * @param \stdClass $course
     * @return string
     */
    public static function apply_outcomes(string $html, \stdClass $course): string {
        if (strpos($html, 'ck-outcomes--auto') === false) {
            return $html;
        }
        $outcomes = self::course_outcomes($course);
        if (!$outcomes) {
            return $html;
        }
        $doc = self::load_fragment($html);
        if (!$doc) {
            return $html;
        }
        $xpath = new \DOMXPath($doc);
        $query = '//*[contains(concat(" ", normalize-space(@class), " "), " ck-outcomes--auto ")]';
        $page = self::outcomes_page($course);
        foreach (iterator_to_array($xpath->query($query)) as $box) {
            foreach (iterator_to_array($xpath->query('./ul | ./ol | ./p[@class="ck-outcomes__link"]', $box)) as $old) {
                $box->removeChild($old);
            }
            $list = $doc->createElement('ul');
            foreach ($outcomes as $outcome) {
                $item = $doc->createElement('li');
                $item->appendChild($doc->createElement('strong'))->appendChild($doc->createTextNode($outcome['name']));
                if ($outcome['description'] !== '') {
                    $item->appendChild($doc->createElement('br'));
                    $item->appendChild($doc->createTextNode(shorten_text($outcome['description'], 200)));
                }
                $list->appendChild($item);
            }
            $box->appendChild($list);
            if ($page) {
                $link = $doc->createElement('p');
                $link->setAttribute('class', 'ck-outcomes__link');
                $anchor = $doc->createElement('a');
                $anchor->setAttribute('href', $page->out(false));
                $anchor->appendChild($doc->createTextNode(get_string('outcomes_link', 'mod_coursekit')));
                $link->appendChild($anchor);
                $box->appendChild($link);
            }
        }
        return self::save_fragment($doc);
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
        template_manager::purge_caches();
    }
}
