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

namespace mod_coursekit\admin;

/**
 * A text setting that only accepts an empty value or an https URL.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_httpsurl extends \admin_setting_configtext {
    /**
     * Constructor.
     *
     * @param string $name
     * @param string $visiblename
     * @param string $description
     */
    public function __construct($name, $visiblename, $description) {
        parent::__construct($name, $visiblename, $description, '', PARAM_URL);
    }

    /**
     * Check the value.
     *
     * @param string $data
     * @return bool|string True or an error message.
     */
    public function validate($data) {
        $data = trim((string) $data);
        if ($data === '' || \mod_coursekit\local\lmslabs_client::valid_url($data)) {
            return true;
        }
        return get_string('lmslabs_httpsonly', 'mod_coursekit');
    }
}
