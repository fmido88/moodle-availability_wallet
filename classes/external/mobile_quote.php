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
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\utils\mobile as wallet_mobile;

/**
 * The price of an activity or a section for the current user, for the Moodle app.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_quote extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid'  => new external_value(PARAM_INT, 'The id of the course'),
            'cmid'      => new external_value(PARAM_INT, 'The id of the course module, 0 for a section'),
            'sectionid' => new external_value(PARAM_INT, 'The id of the section, 0 for an activity'),
            'cost'      => new external_value(PARAM_FLOAT, 'The cost before discount'),
            'coupon'    => new external_value(PARAM_RAW, 'The code of a discount coupon', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Get the price. Nothing is charged and the coupon is not used.
     *
     * @param  int    $courseid
     * @param  int    $cmid
     * @param  int    $sectionid
     * @param  float  $cost
     * @param  string $coupon
     * @return array
     */
    public static function execute(int $courseid, int $cmid, int $sectionid, float $cost, string $coupon = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'  => $courseid,
            'cmid'      => $cmid,
            'sectionid' => $sectionid,
            'cost'      => $cost,
            'coupon'    => $coupon,
        ]);
        $item = mobile::get_item($params['courseid'], $params['cmid'], $params['sectionid'], $params['cost']);

        try {
            $quote = mobile::get_quote($item, $params['cost'], trim($params['coupon']));
        } finally {
            coupons::unset_session_coupon();
        }

        return wallet_mobile::export_quote($item->get_name(), $quote);
    }

    /**
     * Return values.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return wallet_mobile::get_quote_structure();
    }
}
