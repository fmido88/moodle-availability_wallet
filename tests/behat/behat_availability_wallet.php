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
 * Behat steps of availability_wallet.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

/**
 * Behat steps of availability_wallet.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_availability_wallet extends behat_base {
    /**
     * Restrict a section by a wallet cost. The core generators cannot set the availability of a section.
     *
     * @Given the section :section of course :shortname is restricted by a wallet cost of :cost
     * @param int    $section   the number of the section
     * @param string $shortname the short name of the course
     * @param string $cost      the cost of the access
     * @return void
     */
    public function the_section_is_restricted_by_a_wallet_cost(int $section, string $shortname, string $cost): void {
        global $DB;

        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $params = ['course' => $courseid, 'section' => $section];
        $sectionid = $DB->get_field('course_sections', 'id', $params, MUST_EXIST);

        $tree = ['op' => '&', 'c' => [['type' => 'wallet', 'cost' => (float)$cost]], 'showc' => [true]];
        $DB->set_field('course_sections', 'availability', json_encode($tree), ['id' => $sectionid]);
        rebuild_course_cache($courseid, true);
    }
}
