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
 * Client for the LMS Labs AI credits service.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

/**
 * Talks to the LMS Labs AI service, which generates content and charges LMS Labs credits.
 *
 * The endpoint paths and payloads are set in one place here so they can be matched to the live API.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lmslabs_client {
    /** @var string Path of the generate endpoint. */
    public const PATH_GENERATE = '/v1/coursekit/generate';
    /** @var string Path of the credit balance endpoint. */
    public const PATH_CREDITS = '/v1/credits';

    /**
     * Is the service configured?
     *
     * @return bool
     */
    public static function configured(): bool {
        return self::valid_url(self::base_url()) && (string) get_config('mod_coursekit', 'lmslabsapikey') !== '';
    }

    /**
     * Only secure https URLs are used, so the API key is never sent in clear text.
     *
     * @param string $url
     * @return bool
     */
    public static function valid_url(string $url): bool {
        return (bool) preg_match('~^https://[^\s/?#]+~i', $url) && clean_param($url, PARAM_URL) === $url;
    }

    /**
     * API base URL without trailing slash.
     *
     * @return string
     */
    protected static function base_url(): string {
        return rtrim(trim((string) get_config('mod_coursekit', 'lmslabsapiurl')), '/');
    }

    /**
     * An anonymous identifier for this Moodle site, used for billing.
     *
     * @return string
     */
    public static function site_id(): string {
        global $CFG;
        return sha1($CFG->wwwroot . get_site_identifier());
    }

    /**
     * Send a request.
     *
     * @param string $method GET or POST.
     * @param string $path
     * @param array $payload
     * @param int $timeout Seconds to wait for the whole request.
     * @return array Decoded JSON.
     * @throws \moodle_exception
     */
    protected static function request(string $method, string $path, array $payload = [], int $timeout = 120): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . get_config('mod_coursekit', 'lmslabsapikey'),
            'Content-Type: application/json',
            'Accept: application/json',
            'X-LMSLabs-Site: ' . self::site_id(),
        ]);
        if (!self::configured()) {
            throw new \moodle_exception('lmslabs_notconfigured', 'mod_coursekit');
        }
        $options = ['CURLOPT_TIMEOUT' => $timeout, 'CURLOPT_CONNECTTIMEOUT' => min(10, $timeout)];
        $url = self::base_url() . $path;
        // Check Moodle's blocked hosts list first, so a blocked URL gives a clear message instead of a cURL error.
        if ((new \core\files\curl_security_helper())->url_is_blocked($url)) {
            throw new \moodle_exception('lmslabs_blocked', 'mod_coursekit');
        }
        $body = $method === 'POST' ? $curl->post($url, json_encode($payload), $options) : $curl->get($url, [], $options);
        $info = $curl->get_info();
        $code = (int) ($info['http_code'] ?? 0);
        if ($code === 402) {
            throw new \moodle_exception('lmslabs_nocredits', 'mod_coursekit');
        }
        $data = json_decode((string) $body, true);
        if ($curl->get_errno() || !is_array($data)) {
            throw new \moodle_exception('lmslabs_unreachable', 'mod_coursekit');
        }
        if ($code >= 400 || empty($data['success'])) {
            $error = is_string($data['error'] ?? null) ? $data['error'] : 'HTTP ' . $code;
            throw new \moodle_exception('ai_error', 'mod_coursekit', '', shorten_text(strip_tags($error), 200));
        }
        return $data;
    }

    /**
     * Generate content.
     *
     * @param string $prompt
     * @return array content (string), credits (int charged), balance (int|null).
     */
    public static function generate(string $prompt): array {
        $data = self::request('POST', self::PATH_GENERATE, [
            'prompt' => $prompt,
            'format' => 'html',
            'plugin' => 'mod_coursekit',
            'pluginversion' => get_config('mod_coursekit', 'version'),
        ]);
        $balance = isset($data['credits_remaining']) ? (int) $data['credits_remaining'] : null;
        if ($balance !== null) {
            \cache::make('mod_coursekit', 'credits')->set('balance', $balance);
        }
        return [
            'content' => (string) ($data['content'] ?? ''),
            'credits' => (int) ($data['credits_used'] ?? 0),
            'balance' => $balance,
            'model' => (string) ($data['model'] ?? $data['request_id'] ?? ''),
        ];
    }

    /**
     * Current credit balance, or null when it cannot be read. Cached for five minutes and read with a short
     * timeout, so a slow service never holds up the admin centre.
     *
     * @return int|null
     */
    public static function balance(): ?int {
        if (!self::configured()) {
            return null;
        }
        $cache = \cache::make('mod_coursekit', 'credits');
        $cached = $cache->get('balance');
        if ($cached !== false) {
            return $cached === -1 ? null : (int) $cached;
        }
        try {
            $data = self::request('GET', self::PATH_CREDITS, [], 5);
            $balance = isset($data['credits_remaining']) ? (int) $data['credits_remaining'] : null;
        } catch (\moodle_exception $e) {
            $balance = null;
        }
        $cache->set('balance', $balance ?? -1);
        return $balance;
    }
}
