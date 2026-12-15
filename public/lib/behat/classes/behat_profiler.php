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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

/**
 * Records where time goes during a Behat run.
 *
 * Disabled unless $CFG->behat_profile_dir is set, in config.php or, on CI, through the
 * MOODLE_CONFIG job parameter. When enabled, one JSON line is appended per scenario to
 * <behat_profile_dir>/profile-run<N>-<pid>.jsonl, holding:
 *
 *  - the time spent in each per-scenario setup and teardown phase (browser stop and start,
 *    data reset, window resize, first page load);
 *  - for each step, the step definition, the time spent running it, and the time spent waiting
 *    for pending JavaScript before and after it.
 *
 * Every method is a no-op when profiling is disabled.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Moodle Pty Ltd
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_profiler {
    /** @var array|null The scenario being recorded, or null when none is. */
    protected static ?array $scenario = null;

    /** @var array|null The step being recorded, or null when none is. */
    protected static ?array $step = null;

    /** @var array<string, float> Start times of the phases that are running, by name. */
    protected static array $running = [];

    /** @var string|null The file to append to, worked out on first use. */
    protected static ?string $file = null;

    /**
     * Whether profiling is enabled.
     *
     * @return bool
     */
    public static function enabled(): bool {
        global $CFG;
        return !empty($CFG->behat_profile_dir);
    }

    /**
     * Start recording a scenario. Call from the first BeforeScenario hook.
     *
     * @param string $featurefile Absolute path of the feature file
     * @param int $line Line of the scenario in the feature file
     * @param string $title Scenario title
     * @param bool $javascript Whether the scenario runs in a real browser
     */
    public static function scenario_start(string $featurefile, int $line, string $title, bool $javascript): void {
        if (!self::enabled()) {
            return;
        }
        $realroot = realpath(__DIR__ . '/../../../') . '/';
        self::$scenario = [
            'feature' => str_replace($realroot, '', $featurefile),
            'line' => $line,
            'title' => $title,
            'js' => $javascript,
            'start' => microtime(true),
            'phases' => [],
            'steps' => [],
        ];
        self::$step = null;
        self::$running = [];
    }

    /**
     * Start timing a named phase of the current scenario or step.
     *
     * @param string $name
     */
    public static function start(string $name): void {
        if (!self::enabled() || self::$scenario === null) {
            return;
        }
        self::$running[$name] = microtime(true);
    }

    /**
     * Stop timing a named phase and add its duration to the current step, or to the scenario
     * when no step is running.
     *
     * @param string $name
     */
    public static function stop(string $name): void {
        if (!self::enabled() || self::$scenario === null || !isset(self::$running[$name])) {
            return;
        }
        $duration = microtime(true) - self::$running[$name];
        unset(self::$running[$name]);
        if (self::$step !== null) {
            self::$step[$name] = (self::$step[$name] ?? 0) + $duration;
        } else {
            self::$scenario['phases'][$name] = (self::$scenario['phases'][$name] ?? 0) + $duration;
        }
    }

    /**
     * Start recording a step. Call from the first BeforeStep hook.
     *
     * @param string $text Step text, without its keyword
     * @param int $line Line of the step in the feature file
     */
    public static function step_start(string $text, int $line): void {
        if (!self::enabled() || self::$scenario === null) {
            return;
        }
        self::$step = [
            'text' => mb_substr($text, 0, 200),
            'line' => $line,
            'start' => microtime(true),
        ];
    }

    /**
     * Mark the end of the BeforeStep hooks, so the step definition is about to run.
     * Call from the last BeforeStep hook.
     */
    public static function step_body_start(): void {
        if (self::$step === null) {
            return;
        }
        self::$step['bodystart'] = microtime(true);
    }

    /**
     * Mark the end of the step definition. Call from the first AfterStep hook.
     *
     * @param string|null $definition The step definition that ran, as Class::method(), if known
     * @param int $result The Behat result code
     */
    public static function step_body_stop(?string $definition, int $result): void {
        if (self::$step === null) {
            return;
        }
        if (isset(self::$step['bodystart'])) {
            self::$step['body'] = microtime(true) - self::$step['bodystart'];
        }
        self::$step['def'] = $definition;
        self::$step['result'] = $result;
    }

    /**
     * Attach a note to the current step, such as something a step definition noticed.
     *
     * @param string $type What kind of note it is
     * @param array $data Details
     */
    public static function note(string $type, array $data): void {
        if (self::$step === null) {
            return;
        }
        self::$step['notes'][] = ['type' => $type] + $data;
    }

    /**
     * Finish recording a step. Call from the last AfterStep hook.
     */
    public static function step_stop(): void {
        if (self::$scenario === null || self::$step === null) {
            return;
        }
        $step = self::$step;
        $step['total'] = microtime(true) - $step['start'];
        unset($step['start'], $step['bodystart']);
        self::$scenario['steps'][] = self::round($step);
        self::$step = null;
    }

    /**
     * Finish recording the scenario and append it to the profile file. Call from the last
     * AfterScenario hook.
     *
     * @param int $result The Behat result code
     */
    public static function scenario_stop(int $result): void {
        if (self::$scenario === null) {
            return;
        }
        // A step that threw before its AfterStep hooks ran is still worth keeping.
        if (self::$step !== null) {
            self::step_stop();
        }
        $scenario = self::$scenario;
        $scenario['total'] = microtime(true) - $scenario['start'];
        $scenario['result'] = $result;
        $scenario['run'] = defined('BEHAT_CURRENT_RUN') ? (int) BEHAT_CURRENT_RUN : 0;
        unset($scenario['start']);
        $scenario['phases'] = self::round($scenario['phases']);
        $scenario = self::round($scenario);
        self::$scenario = null;

        @file_put_contents(self::file(), json_encode($scenario, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * The file this process appends to.
     *
     * @return string
     */
    protected static function file(): string {
        global $CFG;
        if (self::$file === null) {
            $dir = rtrim($CFG->behat_profile_dir, '/');
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            $run = defined('BEHAT_CURRENT_RUN') ? (int) BEHAT_CURRENT_RUN : 0;
            self::$file = $dir . '/profile-run' . $run . '-' . getmypid() . '.jsonl';
        }
        return self::$file;
    }

    /**
     * Round the float values of an array to milliseconds, to keep the file small.
     *
     * @param array $values
     * @return array
     */
    protected static function round(array $values): array {
        foreach ($values as $key => $value) {
            if (is_float($value)) {
                $values[$key] = round($value, 3);
            }
        }
        return $values;
    }
}
