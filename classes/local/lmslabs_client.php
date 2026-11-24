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
        return self::base_url() !== '' && (string) get_config('mod_coursekit', 'lmslabsapikey') !== '';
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
     * @return array Decoded JSON.
     * @throws \moodle_exception
     */
    protected static function request(string $method, string $path, array $payload = []): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . get_config('mod_coursekit', 'lmslabsapikey'),
            'Content-Type: application/json',
            'Accept: application/json',
            'X-LMSLabs-Site: ' . self::site_id(),
        ]);
        $options = ['CURLOPT_TIMEOUT' => 120, 'CURLOPT_CONNECTTIMEOUT' => 10];
        $url = self::base_url() . $path;
        $body = $method === 'POST' ? $curl->post($url, json_encode($payload), $options) : $curl->get($url, [], $options);
        $info = $curl->get_info();
        $code = (int) ($info['http_code'] ?? 0);
        $data = json_decode((string) $body, true);
        if ($curl->get_errno() || !is_array($data)) {
            throw new \moodle_exception('lmslabs_unreachable', 'mod_coursekit');
        }
        if ($code === 402) {
            throw new \moodle_exception('lmslabs_nocredits', 'mod_coursekit');
        }
        if ($code >= 400 || empty($data['success'])) {
            throw new \moodle_exception('ai_error', 'mod_coursekit', '', s($data['error'] ?? ('HTTP ' . $code)));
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
        return [
            'content' => (string) ($data['content'] ?? ''),
            'credits' => (int) ($data['credits_used'] ?? 0),
            'balance' => isset($data['credits_remaining']) ? (int) $data['credits_remaining'] : null,
        ];
    }

    /**
     * Current credit balance, or null when it cannot be read.
     *
     * @return int|null
     */
    public static function balance(): ?int {
        if (!self::configured()) {
            return null;
        }
        try {
            $data = self::request('GET', self::PATH_CREDITS);
            return isset($data['credits_remaining']) ? (int) $data['credits_remaining'] : null;
        } catch (\moodle_exception $e) {
            return null;
        }
    }
}
