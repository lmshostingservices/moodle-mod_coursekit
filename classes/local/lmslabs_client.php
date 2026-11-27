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
 * It uses the same contract as every LMS Labs Moodle plugin: POST /api/moodle/<plugin>/generate and
 * GET /api/moodle/credits, with siteUrl and apiKey in the body or query string.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lmslabs_client {
    /** @var string Default API base URL: the live LMS Labs service. */
    public const DEFAULT_URL = 'https://lms-labs.com';
    /** @var string Path of the generate endpoint (LMS Labs Moodle plugin API). */
    public const PATH_GENERATE = '/api/moodle/coursekit/generate';
    /** @var string Path of the credit balance endpoint, shared by every LMS Labs Moodle plugin. */
    public const PATH_CREDITS = '/api/moodle/credits';
    /** @var int Balance value that means the site has unlimited credits. */
    public const UNLIMITED = -1;
    /** @var int Cache value for "balance could not be read". */
    protected const UNKNOWN = -2;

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
     * API base URL without trailing slash. Empty means the live LMS Labs service.
     *
     * @return string
     */
    protected static function base_url(): string {
        $url = rtrim(trim((string) get_config('mod_coursekit', 'lmslabsapiurl')), '/');
        return $url === '' ? self::DEFAULT_URL : $url;
    }

    /**
     * The site address LMS Labs knows this site by. The API checks it against the site the API key was issued to.
     *
     * @return string
     */
    public static function site_url(): string {
        global $CFG;
        return (string) $CFG->wwwroot;
    }

    /**
     * Send a request. Like every LMS Labs Moodle plugin, the site address and API key go in the JSON body
     * (or the query string for GET), over https only.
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
        if (!self::configured()) {
            throw new \moodle_exception('lmslabs_notconfigured', 'mod_coursekit');
        }
        $auth = ['siteUrl' => self::site_url(), 'apiKey' => (string) get_config('mod_coursekit', 'lmslabsapikey')];
        $curl = new \curl();
        $curl->setHeader(['Content-Type: application/json', 'Accept: application/json']);
        $options = ['CURLOPT_TIMEOUT' => $timeout, 'CURLOPT_CONNECTTIMEOUT' => min(10, $timeout)];
        $url = self::base_url() . $path;
        // Check Moodle's blocked hosts list first, so a blocked URL gives a clear message instead of a cURL error.
        if ((new \core\files\curl_security_helper())->url_is_blocked($url)) {
            throw new \moodle_exception('lmslabs_blocked', 'mod_coursekit');
        }
        if ($method === 'POST') {
            $body = $curl->post($url, json_encode($auth + $payload), $options);
        } else {
            $body = $curl->get($url, $auth + $payload, $options);
        }
        $info = $curl->get_info();
        $code = (int) ($info['http_code'] ?? 0);
        $data = json_decode((string) $body, true);
        if ($code === 402 || (is_array($data) && ($data['error'] ?? '') === 'INSUFFICIENT_CREDITS')) {
            throw new \moodle_exception('lmslabs_nocredits', 'mod_coursekit');
        }
        if ($curl->get_errno() || !is_array($data)) {
            throw new \moodle_exception('lmslabs_unreachable', 'mod_coursekit');
        }
        if ($code === 401) {
            throw new \moodle_exception('lmslabs_badkey', 'mod_coursekit');
        }
        if ($code >= 400 || empty($data['success'])) {
            $error = is_string($data['error'] ?? null) ? $data['error'] : 'HTTP ' . $code;
            throw new \moodle_exception('ai_error', 'mod_coursekit', '', shorten_text(strip_tags($error), 200));
        }
        return $data;
    }

    /**
     * Read the remaining balance from an answer: -1 (UNLIMITED) when the site has unlimited credits.
     *
     * @param array $data
     * @param string[] $fields Balance fields to look for, first match wins.
     * @return int|null
     */
    protected static function balance_from(array $data, array $fields): ?int {
        if (!empty($data['isUnlimited'])) {
            return self::UNLIMITED;
        }
        foreach ($fields as $field) {
            if (isset($data[$field]) && is_numeric($data[$field])) {
                $value = (int) $data[$field];
                return $value < 0 ? self::UNLIMITED : $value;
            }
        }
        return null;
    }

    /**
     * Generate content.
     *
     * @param string $prompt
     * @return array content (string), credits (int charged), balance (int|null, -1 unlimited), model (string).
     */
    public static function generate(string $prompt): array {
        global $CFG;
        $data = self::request('POST', self::PATH_GENERATE, [
            'prompt' => $prompt,
            'format' => 'html',
            'pluginComponent' => 'mod_coursekit',
            'pluginVersion' => (string) get_config('mod_coursekit', 'version'),
            'moodleVersion' => (string) ($CFG->release ?? ''),
        ]);
        $balance = self::balance_from($data, ['creditsRemaining', 'credits_remaining', 'credits']);
        if ($balance !== null) {
            \cache::make('mod_coursekit', 'credits')->set('balance', $balance);
        }
        $content = $data['content'] ?? '';
        return [
            'content' => is_string($content) ? $content : '',
            'credits' => (int) ($data['creditsUsed'] ?? $data['credits_used'] ?? 0),
            'balance' => $balance,
            'model' => (string) ($data['model'] ?? $data['requestId'] ?? $data['request_id'] ?? ''),
        ];
    }

    /**
     * Current credit balance: -1 (UNLIMITED) for unlimited credits, or null when it cannot be read. Cached for five
     * minutes and read with a short timeout, so a slow service never holds up the admin centre.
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
            return (int) $cached === self::UNKNOWN ? null : (int) $cached;
        }
        try {
            $data = self::request('GET', self::PATH_CREDITS, [], 5);
            $balance = self::balance_from($data, ['credits']);
        } catch (\moodle_exception $e) {
            $balance = null;
        }
        $cache->set('balance', $balance ?? self::UNKNOWN);
        return $balance;
    }
}
