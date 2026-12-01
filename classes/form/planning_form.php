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

namespace local_entities\form;

use local_entities\daily_limit;
use local_entities\planning_period;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * The planning period and the default daily limit, set by planners on the page Planning.
 *
 * The values are stored in the same settings as before, so everything that reads them stays as it is. The days are
 * days of the server time zone, like the planning period reads them.
 *
 * @package    local_entities
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class planning_form extends \moodleform {
    /**
     * The fields.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $timezone = \core_date::get_server_timezone();

        $mform->addElement('header', 'periodheader', get_string('planningperiod_heading', 'local_entities'));
        $mform->addElement('static', 'perioddesc', '', get_string('planningperiod_heading_desc', 'local_entities'));
        foreach (['start', 'end'] as $end) {
            $mform->addElement(
                'date_selector',
                'planningperiod_' . $end,
                get_string('planningperiod_' . $end, 'local_entities'),
                ['optional' => true, 'timezone' => $timezone]
            );
        }

        $mform->addElement('header', 'limitheader', get_string('dailylimit_default', 'local_entities'));
        $mform->addElement('static', 'limitdesc', '', get_string('dailylimit_default_desc', 'local_entities'));
        $mform->addElement('text', daily_limit::CONFIG_DEFAULT, get_string('dailylimit_default', 'local_entities'), ['size' => 4]);
        $mform->setType(daily_limit::CONFIG_DEFAULT, PARAM_INT);

        $this->add_action_buttons(false);
    }

    /**
     * Both days or none, the end not before the start, the limit in range.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $start = (int)($data['planningperiod_start'] ?? 0);
        $end = (int)($data['planningperiod_end'] ?? 0);
        if (($start > 0) !== ($end > 0)) {
            $errors['planningperiod_end'] = get_string('planningperiod_both', 'local_entities');
        } else if ($start > 0 && $end < $start) {
            $errors['planningperiod_end'] = get_string('planningperiod_order', 'local_entities');
        }
        $limit = (int)($data[daily_limit::CONFIG_DEFAULT] ?? 0);
        if ($limit < 0 || $limit > daily_limit::MAX) {
            $errors[daily_limit::CONFIG_DEFAULT] = get_string('dailylimit_invalid', 'local_entities', daily_limit::MAX);
        }
        return $errors;
    }

    /**
     * The stored values, for the form.
     *
     * @return array
     */
    public static function current(): array {
        $data = [daily_limit::CONFIG_DEFAULT => (int)get_config('local_entities', daily_limit::CONFIG_DEFAULT)];
        foreach (['start' => planning_period::CONFIG_START, 'end' => planning_period::CONFIG_END] as $end => $setting) {
            $day = planning_period::parse_day((string)get_config('local_entities', $setting));
            $data['planningperiod_' . $end] = $day ? $day->getTimestamp() : 0;
        }
        return $data;
    }

    /**
     * Stores the values of the form.
     *
     * @param \stdClass $data
     * @return void
     */
    public static function save(\stdClass $data): void {
        $timezone = \core_date::get_server_timezone_object();
        foreach (['start' => planning_period::CONFIG_START, 'end' => planning_period::CONFIG_END] as $end => $setting) {
            $time = (int)($data->{'planningperiod_' . $end} ?? 0);
            $day = $time > 0 ? (new \DateTimeImmutable('@' . $time))->setTimezone($timezone)->format('Y-m-d') : '';
            set_config($setting, $day, 'local_entities');
        }
        set_config(daily_limit::CONFIG_DEFAULT, (int)($data->{daily_limit::CONFIG_DEFAULT} ?? 0), 'local_entities');
    }
}
