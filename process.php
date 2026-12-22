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
 * Process payment for availability wallet
 *
 * @package    availability_wallet
 * @copyright  2023 Mohammad Farouk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../../config.php');

use availability_wallet\payment;
use enrol_wallet\local\entities\cm;
use enrol_wallet\local\entities\section;

$cost      = required_param('cost', PARAM_FLOAT);
$courseid  = required_param('courseid', PARAM_INT);
$cmid      = optional_param('cmid', 0, PARAM_INT);
$sectionid = optional_param('sectionid', 0, PARAM_INT);

require_login($courseid, false);
require_sesskey();

$url = new moodle_url('/course/view.php', ['id' => $courseid]);

// The activity or the section must belong to the course that the user can access.
if (!empty($cmid) && $DB->record_exists('course_modules', ['id' => $cmid, 'course' => $courseid])) {
    $helper = new cm($cmid);
} else if (!empty($sectionid) && $DB->record_exists('course_sections', ['id' => $sectionid, 'course' => $courseid])) {
    $helper = new section($sectionid);
} else {
    redirect($url, get_string('noid', 'availability_wallet'), null, 'error');
}

try {
    $charged = (new payment($helper))->pay($cost);
} catch (moodle_exception $e) {
    redirect($url, $e->getMessage(), null, 'error');
}

$msg = $charged ? 'success' : 'alreadypaid';
redirect($url, get_string($msg, 'availability_wallet'));
