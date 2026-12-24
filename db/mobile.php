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
 * Moodle app support.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [];

// The page is not in the app if the settings of enrol_wallet allow neither the payment in the app nor a link to the site.
if (\availability_wallet\mobile::has_page()) {
    $addons['availability_wallet'] = [
        'handlers' => [
            'course' => [
                'delegate'                  => 'CoreCourseOptionsDelegate',
                'method'                    => 'mobile_course',
                'init'                      => 'mobile_init_course',
                'displaydata'               => [
                    'title' => 'mobile_tab',
                    'class' => '',
                ],
                'restricttoenrolledcourses' => true,
                'priority'                  => 50,
            ],
        ],
        'lang'     => [
            ['mobile_tab', 'availability_wallet'],
        ],
    ];
}
