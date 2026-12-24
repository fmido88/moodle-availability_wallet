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

namespace availability_wallet\external;

use availability_wallet\mobile;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Pay for an activity or a section from the wallet of the current user, for the Moodle app.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_pay extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid'     => new external_value(PARAM_INT, 'The id of the course'),
            'cmid'         => new external_value(PARAM_INT, 'The id of the course module, 0 for a section'),
            'sectionid'    => new external_value(PARAM_INT, 'The id of the section, 0 for an activity'),
            'cost'         => new external_value(PARAM_FLOAT, 'The cost before discount'),
            'expectedcost' => new external_value(PARAM_FLOAT, 'The price after discount that the user confirmed'),
            'coupon'       => new external_value(PARAM_RAW, 'The code of a discount coupon', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Charge the wallet and open the access.
     *
     * @param  int    $courseid
     * @param  int    $cmid
     * @param  int    $sectionid
     * @param  float  $cost
     * @param  float  $expectedcost
     * @param  string $coupon
     * @return array
     */
    public static function execute(
        int $courseid,
        int $cmid,
        int $sectionid,
        float $cost,
        float $expectedcost,
        string $coupon = ''
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'     => $courseid,
            'cmid'         => $cmid,
            'sectionid'    => $sectionid,
            'cost'         => $cost,
            'expectedcost' => $expectedcost,
            'coupon'       => $coupon,
        ]);
        $item = mobile::get_item($params['courseid'], $params['cmid'], $params['sectionid'], $params['cost']);
        $error = mobile::pay($item, $params['cost'], $params['expectedcost'], trim($params['coupon']));

        return ['status' => $error === null, 'message' => (string)$error];
    }

    /**
     * Return values. The message is plain and can have any character, the script of the app escapes it.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status'  => new external_value(PARAM_BOOL, 'If it is paid'),
            'message' => new external_value(PARAM_RAW, 'Why it was not paid, or empty'),
        ]);
    }
}
