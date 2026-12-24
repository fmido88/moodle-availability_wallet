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

namespace availability_wallet;

use core\context\course as context_course;
use core\plugininfo\availability;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\utils\mobile as wallet_mobile;
use enrol_wallet\local\wallet\balance;
use moodle_exception;

/**
 * Pay for an activity or a section from the Moodle app.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Does the app have the page of what can be paid for in a course? It depends on the settings of enrol_wallet.
     *
     * @return bool
     */
    public static function has_page(): bool {
        return wallet_mobile::get_enrolment_action() !== null
            && \array_key_exists('wallet', availability::get_enabled_plugins() ?? []);
    }

    /**
     * Get what the user wants to pay for, after checking that the user can access its course.
     *
     * @param  int       $courseid
     * @param  int       $cmid      0 for a section.
     * @param  int       $sectionid used if there is no activity.
     * @param  float     $cost      the cost before the discount.
     * @return paid_item
     */
    public static function get_item(int $courseid, int $cmid, int $sectionid, float $cost): paid_item {
        // The context of a closed activity cannot be validated: the user cannot open it before paying.
        \core_external\external_api::validate_context(context_course::instance($courseid));

        if (isguestuser()) {
            throw new moodle_exception('noguest');
        }

        if (!wallet_mobile::can_spend()) {
            throw new moodle_exception('mobile_spenddisabled', 'enrol_wallet');
        }

        $item = paid_item::get(get_course($courseid), $cmid, $sectionid);

        if (!$item->has_cost($cost)) {
            throw new moodle_exception('mobile_notoffered', 'availability_wallet');
        }

        return $item;
    }

    /**
     * The price for the current user. A coupon is used for this only, the caller must call
     * coupons::unset_session_coupon() at the end.
     *
     * @param  paid_item $item
     * @param  float     $cost   the cost before the discount.
     * @param  string    $coupon
     * @return array     cost, costafter, balance (floats), canpay, lowbalance (bool), message and couponerror
     */
    public static function get_quote(paid_item $item, float $cost, string $coupon): array {
        $entity = $item->get_entity();
        $couponerror = $coupon === ''
            ? null
            : wallet_mobile::use_discount_coupon($coupon, $item->get_id(), $entity::get_coupon_area());

        $costafter = round((float)$entity->get_cost_after_discount($cost), 2);
        $balance = (float)(new balance(0, $entity->get_category_id()))->get_valid_balance();
        $unpaid = \in_array($cost, $item->get_unpaid_costs(), false);
        $lowbalance = $unpaid && $costafter > $balance;

        $message = match (true) {
            !$unpaid    => get_string('mobile_notoffered', 'availability_wallet'),
            $lowbalance => get_string('mobile_missing', 'enrol_wallet', wallet_mobile::format_amount($costafter - $balance)),
            default     => '',
        };

        return [
            'cost'        => $cost,
            'costafter'   => $costafter,
            'balance'     => $balance,
            'canpay'      => $unpaid && !$lowbalance,
            'lowbalance'  => $lowbalance,
            'message'     => $message,
            'couponerror' => (string)$couponerror,
        ];
    }

    /**
     * Charge the wallet and open the access. Nothing is charged if the price is not the one that the user confirmed.
     *
     * @param  paid_item $item
     * @param  float     $cost         the cost before the discount.
     * @param  float     $expectedcost the price that the user confirmed.
     * @param  string    $coupon
     * @return string|null why it was not paid, or null if it is paid.
     */
    public static function pay(paid_item $item, float $cost, float $expectedcost, string $coupon): ?string {
        $payment = new payment($item->get_entity());

        // Phones repeat a request when the network is slow. The first one did it.
        if ($payment->get_paid() >= $cost) {
            return null;
        }

        try {
            $quote = self::get_quote($item, $cost, $coupon);

            if ($quote['couponerror'] !== '' || !$quote['canpay']) {
                return $quote['couponerror'] ?: $quote['message'];
            }

            if (abs($quote['costafter'] - $expectedcost) >= 0.005) {
                return get_string('mobile_pricechanged', 'enrol_wallet');
            }

            // False means that another request paid it in the meantime.
            (new payment($item->get_entity()))->pay($cost);
        } catch (moodle_exception $e) {
            // Everything was cancelled, for example because the coupon was used up by another user.
            return wallet_mobile::clean_text($e->getMessage());
        } finally {
            coupons::unset_session_coupon();
        }

        return null;
    }
}
