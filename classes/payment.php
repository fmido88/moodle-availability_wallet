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
 * Payment for the access of an activity or a section.
 *
 * @package   availability_wallet
 * @copyright 2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace availability_wallet;

use enrol_wallet\local\entities\cm;
use enrol_wallet\local\entities\section;
use enrol_wallet\local\wallet\balance_op;
use moodle_exception;

/**
 * Pay the cost of a wallet condition from the balance of a user.
 *
 * @package   availability_wallet
 * @copyright 2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payment {
    /** @var int decimals saved in the database, the amounts are compared with the same precision. */
    public const DECIMALS = 5;

    /**
     * Constructor.
     *
     * @param cm|section $helper the activity or the section to pay for, created for the user who pays.
     */
    public function __construct(
        /** @var cm|section the activity or the section to pay for. */
        protected cm|section $helper
    ) {
    }

    /**
     * The sum of what the user already paid for this activity or section.
     *
     * @return float
     */
    public function get_paid(): float {
        global $DB;

        $field = $this->helper instanceof cm ? 'cmid' : 'sectionid';
        $params = ['userid' => $this->helper->get_userid(), $field => $this->helper->id];

        return (float)$DB->get_field('availability_wallet', 'SUM(cost)', $params);
    }

    /**
     * Has the user already paid this cost?
     *
     * @param  float $cost the cost before the discount.
     * @return bool
     */
    public function is_paid(float $cost): bool {
        return self::is_enough($this->get_paid(), $cost);
    }

    /**
     * Is what the user paid enough for a cost?
     *
     * @param  float $paid
     * @param  float $cost
     * @return bool
     */
    public static function is_enough(float $paid, float $cost): bool {
        return round($paid, self::DECIMALS) >= round($cost, self::DECIMALS);
    }

    /**
     * Charge the user and record the payment. Both are saved together or not at all,
     * so nobody gets the access without being charged.
     *
     * @param  float $cost the cost before the discount, must be one of the costs in the conditions.
     * @return bool  true if the user was charged, false if the user had already paid this cost.
     * @throws moodle_exception if the cost is not valid or the balance is not enough.
     */
    public function pay(float $cost): bool {
        // Returns null if the cost is not one of the costs in the conditions of the activity or the section.
        $costafter = $cost > 0 ? $this->helper->get_cost_after_discount($cost) : null;

        if ($costafter === null) {
            throw new moodle_exception('paymentnotenought', 'availability_wallet');
        }

        $userid = $this->helper->get_userid();
        $lock = \core\lock\lock_config::get_lock_factory('availability_wallet')->get_lock("pay_{$userid}", 10);

        if (!$lock) {
            throw new moodle_exception('paymentfailed', 'availability_wallet');
        }

        try {
            if ($this->is_paid($cost)) {
                // Refreshing the page or pressing the button twice must not charge the user again.
                return false;
            }
            $this->charge($cost, $costafter);
        } finally {
            $lock->release();
        }

        return true;
    }

    /**
     * Debit the cost and record the payment in one transaction.
     *
     * @param  float $cost      the cost before the discount.
     * @param  float $costafter the cost after the discount.
     * @return void
     */
    protected function charge(float $cost, float $costafter): void {
        global $DB;

        $iscm = $this->helper instanceof cm;
        $userid = $this->helper->get_userid();
        $coupon = $costafter < $cost ? $this->helper->get_coupon_helper() : null;

        $transaction = $DB->start_delegated_transaction();

        try {
            if ($costafter > 0) {
                if ($iscm) {
                    $op = balance_op::create_from_cm($this->helper->id, $userid);
                    $by = balance_op::D_CM_ACCESS;
                } else {
                    $op = balance_op::create_from_section($this->helper->id, $userid);
                    $by = balance_op::D_SECTION_ACCESS;
                }

                if (!$op->debit($costafter, $by, $this->helper->id)) {
                    throw new moodle_exception('paymentfailed', 'availability_wallet');
                }
            }

            $DB->insert_record('availability_wallet', (object)[
                'userid'      => $userid,
                'courseid'    => $this->helper->get_course_id(),
                'cmid'        => $iscm ? $this->helper->id : null,
                'sectionid'   => $iscm ? null : $this->helper->id,
                'cost'        => $cost, // The cost before the discount, the condition compares with it.
                'timecreated' => time(),
            ]);

            if ($coupon && $coupon->is_valid()) {
                $coupon->mark_coupon_used();
            }

            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
    }
}
