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

use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\entities\cm;
use enrol_wallet\local\entities\section;
use enrol_wallet\local\wallet\balance;

/**
 * Tests of the payment for the access of an activity or a section.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \availability_wallet\payment
 */
#[\PHPUnit\Framework\Attributes\CoversClass(payment::class)]
final class payment_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The student. */
    private \stdClass $user;

    /**
     * A course with a student who has 200 in the wallet.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enableavailability', 1);

        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['numsections' => 1]);
        $this->user = $gen->create_and_enrol($this->course, 'student');
        $gen->get_plugin_generator('enrol_wallet')->create_wallet_balance(['userid' => $this->user->id, 'balance' => 200]);
        $this->setUser($this->user);
    }

    /**
     * The availability tree with one wallet condition.
     *
     * @param  float  $cost
     * @return string
     */
    private function tree(float $cost): string {
        return json_encode(['op' => '&', 'c' => [condition::get_json($cost)], 'showc' => [true]]);
    }

    /**
     * Create a page restricted by a cost and return the id of the course module.
     *
     * @param  float $cost
     * @return int
     */
    private function create_restricted_page(float $cost): int {
        $page = $this->getDataGenerator()->create_module('page', [
            'course'       => $this->course->id,
            'availability' => $this->tree($cost),
        ]);

        return (int)$page->cmid;
    }

    /**
     * The balance of the student.
     *
     * @return float
     */
    private function get_balance(): float {
        return (new balance($this->user->id))->get_valid_balance();
    }

    /**
     * The student is charged and the payment is recorded.
     */
    public function test_pay_charges_and_records_activity(): void {
        global $DB;
        $cmid = $this->create_restricted_page(50);
        $payment = new payment(new cm($cmid, $this->user->id));

        $this->assertEqualsWithDelta(0, $payment->get_paid(), 0.001);
        $this->assertTrue($payment->pay(50));

        $this->assertEqualsWithDelta(150, $this->get_balance(), 0.001);
        $record = $DB->get_record('availability_wallet', [], '*', MUST_EXIST);
        $this->assertEquals($this->user->id, $record->userid);
        $this->assertEquals($this->course->id, $record->courseid);
        $this->assertEquals($cmid, $record->cmid);
        $this->assertNull($record->sectionid);
        $this->assertEqualsWithDelta(50, $record->cost, 0.001);
        $this->assertEqualsWithDelta(50, $payment->get_paid(), 0.001);
    }

    /**
     * A second payment of the same cost charges nothing.
     */
    public function test_pay_twice_charges_once(): void {
        global $DB;
        $cmid = $this->create_restricted_page(50);

        $this->assertTrue((new payment(new cm($cmid, $this->user->id)))->pay(50));
        $this->assertFalse((new payment(new cm($cmid, $this->user->id)))->pay(50));

        $this->assertEqualsWithDelta(150, $this->get_balance(), 0.001);
        $this->assertEquals(1, $DB->count_records('availability_wallet'));
    }

    /**
     * Costs with decimals.
     *
     * @return array
     */
    public static function decimal_cost_provider(): array {
        return [
            'half'           => [7.5],
            'would round up' => [7.6],
            'piasters'       => [0.05],
            'long'           => [12.3456789],
        ];
    }

    /**
     * The decimals of a cost are saved, so one payment opens the access.
     *
     * @dataProvider decimal_cost_provider
     * @param float $cost
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('decimal_cost_provider')]
    public function test_pay_cost_with_decimals(float $cost): void {
        global $DB;
        $cmid = $this->create_restricted_page($cost);

        $this->assertTrue((new payment(new cm($cmid, $this->user->id)))->pay($cost));
        $this->assertEqualsWithDelta($cost, $DB->get_field('availability_wallet', 'cost', ['cmid' => $cmid]), 0.00001);
        $this->assertTrue(get_fast_modinfo($this->course, $this->user->id)->get_cm($cmid)->uservisible);

        $this->assertFalse((new payment(new cm($cmid, $this->user->id)))->pay($cost));
        $this->assertEqualsWithDelta(200 - $cost, $this->get_balance(), 0.01);
    }

    /**
     * A section is paid the same way as an activity.
     */
    public function test_pay_section(): void {
        global $DB;
        $sectionid = (int)$DB->get_field('course_sections', 'id', ['course' => $this->course->id, 'section' => 1], MUST_EXIST);
        $DB->set_field('course_sections', 'availability', $this->tree(70), ['id' => $sectionid]);
        rebuild_course_cache($this->course->id, true);

        $this->assertTrue((new payment(new section($sectionid, $this->user->id)))->pay(70));

        $this->assertEqualsWithDelta(130, $this->get_balance(), 0.001);
        $record = $DB->get_record('availability_wallet', [], '*', MUST_EXIST);
        $this->assertEquals($sectionid, $record->sectionid);
        $this->assertNull($record->cmid);
        $this->assertEqualsWithDelta(70, $record->cost, 0.001);
        $this->assertFalse((new payment(new section($sectionid, $this->user->id)))->pay(70));
    }

    /**
     * Without enough balance nothing is recorded and nothing is taken.
     */
    public function test_pay_without_enough_balance(): void {
        global $DB;
        $this->preventResetByRollback();
        $this->redirectMessages();
        $cmid = $this->create_restricted_page(500);
        $transactions = $DB->count_records('enrol_wallet_transactions');

        try {
            (new payment(new cm($cmid, $this->user->id)))->pay(500);
            $this->fail('The payment must be refused.');
        } catch (\enrol_wallet\exception\negative_balance $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->assertEquals(0, $DB->count_records('availability_wallet'));
        $this->assertEquals($transactions, $DB->count_records('enrol_wallet_transactions'));
        $this->assertEqualsWithDelta(200, $this->get_balance(), 0.001);
    }

    /**
     * A failure after the debit cancels the debit and the record.
     */
    public function test_pay_rolls_back_when_a_later_step_fails(): void {
        global $DB;
        $this->preventResetByRollback();
        $this->redirectMessages();
        $cmid = $this->create_restricted_page(100);
        $transactions = $DB->count_records('enrol_wallet_transactions');

        $coupon = $this->createMock(coupons::class);
        $coupon->method('is_valid')->willReturn(true);
        $coupon->method('mark_coupon_used')->willThrowException(new \moodle_exception('coupon_used_up', 'enrol_wallet'));

        $helper = $this->getMockBuilder(cm::class)
            ->setConstructorArgs([$cmid, $this->user->id])
            ->onlyMethods(['get_cost_after_discount', 'get_coupon_helper'])
            ->getMock();
        $helper->method('get_cost_after_discount')->willReturn(80.0);
        $helper->method('get_coupon_helper')->willReturn($coupon);

        try {
            (new payment($helper))->pay(100);
            $this->fail('The failure must reach the caller.');
        } catch (\moodle_exception $e) {
            $this->assertSame('coupon_used_up', $e->errorcode);
        }

        $this->assertEquals(0, $DB->count_records('availability_wallet'));
        $this->assertEquals($transactions, $DB->count_records('enrol_wallet_transactions'));
        $this->assertEqualsWithDelta(200, $this->get_balance(), 0.001);
    }

    /**
     * A cost which is not in the conditions is refused.
     */
    public function test_pay_with_a_cost_not_in_the_conditions(): void {
        global $DB;
        $cmid = $this->create_restricted_page(50);

        foreach ([1, 0, -50] as $cost) {
            try {
                (new payment(new cm($cmid, $this->user->id)))->pay($cost);
                $this->fail("The cost $cost must be refused.");
            } catch (\moodle_exception $e) {
                $this->assertSame('paymentnotenought', $e->errorcode);
            }
        }

        $this->assertEquals(0, $DB->count_records('availability_wallet'));
        $this->assertEqualsWithDelta(200, $this->get_balance(), 0.001);
    }

    /**
     * Percent coupons: the value of the coupon is the discount, the rest of the cost is charged.
     *
     * @return array
     */
    public static function percent_coupon_provider(): array {
        return [
            '20 percent off' => [20, 80],
            '50 percent off' => [50, 50],
            '100 percent off' => [100, 0],
        ];
    }

    /**
     * A percent discount coupon lowers what is charged, opens the access and is marked used.
     *
     * @dataProvider percent_coupon_provider
     * @param int $value the discount in percent
     * @param int $charged what the student has to pay of a cost of 100
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('percent_coupon_provider')]
    public function test_pay_with_percent_coupon(int $value, int $charged): void {
        global $DB;
        $cmid = $this->create_restricted_page(100);
        $this->getDataGenerator()->get_plugin_generator('enrol_wallet')->create_wallet_coupon([
            'code'  => 'OFF' . $value,
            'type'  => 'percent',
            'value' => $value,
        ]);
        coupons::set_session_coupon('OFF' . $value);

        $this->assertTrue((new payment(new cm($cmid, $this->user->id)))->pay(100));

        $this->assertEqualsWithDelta(200 - $charged, $this->get_balance(), 0.001);
        // The full cost is recorded, so the condition is met.
        $this->assertEqualsWithDelta(100, $DB->get_field('availability_wallet', 'cost', ['cmid' => $cmid]), 0.001);
        $this->assertEquals(1, $DB->count_records('enrol_wallet_coupons_usage', ['code' => 'OFF' . $value]));
        $this->assertEquals(1, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'OFF' . $value]));

        $info = new \core_availability\info_module(get_fast_modinfo($this->course)->get_cm($cmid));
        $condition = new condition(condition::get_json(100));
        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
    }
}
