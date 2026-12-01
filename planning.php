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

/**
 * Planners set the planning period and the default daily limit here, without being administrators.
 *
 * @package    local_entities
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_entities\form\planning_form;
use local_entities\local\views\secondary;

require_once(dirname(__DIR__, 2) . '/config.php');

$context = context_system::instance();
$url = new moodle_url('/local/entities/planning.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
require_login(null, false);
require_capability('local/entities:manageplanning', $context);

$secondarynav = new secondary($PAGE);
$secondarynav->initialise();
$PAGE->set_secondarynav($secondarynav);
$PAGE->set_secondary_navigation(true);
$PAGE->set_title(get_string('planning', 'local_entities'));
$PAGE->set_heading(get_string('pluginname', 'local_entities'));

$form = new planning_form($url);
$form->set_data(planning_form::current());
if ($data = $form->get_data()) {
    planning_form::save($data);
    redirect($url, get_string('planning_saved', 'local_entities'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('planning', 'local_entities'));
$form->display();
echo $OUTPUT->footer();
