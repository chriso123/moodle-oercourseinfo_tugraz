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
 * Open Educational Resources Plugin
 *
 * Test page for Behat. Loads the metadata with this plugin and shows it in the course metadata form of local_oer.
 *
 * The checks are the same as in the main page and the form of local_oer.
 *
 * @package    oercourseinfo_tugraz
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../../../config.php');

defined('BEHAT_SITE_RUNNING') || die();

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
require_capability('local/oer:edititems', context_course::instance($courseid));

$PAGE->set_url('/local/oer/metadata/tugraz/tests/behat/fixtures/coursemetadata.php', ['id' => $courseid]);
$PAGE->set_title('Course metadata');
$PAGE->set_heading($course->fullname);

// The metadata aggregator set in local_oer is used here.
(new \local_oer\metadata\courseinfo_sync())->sync_course($courseid);
$form = new \local_oer\forms\courseinfo_form(null, ['courseid' => $courseid]);

echo $OUTPUT->header();
$form->display();
echo $OUTPUT->footer();
