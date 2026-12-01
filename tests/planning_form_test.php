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

namespace local_entities;

use local_entities\form\planning_form;

/**
 * Tests the page Planning: who may use it, and that the form stores the same settings the planning period reads.
 *
 * @package    local_entities
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_entities\form\planning_form
 */
final class planning_form_test extends \advanced_testcase {
    /**
     * A manager may set the planning period without being an administrator; a teacher may not.
     *
     * @return void
     */
    public function test_manager_may_plan(): void {
        global $DB;
        $this->resetAfterTest();
        $system = \context_system::instance();
        $manager = self::getDataGenerator()->create_user();
        role_assign((int)$DB->get_field('role', 'id', ['shortname' => 'manager']), $manager->id, $system);
        $teacher = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($teacher->id, self::getDataGenerator()->create_course()->id, 'editingteacher');

        $this->assertFalse(has_capability('moodle/site:config', $system, $manager));
        $this->assertTrue(has_capability('local/entities:manageplanning', $system, $manager));
        $this->assertFalse(has_capability('local/entities:manageplanning', $system, $teacher));
    }

    /**
     * Saving stores the days of the server time zone, and the planning period reads them; the form shows them again.
     *
     * @return void
     */
    public function test_save_and_read_back(): void {
        $this->resetAfterTest();
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $first = planning_period::parse_day('2026-12-01');
        $last = planning_period::parse_day('2026-12-18');

        planning_form::save((object)[
            'planningperiod_start' => $first->getTimestamp(),
            'planningperiod_end' => $last->getTimestamp(),
            daily_limit::CONFIG_DEFAULT => 3,
        ]);

        $this->assertSame('2026-12-01', get_config('local_entities', planning_period::CONFIG_START));
        $this->assertSame('2026-12-18', get_config('local_entities', planning_period::CONFIG_END));
        $this->assertSame(3, daily_limit::get_default());
        $period = planning_period::get();
        $this->assertSame($first->getTimestamp(), $period->starttime);
        $this->assertSame($last->modify('+1 day')->getTimestamp(), $period->endtime);

        $current = planning_form::current();
        $this->assertSame($first->getTimestamp(), $current['planningperiod_start']);
        $this->assertSame($last->getTimestamp(), $current['planningperiod_end']);
        $this->assertSame(3, $current[daily_limit::CONFIG_DEFAULT]);
    }

    /**
     * Without days there is no planning period.
     *
     * @return void
     */
    public function test_no_days_no_period(): void {
        $this->resetAfterTest();
        planning_form::save((object)['planningperiod_start' => 0, 'planningperiod_end' => 0, daily_limit::CONFIG_DEFAULT => 0]);

        $this->assertNull(planning_period::get());
        $this->assertNull(daily_limit::get_default());
    }

    /**
     * Only one day, the end before the start or a limit out of range are refused.
     *
     * @return void
     */
    public function test_validation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $form = new planning_form(new \moodle_url('/local/entities/planning.php'));
        $day = planning_period::parse_day('2026-12-10')->getTimestamp();

        $errors = $form->validation(['planningperiod_start' => $day, 'planningperiod_end' => 0], []);
        $this->assertArrayHasKey('planningperiod_end', $errors);
        $errors = $form->validation(['planningperiod_start' => $day, 'planningperiod_end' => $day - DAYSECS], []);
        $this->assertArrayHasKey('planningperiod_end', $errors);
        $errors = $form->validation([daily_limit::CONFIG_DEFAULT => daily_limit::MAX + 1], []);
        $this->assertArrayHasKey(daily_limit::CONFIG_DEFAULT, $errors);
        $errors = $form->validation([
            'planningperiod_start' => $day,
            'planningperiod_end' => $day,
            daily_limit::CONFIG_DEFAULT => 2,
        ], []);
        $this->assertSame([], $errors);
    }
}
