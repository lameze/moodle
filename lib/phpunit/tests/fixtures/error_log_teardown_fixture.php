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

namespace core_phpunit;

/**
 * Test case fixture whose tearDown() throws after the test has called expectErrorLog().
 *
 * It is run from basic_test to check that the error_log setting is still restored.
 *
 * @package    core
 * @copyright  2026 Simey Lameze <simey@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class error_log_teardown_fixture extends \base_testcase {
    /** @var string|null The error_log setting seen by tearDown(). */
    public static ?string $teardownerrorlog = null;

    /**
     * Expect an error log entry and write one.
     */
    public function test_teardown_throws(): void {
        $this->expectErrorLog();
        error_log('Expected error log message'); // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
        $this->assertTrue(true);
    }

    /**
     * Record the error_log setting, then throw, which stops PHPUnit from running the remaining after-test hooks.
     */
    protected function tearDown(): void {
        self::$teardownerrorlog = (string) ini_get('error_log');
        parent::tearDown();
        throw new \RuntimeException('Exception thrown from tearDown()');
    }
}
