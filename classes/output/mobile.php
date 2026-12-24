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

namespace availability_wallet\output;

use availability_wallet\mobile as helper;
use availability_wallet\paid_item;
use core\context\course as context_course;
use enrol_wallet\local\utils\mobile as wallet_mobile;
use enrol_wallet\local\wallet\balance;
use moodle_exception;
use moodle_url;

/**
 * The page of the Moodle app with what can be paid for in a course.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Init of the page: only in the courses that have a wallet restriction.
     *
     * @param  array $args arguments from the app
     * @return array
     */
    public static function mobile_init_course(array $args = []): array {
        if (!isloggedin() || isguestuser()) {
            return ['disabled' => true];
        }

        return ['restrict' => ['courses' => paid_item::filter_courses(array_keys(enrol_get_my_courses('id')))]];
    }

    /**
     * What the user can pay for in a course.
     *
     * @param  array $args arguments from the app: courseid
     * @return array
     */
    public static function mobile_course(array $args = []): array {
        global $OUTPUT;

        $courseid = (int)($args['courseid'] ?? 0);
        \core_external\external_api::validate_context(context_course::instance($courseid));

        if (!helper::has_page() || isguestuser()) {
            throw new moodle_exception('mobile_spenddisabled', 'enrol_wallet');
        }

        $course = get_course($courseid);
        $items = [];

        foreach (paid_item::get_payable($course) as $item) {
            foreach ($item->get_unpaid_costs() as $cost) {
                $costafter = (float)$item->get_entity()->get_cost_after_discount($cost);
                $items[] = [
                    'cmid'        => $item->is_section() ? 0 : $item->get_id(),
                    'sectionid'   => $item->is_section() ? $item->get_id() : 0,
                    'name'        => wallet_mobile::clean_text($item->get_name()),
                    'cost'        => json_encode($cost),
                    'costtext'    => wallet_mobile::format_amount($cost),
                    'price'       => wallet_mobile::format_amount($costafter),
                    'hasdiscount' => $costafter < $cost,
                    'others'      => $item->has_other_restrictions(),
                ];
            }
        }

        $canpay = wallet_mobile::can_spend();
        $data = [
            'balance'   => wallet_mobile::format_amount((float)(new balance(0, (int)$course->category))->get_valid_balance()),
            'hasitems'  => !empty($items),
            'items'     => $items,
            'canpay'    => $canpay,
            'courseurl' => $canpay ? '' : (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
        ];
        $script = '';

        if ($canpay && $items) {
            $strings = ['couponapply', 'couponplaceholder', 'price', 'topupsite', 'yourbalance'];
            $script = wallet_mobile::get_script(['/availability/condition/wallet/mobile/course.js'], $strings, [
                'courseid' => (string)$courseid,
                'title'    => get_string('title', 'availability_wallet'),
                'pay'      => get_string('mobile_payfor', 'availability_wallet', '%a%'),
                'payfree'  => get_string('mobile_payfree', 'availability_wallet'),
                'error'    => get_string('paymentfailed', 'availability_wallet'),
                'done'     => get_string('success', 'availability_wallet'),
            ]);
        }

        return wallet_mobile::page($OUTPUT->render_from_template('availability_wallet/mobile_course', $data), $script);
    }
}
