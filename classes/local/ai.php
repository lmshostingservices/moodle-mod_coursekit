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

    /** @var string Use the LMS Labs AI service, charged to LMS Labs credits. */
    public const PROVIDER_LMSLABS = 'lmslabs';
    /**
     * @var string Bring your own AI: the site's Moodle AI providers or its own Anthropic, OpenAI or Gemini key,
     * set once for every LMS Labs plugin in AI Grader Central Config (local_aiconfig). Needs a yearly licence.
     */
    public const PROVIDER_BYOK = 'byok';
    /**
     * @var string Moodle AI called directly, as Course Kit 1.2 did. Only used while a site upgraded from 1.2
     * is in its transition period (see transition_until()), and stored in older log rows.
     */
    public const PROVIDER_CORE = 'core';

    /** @var string Frankenstyle name the licence must cover. */
    public const COMPONENT = 'mod_coursekit';
    /** @var int Lowest local_aiconfig version with the Bring your own AI engine and per-plugin plans (1.2.0). */
    public const AICONFIG_MIN_VERSION = 2026112700;
    /** @var int Days a site upgraded from 1.2 keeps using Moodle AI directly before it needs a licence. */
    public const TRANSITION_DAYS = 30;

    /**
     * The provider chosen in settings: LMS Labs credits or Bring your own AI.
     *
     * @return string
     */
    public static function provider(): string {
        $provider = get_config('mod_coursekit', 'aiprovider');
        return $provider === self::PROVIDER_BYOK ? self::PROVIDER_BYOK : self::PROVIDER_LMSLABS;
    }

    /**
     * Is the shared Bring your own AI engine (local_aiconfig 1.2.0 or later) installed?
     *
     * @return bool
     */
    public static function engine_installed(): bool {
        if (!class_exists('\\local_aiconfig\\byok\\ai') || !class_exists('\\local_aiconfig\\byok\\licence')) {
            return false;
        }
        return (int) get_config('local_aiconfig', 'version') >= self::AICONFIG_MIN_VERSION;
    }

    /**
     * When a site upgraded from Course Kit 1.2 with Moodle AI stops using it without a licence, or 0.
     *
     * @return int
     */
    public static function transition_until(): int {
        return (int) get_config('mod_coursekit', 'moodleaiuntil');
    }

    /**
     * Where Bring your own AI calls go right now.
     *
     * @return string|null engine (local_aiconfig, licensed and ready), core (Moodle AI directly, transition
     *                     period only) or null when Bring your own AI cannot be used.
     */
    public static function byok_route(): ?string {
        if (self::engine_installed()) {
            $source = \local_aiconfig\byok\router::source(self::COMPONENT, \local_aiconfig\byok\router::TEXT);
            if ($source !== \local_aiconfig\byok\router::CREDITS) {
                return 'engine';
            }
        }
        if (self::transition_until() > time() && self::core_ready()) {
            return 'core';
        }
        return null;
    }

    /**
     * Can the Moodle AI subsystem generate text on this site?
     *
     * @return bool
     */
    protected static function core_ready(): bool {
        if (!class_exists('\\core_ai\\manager') || !class_exists('\\core_ai\\aiactions\\generate_text')) {
            return false;
        }
        try {
            $manager = \core\di::get(\core_ai\manager::class);
            return $manager->is_action_available(\core_ai\aiactions\generate_text::class);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * The site's Bring your own AI licence, as the shared engine sees it for Course Kit.
     *
     * @return array|null The engine's licence status (byok, reason, plan, until, ingrace, ...), or null without the engine.
     */
    public static function licence_status(): ?array {
        if (!self::engine_installed()) {
            return null;
        }
        return \local_aiconfig\byok\licence::status(self::COMPONENT);
    }

    /**
     * Why Bring your own AI cannot be used now, or null when it can.
     *
     * @return string|null
     */
    public static function byok_reason(): ?string {
        if (self::byok_route() !== null) {
            return null;
        }
        if (!self::engine_installed()) {
            return get_string('byok_noengine', 'mod_coursekit');
        }
        $status = self::licence_status();
        if (empty($status['byok'])) {
            $reason = in_array($status['reason'], ['nokey', 'invalid', 'wrongsite', 'nobyok', 'revoked', 'expired', 'notcovered'])
                ? $status['reason'] : 'nokey';
            return get_string('byok_licence_' . $reason, 'mod_coursekit');
        }
        $source = \local_aiconfig\byok\router::configured(\local_aiconfig\byok\router::TEXT);
        if ($source === \local_aiconfig\byok\router::CREDITS) {
            return get_string('byok_textcredits', 'mod_coursekit');
        }
        return get_string('byok_notready', 'mod_coursekit');
    }

    /**
     * Template context for the Bring your own AI licence panel in the admin centre.
     *
     * @param string $provider The chosen provider.
     * @return array
     */
    public static function licence_panel(string $provider): array {
        $status = self::licence_status();
        $route = self::byok_route();
        $until = self::transition_until();
        $date = fn(int $time) => $time ? userdate($time, get_string('strftimedate', 'langconfig')) : '';
        return [
            'engine' => self::engine_installed(),
            'active' => !empty($status['byok']),
            'plan' => $status ? ucfirst((string) $status['plan']) : '',
            'ingrace' => !empty($status['ingrace']),
            'graceuntil' => $date((int) ($status['until'] ?? 0)),
            'renews' => $date((int) ($status['renews'] ?? 0)),
            'ending' => !empty($status['ending']),
            'model' => $route === 'engine' ? self::engine_model() : '',
            'transition' => $provider === self::PROVIDER_BYOK && $route === 'core',
            'transitionuntil' => $date($until),
            'reason' => $provider === self::PROVIDER_BYOK ? self::byok_reason() : null,
            'manageurl' => (new \moodle_url('/local/aiconfig/byok.php', ['plugin' => self::COMPONENT]))->out(false),
            'websiteurl' => 'https://lms-labs.com',
        ];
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
        return self::byok_route() !== null;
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
        if (self::provider() === self::PROVIDER_LMSLABS) {
            return lmslabs_client::configured() ? null : get_string('lmslabs_notconfigured', 'mod_coursekit');
        }
        return self::byok_reason();
    }

    /**
     * Can the current user draft with AI in this context?
     *
     * @param \context $context
     * @return bool
     */
    public static function available(\context $context): bool {
        return self::enabled() && has_capability('mod/coursekit:useai', $context);
    }

    /**
     * Does the AI usage policy come from Moodle core (only when calling Moodle AI directly)?
     *
     * @return bool
     */
    protected static function core_policy(): bool {
        return self::provider() === self::PROVIDER_BYOK && self::byok_route() === 'core';
    }

    /** @var string[] User preferences that record AI policy acceptance: LMS Labs credits, Bring your own AI. */
    public const POLICY_PREFERENCES = ['mod_coursekit_aipolicy', 'mod_coursekit_aipolicy_byok'];

    /**
     * The user preference for the current provider's AI policy, so changing provider asks again.
     *
     * @return string
     */
    public static function policy_preference(): string {
        return self::provider() === self::PROVIDER_BYOK ? self::POLICY_PREFERENCES[1] : self::POLICY_PREFERENCES[0];
    }

    /**
     * Has the user accepted the AI usage policy?
     *
     * @param int $userid
     * @return bool
     */
    public static function policy_accepted(int $userid): bool {
        if (!self::core_policy()) {
            return (bool) get_user_preferences(self::policy_preference(), 0, $userid);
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
        if (!self::core_policy()) {
            set_user_preference(self::policy_preference(), time(), $userid);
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
        if (self::core_policy()) {
            return get_string('userpolicy', 'core_ai');
        }
        if (self::provider() === self::PROVIDER_BYOK) {
            return get_string('ai_policy_byok', 'mod_coursekit');
        }
        return get_string('ai_policy_lmslabs', 'mod_coursekit');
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
            'provider' => self::log_provider(),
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
            if (self::provider() === self::PROVIDER_BYOK) {
                throw new \moodle_exception('ai_error', 'mod_coursekit', '', shorten_text(s($e->getMessage()), 200));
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
     * The provider recorded in the AI log: lmslabs, byok, or core during the transition period.
     *
     * @return string
     */
    public static function log_provider(): string {
        if (self::provider() === self::PROVIDER_LMSLABS) {
            return self::PROVIDER_LMSLABS;
        }
        return self::byok_route() === 'core' ? self::PROVIDER_CORE : self::PROVIDER_BYOK;
    }

    /**
     * Split a prompt from build_prompt() into system instructions and the request, for providers that take
     * a system prompt. Joining the two with a blank line gives back the exact prompt LMS Labs credits use.
     *
     * @param string $prompt
     * @return string[] [system, user]
     */
    public static function split_prompt(string $prompt): array {
        $parts = explode("\n\n", $prompt, 2);
        return count($parts) === 2 ? [$parts[0], $parts[1]] : ['', $prompt];
    }

    /**
     * Send the prompt to the chosen provider.
     *
     * The same prompt text goes to every provider, so LMS Labs credits and Bring your own AI drafts follow the
     * same instructions; the design system check then runs on every draft whichever provider wrote it.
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
        $route = self::byok_route();
        if ($route === 'engine') {
            [$system, $user] = self::split_prompt($prompt);
            $text = \local_aiconfig\byok\ai::text(self::COMPONENT, $system, $user, ['maxtokens' => 8000]);
            return [$text, 0, self::engine_model()];
        }
        if ($route !== 'core') {
            throw new \moodle_exception('ai_error', 'mod_coursekit', '', (string) self::byok_reason());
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
     * A short description of where a Bring your own AI text call went, for the AI log (never a key).
     *
     * @return string e.g. "anthropic: claude-sonnet-5-5" or "Moodle AI".
     */
    public static function engine_model(): string {
        if (!self::engine_installed()) {
            return '';
        }
        $router = \local_aiconfig\byok\router::class;
        $source = $router::source(self::COMPONENT, $router::TEXT);
        if ($source === $router::MOODLE) {
            return 'Moodle AI';
        }
        $vendor = $router::vendor($router::TEXT);
        return $vendor ? $vendor . ': ' . \local_aiconfig\byok\ai::model($vendor, 'text') : '';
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
