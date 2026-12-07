<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_bigbluebuttonbn\test;

use moodle_url;

/**
 * Location of the BigBlueButton mock server used by tests.
 *
 * @package   mod_bigbluebuttonbn
 * @copyright 2026 Simey Lameze <simey@moodle.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mock_server {
    /**
     * Base URL of the mock server for this site.
     *
     * The mock keeps its data per server ID, the last path segment of TEST_MOD_BIGBLUEBUTTONBN_MOCK_SERVER.
     * Parallel Behat runs share one config.php, so they get the same constant. Give each run its own
     * server ID, or one run's reset at the start of a scenario wipes the meetings and recordings
     * another run is still using.
     *
     * @return string
     */
    public static function get_base_url(): string {
        global $CFG;

        $url = rtrim(TEST_MOD_BIGBLUEBUTTONBN_MOCK_SERVER, '/');
        if (!empty($CFG->behatrunprocess)) {
            $path = parse_url($url, PHP_URL_PATH);
            $url .= empty($path) ? '/' : '-';
            $url .= BEHAT_PARALLEL_SITE_NAME . $CFG->behatrunprocess;
        }
        return $url;
    }

    /**
     * URL of a mock server endpoint.
     *
     * @param string $endpoint
     * @param array $params
     * @return moodle_url
     */
    public static function get_url(string $endpoint = '', array $params = []): moodle_url {
        return new moodle_url(self::get_base_url() . '/' . $endpoint, $params);
    }
}
