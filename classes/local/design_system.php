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
 * Admin-approved design system for Course Kit content.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

/**
 * The approved set of content components, brand tokens and the HTML sanitiser that enforces them.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class design_system {
    /** @var string[] Elements allowed in generated content. */
    public const ALLOWED_TAGS = ['h3', 'h4', 'h5', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'a', 'br', 'table', 'thead',
        'tbody', 'tr', 'th', 'td', 'div', 'span', 'details', 'summary', 'blockquote', 'hr', 'dl', 'dt', 'dd', 'caption'];

    /** @var string[] Media elements kept only for content written or edited by a person. */
    public const MEDIA_TAGS = ['img', 'video', 'audio', 'source', 'track'];

    /** @var array Attributes allowed per element (besides class). */
    public const ALLOWED_ATTRS = ['a' => ['href', 'title'], 'th' => ['scope', 'colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'], 'details' => ['open'], 'img' => ['src', 'alt', 'width', 'height'],
        'video' => ['src', 'controls', 'poster', 'width', 'height', 'title'], 'audio' => ['src', 'controls', 'title'],
        'source' => ['src', 'type'], 'track' => ['src', 'kind', 'srclang', 'label', 'default']];

    /** @var string[] Radius choices in px. */
    public const RADII = ['4' => 4, '8' => 8, '12' => 12, '16' => 16];

    /**
     * Every component the plugin ships. Classes listed are the only classes the component may use.
     *
     * @return array Keyed by component code: classes[], html (example).
     */
    public static function components(): array {
        $sampleimage = (new \moodle_url('/mod/coursekit/pix/figure-sample.svg'))->out(false);
        return [
            'hero' => [
                'classes' => ['ck-hero', 'ck-eyebrow'],
                'html' => '<div class="ck-hero"><p class="ck-eyebrow">Welcome</p><h3>Welcome to {coursefullname}</h3>'
                    . '<p>One or two sentences that set the scene.</p></div>',
            ],
            'outcomes' => [
                'classes' => ['ck-outcomes', 'ck-outcomes--auto', 'ck-outcomes__title'],
                'html' => '<div class="ck-outcomes ck-outcomes--auto"><p class="ck-outcomes__title">By the end of this '
                    . 'course you will be able to</p><ul><li>Explain the main food safety hazards in a kitchen</li>'
                    . '<li>Apply hygiene controls during food preparation</li><li>Record and report temperature checks</li>'
                    . '</ul></div>',
            ],
            'callout' => [
                'classes' => ['ck-callout', 'ck-callout--info', 'ck-callout--success', 'ck-callout--warning',
                    'ck-callout--tip', 'ck-callout--important', 'ck-callout__title'],
                'html' => '<div class="ck-callout ck-callout--info"><p class="ck-callout__title">Before you start</p>'
                    . '<p>Read the marking guide for each task.</p></div>',
            ],
            'cards' => [
                'classes' => ['ck-cards', 'ck-card'],
                'html' => '<div class="ck-cards"><div class="ck-card"><h4>Learn</h4><p>Short weekly topics.</p></div>'
                    . '<div class="ck-card"><h4>Practise</h4><p>Hands-on activities.</p></div>'
                    . '<div class="ck-card"><h4>Show</h4><p>Assessments with feedback.</p></div></div>',
            ],
            'steps' => [
                'classes' => ['ck-steps'],
                'html' => '<ol class="ck-steps"><li><strong>Open the task</strong> on the course page.</li>'
                    . '<li><strong>Upload your work</strong> and select Submit.</li>'
                    . '<li><strong>Check the status</strong> shows Submitted for grading.</li></ol>',
            ],
            'timeline' => [
                'classes' => ['ck-timeline', 'ck-timeline__when'],
                'html' => '<ol class="ck-timeline"><li><p class="ck-timeline__when">Week 1</p><p>Orientation and food '
                    . 'safety basics</p></li><li><p class="ck-timeline__when">Week 4</p><p>Assessment 1 due</p></li>'
                    . '<li><p class="ck-timeline__when">Week 8</p><p>Practical observation in the kitchen</p></li></ol>',
            ],
            'checklist' => [
                'classes' => ['ck-checklist'],
                'html' => '<ul class="ck-checklist"><li>Update your profile</li><li>Read the course outline</li>'
                    . '<li>Introduce yourself in the forum</li></ul>',
            ],
            'accordion' => [
                'classes' => ['ck-accordion'],
                'html' => '<details class="ck-accordion"><summary>Can I get an extension?</summary>'
                    . '<p>Yes. Contact {teachers} before the due date.</p></details>',
            ],
            'glossary' => [
                'classes' => ['ck-glossary'],
                'html' => '<dl class="ck-glossary"><dt>Hazard</dt><dd>Anything that could cause harm to a customer or '
                    . 'worker.</dd><dt>Control</dt><dd>A step that removes a hazard or reduces it to a safe level.</dd></dl>',
            ],
            'stats' => [
                'classes' => ['ck-stats', 'ck-stat', 'ck-stat__value', 'ck-stat__label'],
                'html' => '<div class="ck-stats"><div class="ck-stat"><span class="ck-stat__value">12</span>'
                    . '<span class="ck-stat__label">weeks</span></div><div class="ck-stat"><span class="ck-stat__value">'
                    . '4</span><span class="ck-stat__label">assessments</span></div><div class="ck-stat">'
                    . '<span class="ck-stat__value">6 h</span><span class="ck-stat__label">per week</span></div></div>',
            ],
            'table' => [
                'classes' => ['ck-table'],
                'html' => '<table class="ck-table"><thead><tr><th scope="col">Week</th><th scope="col">Topic</th>'
                    . '</tr></thead><tbody><tr><td>1</td><td>Food safety basics</td></tr><tr><td>2</td>'
                    . '<td>Hazards and controls</td></tr></tbody></table>',
            ],
            'keypoint' => [
                'classes' => ['ck-keypoint'],
                'html' => '<blockquote class="ck-keypoint"><p>Safe food handling protects every customer, every '
                    . 'time.</p></blockquote>',
            ],
            'quote' => [
                'classes' => ['ck-quote', 'ck-quote__by'],
                'html' => '<blockquote class="ck-quote"><p>The practical weeks made everything click. I use these '
                    . 'skills every shift.</p><p class="ck-quote__by">Past learner, 2026</p></blockquote>',
            ],
            'contact' => [
                'classes' => ['ck-contact', 'ck-contact__name'],
                'html' => '<div class="ck-contact"><p class="ck-contact__name">{teachers}</p><p>Your teaching team. '
                    . 'Send us a message in Moodle and we will reply within two working days.</p></div>',
            ],
            'resources' => [
                'classes' => ['ck-resources'],
                'html' => '<ul class="ck-resources"><li><a href="#">Student handbook</a></li>'
                    . '<li><a href="#">Assessment guide</a></li><li><a href="#">Support services</a></li></ul>',
            ],
            'button' => [
                'classes' => ['ck-button', 'ck-button--secondary'],
                'html' => '<p><a class="ck-button" href="#">Start week 1</a> <a class="ck-button ck-button--secondary" '
                    . 'href="#">Read the outline</a></p>',
            ],
            'figure' => [
                'classes' => ['ck-figure', 'ck-figure__caption'],
                'ai' => false,
                'html' => '<div class="ck-figure"><img src="' . $sampleimage . '" alt="A clean, organised commercial '
                    . 'kitchen bench"><p class="ck-figure__caption">Keep benches clear and sanitised between tasks.</p></div>',
            ],
            'pill' => [
                'classes' => ['ck-pill'],
                'html' => '<p><span class="ck-pill">Required</span> <span class="ck-pill">30 min</span></p>',
            ],
        ];
    }

    /**
     * Components the site admin has switched on.
     *
     * @return string[] Component codes.
     */
    public static function enabled_components(): array {
        $config = get_config('mod_coursekit', 'dscomponents');
        $all = array_keys(self::components());
        if ($config === false || $config === null) {
            return $all;
        }
        return array_values(array_intersect($all, array_filter(explode(',', $config))));
    }

    /**
     * Enabled components that AI drafts may use (images and other media are left to people).
     *
     * @return string[] Component codes.
     */
    public static function ai_components(): array {
        $components = self::components();
        return array_values(array_filter(
            self::enabled_components(),
            fn($code) => $components[$code]['ai'] ?? true
        ));
    }

    /**
     * Current design settings.
     *
     * @return array accent, radius, components.
     */
    public static function settings(): array {
        $accent = get_config('mod_coursekit', 'dsaccent');
        if (!is_string($accent) || !preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $accent = '#0f6cbf';
        }
        $radius = (string) get_config('mod_coursekit', 'dsradius');
        if (!array_key_exists($radius, self::RADII)) {
            $radius = '12';
        }
        return ['accent' => strtolower($accent), 'radius' => $radius, 'components' => self::enabled_components()];
    }

    /**
     * Fingerprint of the current settings, used to tell whether the approval is still valid.
     *
     * @return string
     */
    public static function fingerprint(): string {
        return sha1(json_encode(self::settings()));
    }

    /**
     * Has the site admin approved the current design settings?
     *
     * @return bool
     */
    public static function is_approved(): bool {
        $approved = get_config('mod_coursekit', 'dsapprovedhash');
        return $approved && hash_equals($approved, self::fingerprint());
    }

    /**
     * Approve the current design settings.
     *
     * @param int $userid
     */
    public static function approve(int $userid): void {
        set_config('dsapprovedhash', self::fingerprint(), 'mod_coursekit');
        set_config('dsapprovedby', $userid, 'mod_coursekit');
        set_config('dsapprovedat', time(), 'mod_coursekit');
    }

    /**
     * Approval status for display.
     *
     * @return array approved, changed, never, approvedinfo.
     */
    public static function status(): array {
        $approvedby = (int) get_config('mod_coursekit', 'dsapprovedby');
        $approvedat = (int) get_config('mod_coursekit', 'dsapprovedat');
        $approved = self::is_approved();
        $user = $approvedby ? \core_user::get_user($approvedby) : null;
        $who = ($user && !$user->deleted) ? fullname($user) : '';
        return [
            'approved' => $approved,
            'changed' => !$approved && $approvedat > 0,
            'never' => !$approved && !$approvedat,
            'approvedinfo' => $approved && $approvedat ? get_string(
                'ds_approvedby',
                'mod_coursekit',
                ['name' => $who, 'date' => userdate($approvedat, get_string('strftimedatetimeshort', 'langconfig'))]
            ) : '',
        ];
    }

    /**
     * A ready-made prompt for any AI assistant, describing the approved style.
     *
     * @return string Markdown.
     */
    public static function ai_prompt(): string {
        $fence = str_repeat(chr(96), 3);
        global $SITE;
        $settings = self::settings();
        $components = self::components();
        $status = self::status();
        $radius = self::RADII[$settings['radius']];
        $lines = [
            '# Course Kit style guide for AI assistants',
            '',
            'Site: ' . format_string($SITE->fullname, true, ['escape' => false]),
            'Design system: ' . ($status['approved'] ? strip_tags($status['approvedinfo']) : 'NOT APPROVED YET'),
            'Brand colour: ' . $settings['accent'] . '. Corner radius: ' . $radius . 'px. Font: Noto Sans (set by Moodle).',
            '',
            '## Your task',
            'You help teachers write Moodle course content (course outlines, introductions, instructions, weekly plans).',
            'Reply with HTML only, ready to paste into the Moodle editor (use the editor\'s source code view).',
            '',
            '## Rules',
            '- Use only the approved components below, plus plain h3, h4, p, ul, ol, li, strong, em, a and br.',
            '- Start headings at h3. Never use h1 or h2.',
            '- Do not add any other class, any style attribute, ids, scripts, images, iframes or forms.',
            '  Course Kit removes anything outside this list.',
            '- Write clear, inclusive, plain English in short paragraphs.',
            '- Tables need a header row with scope="col". Link text must say where it goes.',
            '- Never invent facts, dates, names, policies or contact details. Where a detail is unknown,',
            '  write a gap in square brackets, for example [add assessment due date].',
            '',
            '## Placeholders (keep exactly as written, they fill in automatically)',
        ];
        foreach (content::PLACEHOLDERS as $placeholder) {
            $lines[] = '- {' . $placeholder . '}';
        }
        $lines[] = '';
        $lines[] = '## Approved components';
        foreach (self::ai_components() as $code) {
            $lines[] = '';
            $lines[] = '### ' . get_string('ds_c_' . $code, 'mod_coursekit') . ': '
                . get_string('ds_c_' . $code . '_desc', 'mod_coursekit');
            $lines[] = $fence . 'html';
            $lines[] = $components[$code]['html'];
            $lines[] = $fence;
        }
        $lines[] = '';
        $lines[] = '## EU AI Act reminder for the person using this prompt';
        $lines[] = '- Check every fact, date and instruction, and edit the draft before publishing it.';
        $lines[] = '- When you paste AI-generated text into Course Kit, tick "Includes AI-generated text" so learners';
        $lines[] = '  see the "AI-assisted, reviewed by a person" label.';
        $lines[] = '- Do not paste learner names or other personal information into the AI tool.';
        return implode("\n", $lines) . "\n";
    }

    /**
     * Inline CSS custom properties for the content wrapper.
     *
     * @return string
     */
    public static function style_tokens(): string {
        $settings = self::settings();
        [$r, $g, $b] = sscanf($settings['accent'], '#%02x%02x%02x');
        return '--ck-accent:' . $settings['accent'] . ';--ck-accent-rgb:' . "$r,$g,$b"
            . ';--ck-accent-text:' . self::readable_shade($settings['accent'], '#ffffff')
            . ';--ck-accent-text-dark:' . self::readable_shade($settings['accent'], '#1d2125')
            . ';--ck-radius:' . self::RADII[$settings['radius']] . 'px';
    }

    /**
     * WCAG relative luminance of a colour.
     *
     * @param string $hex #rrggbb.
     * @return float
     */
    public static function luminance(string $hex): float {
        $channels = array_map(function ($value) {
            $c = $value / 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, sscanf($hex, '#%02x%02x%02x'));
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * WCAG contrast ratio between two colours.
     *
     * @param string $a #rrggbb.
     * @param string $b #rrggbb.
     * @return float From 1 to 21.
     */
    public static function contrast(string $a, string $b): float {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * The accent itself when it reads well on the background, otherwise the nearest darker or lighter shade
     * that reaches WCAG AA (4.5:1).
     *
     * @param string $accent #rrggbb.
     * @param string $background #rrggbb.
     * @return string #rrggbb.
     */
    public static function readable_shade(string $accent, string $background): string {
        $accent = strtolower($accent);
        if (self::contrast($accent, $background) >= 4.5) {
            return $accent;
        }
        $towards = self::luminance($background) > 0.5 ? 0 : 255;
        [$r, $g, $b] = sscanf($accent, '#%02x%02x%02x');
        for ($step = 1; $step <= 20; $step++) {
            $mix = fn($c) => (int) round($c + ($towards - $c) * $step / 20);
            $shade = sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
            if (self::contrast($shade, $background) >= 4.5) {
                return $shade;
            }
        }
        return $towards ? '#ffffff' : '#000000';
    }

    /**
     * Contrast warnings for the design studio.
     *
     * @return array light (bool), dark (bool), ratio (string).
     */
    public static function accent_check(): array {
        $accent = self::settings()['accent'];
        return [
            'lightok' => self::contrast($accent, '#ffffff') >= 4.5,
            'darkok' => self::contrast($accent, '#1d2125') >= 4.5,
            'ratio' => format_float(self::contrast($accent, '#ffffff'), 1),
        ];
    }

    /**
     * Classes allowed by the enabled components.
     *
     * @return string[]
     */
    public static function allowed_classes(): array {
        $components = self::components();
        $classes = [];
        foreach (self::enabled_components() as $code) {
            $classes = array_merge($classes, $components[$code]['classes']);
        }
        return array_values(array_unique($classes));
    }

    /**
     * The design system description added to AI prompts.
     *
     * @return string
     */
    public static function prompt_instructions(): string {
        $components = self::components();
        $lines = ['Format the content as HTML using ONLY these approved components. Use plain h3, h4, p, ul, ol, '
            . 'li, strong, em and a elements between components. Do not use any other class, any style attribute, '
            . 'any id, scripts, images or iframes.'];
        foreach (self::ai_components() as $code) {
            $lines[] = '- ' . $code . ': ' . $components[$code]['html'];
        }
        return implode("\n", $lines);
    }

    /**
     * Enforce the design system on HTML: drop disallowed elements, attributes and classes.
     *
     * @param string $html
     * @param bool $allowmedia Keep images, video and audio (for content a person wrote or edited).
     * @return array [string html, int number of changes made].
     */
    public static function enforce(string $html, bool $allowmedia = false): array {
        $changes = 0;
        if (trim($html) === '') {
            return ['', 0];
        }
        $allowedclasses = array_flip(self::allowed_classes());
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="ckroot">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->getElementById('ckroot');
        if (!$root) {
            return [content::clean($html), 1];
        }
        $changes += self::clean_node($root, $allowedclasses, $allowmedia);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return [content::clean(trim($out)), $changes];
    }

    /**
     * Recursively clean a node's children.
     *
     * @param \DOMNode $node
     * @param array $allowedclasses Flipped list of class names.
     * @param bool $allowmedia Keep images, video and audio.
     * @return int Number of changes.
     */
    protected static function clean_node(\DOMNode $node, array $allowedclasses, bool $allowmedia = false): int {
        $changes = 0;
        $children = iterator_to_array($node->childNodes);
        foreach ($children as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            $ismedia = in_array($tag, self::MEDIA_TAGS);
            if (
                in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math'])
                    || ($ismedia && !$allowmedia)
            ) {
                $node->removeChild($child);
                $changes++;
                continue;
            }
            $changes += self::clean_node($child, $allowedclasses, $allowmedia);
            if (in_array($tag, ['h1', 'h2'])) {
                $replacement = $child->ownerDocument->createElement('h3');
                while ($child->firstChild) {
                    $replacement->appendChild($child->firstChild);
                }
                $node->replaceChild($replacement, $child);
                $changes++;
                continue;
            }
            if (!in_array($tag, self::ALLOWED_TAGS) && !$ismedia) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                $changes++;
                continue;
            }
            $allowedattrs = self::ALLOWED_ATTRS[$tag] ?? [];
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if ($name === 'class') {
                    $kept = array_filter(
                        preg_split('/\s+/', trim($attr->value)),
                        fn($c) => isset($allowedclasses[$c])
                    );
                    $original = array_filter(preg_split('/\s+/', trim($attr->value)));
                    if (count($kept) !== count($original)) {
                        $changes++;
                    }
                    if ($kept) {
                        $child->setAttribute('class', implode(' ', $kept));
                    } else {
                        $child->removeAttribute('class');
                    }
                } else if (!in_array($name, $allowedattrs)) {
                    $child->removeAttribute($attr->name);
                    $changes++;
                } else if (
                    in_array($name, ['href', 'src', 'poster'])
                        && !preg_match('~^(https?://|mailto:|#|/(?!/)|@@PLUGINFILE@@/)~i', trim($attr->value))
                ) {
                    $child->removeAttribute($attr->name);
                    $changes++;
                }
            }
            // Wrapper divs and spans with no approved class add nothing: unwrap them.
            if (in_array($tag, ['div', 'span']) && !$child->hasAttribute('class')) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                $changes++;
            }
        }
        return $changes;
    }
}
