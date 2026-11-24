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
 * AI drafting with EU AI Act safeguards.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

/**
 * AI drafting through the Moodle AI subsystem.
 *
 * Safeguards: off by default, capability gated, user policy acceptance, a prompt that forbids invented facts,
 * a record of every request, mandatory human review before anything is published, and a learner-facing label.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai {
    /** @var string Draft waiting for a person to review it. */
    public const STATUS_PENDING = 'pending';
    /** @var string Draft reviewed and published. */
    public const STATUS_APPROVED = 'approved';
    /** @var string Draft discarded. */
    public const STATUS_REJECTED = 'rejected';
    /** @var string The provider returned an error. */
    public const STATUS_FAILED = 'failed';
    /** @var string Nobody reviewed the draft in time, so it was never published. */
    public const STATUS_EXPIRED = 'expired';

    /** @var string[] Every log status. */
    public const STATUSES = ['pending', 'approved', 'rejected', 'expired', 'failed'];

    /** @var int[] Log retention choices in days (at least six months). */
    public const RETENTIONS = [180, 365, 730, 1825];

    /** @var int Default number of AI requests one person can make in 24 hours. */
    public const DEFAULT_DAILY_LIMIT = 20;

    /** @var string Use the Moodle AI subsystem and the provider the site set up. */
    public const PROVIDER_CORE = 'core';
    /** @var string Use the LMS Labs AI service, charged to LMS Labs credits. */
    public const PROVIDER_LMSLABS = 'lmslabs';

    /**
     * The provider chosen in settings.
     *
     * @return string
     */
    public static function provider(): string {
        $provider = get_config('mod_coursekit', 'aiprovider');
        return $provider === self::PROVIDER_LMSLABS ? self::PROVIDER_LMSLABS : self::PROVIDER_CORE;
    }

    /**
     * Is AI drafting turned on, set up and backed by an approved design system?
     *
     * @return bool
     */
    public static function enabled(): bool {
        if (!get_config('mod_coursekit', 'enableai') || !design_system::is_approved()) {
            return false;
        }
        if (self::provider() === self::PROVIDER_LMSLABS) {
            return lmslabs_client::configured();
        }
        return class_exists('\core_ai\manager') && class_exists('\core_ai\aiactions\generate_text');
    }

    /**
     * Why AI drafting is unavailable, for admins and teachers.
     *
     * @return string|null Null when it is ready.
     */
    public static function unavailable_reason(): ?string {
        if (!get_config('mod_coursekit', 'enableai')) {
            return get_string('ai_disabled', 'mod_coursekit');
        }
        if (!design_system::is_approved()) {
            return get_string('ds_notapproved', 'mod_coursekit');
        }
        if (self::provider() === self::PROVIDER_LMSLABS && !lmslabs_client::configured()) {
            return get_string('lmslabs_notconfigured', 'mod_coursekit');
        }
        return null;
    }

    /**
     * Can the current user draft with AI in this context?
     *
     * @param \context $context
     * @return bool
     */
    public static function available(\context $context): bool {
        if (!self::enabled() || !has_capability('mod/coursekit:useai', $context)) {
            return false;
        }
        if (self::provider() === self::PROVIDER_LMSLABS) {
            return true;
        }
        try {
            $manager = \core\di::get(\core_ai\manager::class);
            return $manager->is_action_available(\core_ai\aiactions\generate_text::class);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Has the user accepted the AI usage policy?
     *
     * @param int $userid
     * @return bool
     */
    public static function policy_accepted(int $userid): bool {
        if (self::provider() === self::PROVIDER_LMSLABS) {
            return (bool) get_user_preferences('mod_coursekit_aipolicy', 0, $userid);
        }
        return (bool) \core_ai\manager::get_user_policy_status($userid);
    }

    /**
     * Record that the user accepted the AI usage policy.
     *
     * @param int $userid
     * @param int $contextid
     */
    public static function accept_policy(int $userid, int $contextid): void {
        if (self::provider() === self::PROVIDER_LMSLABS) {
            set_user_preference('mod_coursekit_aipolicy', time(), $userid);
            return;
        }
        \core_ai\manager::user_policy_accepted($userid, $contextid);
    }

    /**
     * The AI usage policy the user must accept.
     *
     * @return string HTML.
     */
    public static function policy_text(): string {
        if (self::provider() === self::PROVIDER_LMSLABS) {
            return get_string('ai_policy_lmslabs', 'mod_coursekit');
        }
        return get_string('userpolicy', 'core_ai');
    }

    /**
     * Daily request limit per person, 0 for no limit.
     *
     * @return int
     */
    public static function daily_limit(): int {
        $limit = get_config('mod_coursekit', 'aidailylimit');
        return $limit === false ? self::DEFAULT_DAILY_LIMIT : max(0, (int) $limit);
    }

    /**
     * How many more requests the user can make today, or null when there is no limit.
     *
     * @param int $userid
     * @return int|null
     */
    public static function requests_left(int $userid): ?int {
        global $DB;
        $limit = self::daily_limit();
        if (!$limit) {
            return null;
        }
        $used = $DB->count_records_select(
            'coursekit_ailog',
            'userid = :userid AND timecreated > :since',
            ['userid' => $userid, 'since' => time() - DAYSECS]
        );
        return max(0, $limit - $used);
    }

    /**
     * Build the prompt sent to the provider. Only course-level details are included, never learner data.
     *
     * @param string $brief What the user asked for.
     * @param string $category Template category code.
     * @param \stdClass|null $course Course for context, or null for a library template.
     * @return string
     */
    public static function build_prompt(string $brief, string $category, ?\stdClass $course): string {
        $categories = template_manager::get_categories();
        $lines = [get_string('ai_prompt_preamble', 'mod_coursekit'), ''];
        $lines[] = 'Content type: ' . ($categories[$category] ?? $categories['custom']);
        if ($course) {
            $values = content::placeholder_values($course);
            $lines[] = 'Course: ' . html_entity_decode($values['coursefullname']) . ' ('
                . html_entity_decode($values['courseshortname']) . ')';
            if ($values['coursecategory'] !== '') {
                $lines[] = 'Area: ' . html_entity_decode($values['coursecategory']);
            }
            $lines[] = 'Dates: ' . $values['startdate'] . ' to ' . $values['enddate'];
            $outcomes = content::course_outcomes($course);
            if ($outcomes) {
                $lines[] = 'Learning outcomes set in Moodle for this course (use these exactly; do not invent others):';
                foreach ($outcomes as $outcome) {
                    $lines[] = '- ' . $outcome['name'];
                }
            }
        } else {
            $lines[] = 'This is a reusable template for many courses, so use the placeholders for course details.';
        }
        $lines[] = '';
        $lines[] = design_system::prompt_instructions();
        $lines[] = '';
        $lines[] = 'Brief from the teacher: ' . trim($brief);
        return implode("\n", $lines);
    }

    /**
     * Ask the provider for a draft and record the request.
     *
     * @param \context $context
     * @param string $prompt
     * @param string $target instance, template or newtemplate.
     * @param int $targetid
     * @return int Log id of the pending draft.
     * @throws \moodle_exception When the provider fails.
     */
    public static function generate(\context $context, string $prompt, string $target, int $targetid): int {
        global $DB, $USER;
        if (self::requests_left($USER->id) === 0) {
            throw new \moodle_exception('ai_limitreached', 'mod_coursekit', '', self::daily_limit());
        }
        $log = (object) [
            'userid' => $USER->id,
            'contextid' => $context->id,
            'target' => $target,
            'targetid' => $targetid,
            'prompt' => $prompt,
            'response' => '',
            'provider' => self::provider(),
            'credits' => 0,
            'sanitised' => 0,
            'status' => self::STATUS_PENDING,
            'reviewedby' => 0,
            'timecreated' => time(),
            'timereviewed' => 0,
        ];
        $log->id = $DB->insert_record('coursekit_ailog', $log);

        try {
            [$raw, $credits, $model] = self::call_provider($context, $prompt);
        } catch (\Throwable $e) {
            $DB->update_record('coursekit_ailog', (object) ['id' => $log->id, 'status' => self::STATUS_FAILED,
                'response' => $e->getMessage()]);
            if ($e instanceof \moodle_exception) {
                throw $e;
            }
            throw new \moodle_exception('lmslabs_unreachable', 'mod_coursekit');
        }
        [$html, $changes] = design_system::enforce(self::clean_output($raw));
        $DB->update_record('coursekit_ailog', (object) ['id' => $log->id, 'response' => $html,
            'credits' => $credits, 'sanitised' => $changes, 'model' => \core_text::substr($model, 0, 100)]);

        \mod_coursekit\event\ai_content_generated::create([
            'objectid' => $log->id,
            'context' => $context,
            'other' => ['target' => $target, 'targetid' => $targetid],
        ])->trigger();
        return $log->id;
    }

    /**
     * Send the prompt to the chosen provider.
     *
     * @param \context $context
     * @param string $prompt
     * @return array [string generated text, int credits charged, string model or request id].
     * @throws \moodle_exception
     */
    protected static function call_provider(\context $context, string $prompt): array {
        global $USER;
        if (self::provider() === self::PROVIDER_LMSLABS) {
            $result = lmslabs_client::generate($prompt);
            return [$result['content'], $result['credits'], $result['model']];
        }
        $action = new \core_ai\aiactions\generate_text(
            contextid: $context->id,
            userid: $USER->id,
            prompttext: $prompt,
        );
        $manager = \core\di::get(\core_ai\manager::class);
        $response = $manager->process_action($action);
        if (!$response->get_success()) {
            throw new \moodle_exception('ai_error', 'mod_coursekit', '', $response->get_errormessage());
        }
        $data = $response->get_response_data();
        $model = method_exists($response, 'get_model_used') ? (string) $response->get_model_used() : '';
        if ($model === '' && !empty($data['id'])) {
            $model = (string) $data['id'];
        }
        return [(string) ($data['generatedcontent'] ?? ''), 0, $model];
    }

    /**
     * Tidy provider output: drop Markdown code fences and convert plain text to paragraphs.
     *
     * @param string $text
     * @return string HTML.
     */
    public static function clean_output(string $text): string {
        $text = trim($text);
        $fence = str_repeat(chr(96), 3);
        $text = preg_replace('/^' . $fence . '[a-z]*\s*|\s*' . $fence . '$/i', '', $text);
        if ($text !== strip_tags($text)) {
            return $text;
        }
        $paragraphs = preg_split('/\n\s*\n/', $text);
        return implode("\n", array_map(fn($p) => '<p>' . nl2br(s(trim($p))) . '</p>', $paragraphs));
    }

    /**
     * Compare HTML loosely: ignore whitespace differences the editor adds.
     *
     * @param string $html
     * @return string
     */
    protected static function normalise(string $html): string {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/>\s+</', '><', $html)));
    }

    /**
     * Share of approved drafts the reviewer changed before publishing, over the last 90 days.
     *
     * @return array approved (int), edited (int), percent (int|null).
     */
    public static function oversight_stats(): array {
        global $DB;
        $params = ['status' => self::STATUS_APPROVED, 'since' => time() - 90 * DAYSECS];
        $approved = $DB->count_records_select('coursekit_ailog', 'status = :status AND timereviewed > :since', $params);
        $edited = $DB->count_records_select(
            'coursekit_ailog',
            'status = :status AND timereviewed > :since AND edited = 1',
            $params
        );
        return [
            'approved' => $approved,
            'edited' => $edited,
            'percent' => $approved ? (int) round(100 * $edited / $approved) : null,
        ];
    }

    /**
     * Get a pending draft that belongs to the current user.
     *
     * @param int $logid
     * @param string $target
     * @param int $targetid
     * @return \stdClass
     */
    public static function get_pending(int $logid, string $target, int $targetid): \stdClass {
        global $DB, $USER;
        return $DB->get_record('coursekit_ailog', [
            'id' => $logid,
            'userid' => $USER->id,
            'target' => $target,
            'targetid' => $targetid,
            'status' => self::STATUS_PENDING,
        ], '*', MUST_EXIST);
    }

    /**
     * Close a draft as approved or rejected.
     *
     * @param \stdClass $log
     * @param string $status
     * @param int $targetid Final target id (for new templates).
     * @param string|null $final The approved content, for the record.
     */
    public static function close(\stdClass $log, string $status, int $targetid = 0, ?string $final = null): void {
        global $DB, $USER;
        $update = (object) [
            'id' => $log->id,
            'status' => $status,
            'reviewedby' => $USER->id,
            'timereviewed' => time(),
        ];
        if ($final !== null) {
            $update->finalcontent = $final;
            $update->edited = (int) (self::normalise($final) !== self::normalise((string) $log->response));
        }
        if ($targetid) {
            $update->targetid = $targetid;
        }
        $DB->update_record('coursekit_ailog', $update);
        if ($status === self::STATUS_APPROVED) {
            \mod_coursekit\event\ai_content_approved::create([
                'objectid' => $log->id,
                'context' => \context::instance_by_id($log->contextid),
                'other' => ['target' => $log->target, 'targetid' => $targetid ?: (int) $log->targetid],
            ])->trigger();
        }
    }
}
