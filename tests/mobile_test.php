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

use availability_wallet\external\mobile_pay;
use availability_wallet\external\mobile_quote;
use availability_wallet\output\mobile as output;
use core_external\external_api;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance;
use moodle_exception;

/**
 * Tests of the payment for an activity or a section in the Moodle app.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \availability_wallet\mobile
 * @covers     \availability_wallet\paid_item
 * @covers     \availability_wallet\output\mobile
 * @covers     \availability_wallet\external\mobile_quote
 * @covers     \availability_wallet\external\mobile_pay
 */
#[\PHPUnit\Framework\Attributes\CoversClass(mobile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(paid_item::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(mobile_quote::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(mobile_pay::class)]
final class mobile_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The student. */
    private \stdClass $user;

    /**
     * A course with a student who has 200 in the wallet, and the payment in the app is allowed.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enableavailability', 1);
        config::make()->mobile_spend = 1;
        config::make()->currency = 'EGP';

        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['numsections' => 2]);
        $this->user = $gen->create_and_enrol($this->course, 'student');
        $gen->get_plugin_generator('enrol_wallet')->create_wallet_balance(['userid' => $this->user->id, 'balance' => 200]);
        $this->setUser($this->user);
    }

    /**
     * Restrictions as saved by Moodle.
     *
     * @param  array  $conditions
     * @param  string $op
     * @param  bool   $show if the course page tells the student about them.
     * @return string
     */
    private function tree(array $conditions, string $op = '&', bool $show = true): string {
        $tree = ['op' => $op, 'c' => $conditions];
        // The operators that need all the conditions have a value for each of them.
        $tree += \in_array($op, ['&', '!|'], true)
            ? ['showc' => array_fill(0, \count($conditions), $show)]
            : ['show' => $show];

        return json_encode($tree);
    }

    /**
     * Create a page and return the id of the course module.
     *
     * @param  string $availability
     * @param  array  $options
     * @return int
     */
    private function create_page(string $availability, array $options = []): int {
        $options += ['course' => $this->course->id, 'availability' => $availability, 'section' => 1];

        return (int)$this->getDataGenerator()->create_module('page', $options)->cmid;
    }

    /**
     * Close a section and return its id.
     *
     * @param  int    $number
     * @param  string $availability
     * @return int
     */
    private function restrict_section(int $number, string $availability): int {
        global $DB;
        $params = ['course' => $this->course->id, 'section' => $number];
        $id = (int)$DB->get_field('course_sections', 'id', $params, MUST_EXIST);
        $DB->set_field('course_sections', 'availability', $availability, ['id' => $id]);
        rebuild_course_cache($this->course->id, true);

        return $id;
    }

    /**
     * Call the web service that gives the price.
     *
     * @param  int    $cmid
     * @param  int    $sectionid
     * @param  float  $cost
     * @param  string $coupon
     * @return array
     */
    private function quote(int $cmid, int $sectionid, float $cost, string $coupon = ''): array {
        $result = mobile_quote::execute((int)$this->course->id, $cmid, $sectionid, $cost, $coupon);

        return external_api::clean_returnvalue(mobile_quote::execute_returns(), $result);
    }

    /**
     * Call the web service that pays, as a new request.
     *
     * @param  int    $cmid
     * @param  int    $sectionid
     * @param  float  $cost
     * @param  float  $expected
     * @param  string $coupon
     * @return array
     */
    private function pay(int $cmid, int $sectionid, float $cost, float $expected, string $coupon = ''): array {
        get_fast_modinfo(0, 0, true);
        $result = mobile_pay::execute((int)$this->course->id, $cmid, $sectionid, $cost, $expected, $coupon);

        return external_api::clean_returnvalue(mobile_pay::execute_returns(), $result);
    }

    /**
     * Check the balance of the student and the number of payments.
     *
     * @param float $balance
     * @param int   $payments
     */
    private function assert_state(float $balance, int $payments): void {
        global $DB;
        $this->assertEqualsWithDelta($balance, (new balance($this->user->id))->get_valid_balance(), 0.001);
        $this->assertEquals($payments, $DB->count_records('availability_wallet', ['userid' => $this->user->id]));
    }

    /**
     * An activity is paid once and opens, also when the phone repeats the request.
     */
    public function test_pay_activity(): void {
        $cmid = $this->create_page($this->tree([condition::get_json(50)]), ['name' => 'Revision {{1}}']);

        $quote = $this->quote($cmid, 0, 50);
        $this->assertSame('Revision 1', $quote['name']);
        $this->assertTrue($quote['canpay']);
        $this->assertEqualsWithDelta(50, $quote['costafter'], 0.001);
        $this->assertSame('200.00 EGP', $quote['balancetext']);
        $this->assert_state(200, 0);

        $this->assertSame(['status' => true, 'message' => ''], $this->pay($cmid, 0, 50, 50));
        $this->assertSame(['status' => true, 'message' => ''], $this->pay($cmid, 0, 50, 50));
        $this->assert_state(150, 1);

        get_fast_modinfo(0, 0, true);
        $this->assertTrue(get_fast_modinfo($this->course)->get_cm($cmid)->uservisible);
        $this->assertFalse($this->quote($cmid, 0, 50)['canpay']);
    }

    /**
     * A section is paid the same way. Its activities are not offered while it is closed.
     */
    public function test_pay_section(): void {
        $sectionid = $this->restrict_section(1, $this->tree([condition::get_json(70)]));
        $cmid = $this->create_page($this->tree([condition::get_json(50)]));

        $this->assertFalse($this->pay($cmid, 0, 50, 50)['status']);
        $this->assert_state(200, 0);

        $this->assertTrue($this->quote(0, $sectionid, 70)['canpay']);
        $this->assertTrue($this->pay(0, $sectionid, 70, 70)['status']);
        $this->assert_state(130, 1);

        $this->assertTrue($this->pay($cmid, 0, 50, 50)['status']);
        $this->assert_state(80, 2);
    }

    /**
     * Nothing is charged when the price is another one or the balance is not enough.
     */
    public function test_refused_payments(): void {
        $cheap = $this->create_page($this->tree([condition::get_json(50)]));
        $expensive = $this->create_page($this->tree([condition::get_json(500)]));

        $result = $this->pay($cheap, 0, 50, 40);
        $this->assertFalse($result['status']);
        $this->assertSame(get_string('mobile_pricechanged', 'enrol_wallet'), $result['message']);

        $quote = $this->quote($expensive, 0, 500);
        $this->assertFalse($quote['canpay']);
        $this->assertTrue($quote['lowbalance']);
        $this->assertStringContainsString('300.00 EGP', $quote['message']);
        $this->assertFalse($this->pay($expensive, 0, 500, 500)['status']);

        $this->assert_state(200, 0);
    }

    /**
     * What the course page does not offer to the student cannot be paid.
     */
    public function test_hidden_items(): void {
        $hidden = $this->create_page($this->tree([condition::get_json(50)]), ['visible' => 0]);
        $secret = $this->create_page($this->tree([condition::get_json(50)], '&', false));

        foreach ([$hidden, $secret] as $cmid) {
            $this->assertFalse($this->quote($cmid, 0, 50)['canpay']);
            $this->assertFalse($this->pay($cmid, 0, 50, 50)['status']);
        }

        $this->assertSame([], paid_item::get_payable($this->course));
        $this->assert_state(200, 0);
    }

    /**
     * Only the costs that open something can be paid, in the course where it is.
     */
    public function test_wrong_requests(): void {
        $not = $this->create_page($this->tree([condition::get_json(50)], '!&'));
        $cmid = $this->create_page($this->tree([condition::get_json(50)]));
        $other = $this->getDataGenerator()->create_course();
        $elsewhere = (int)$this->getDataGenerator()->create_module('page', [
            'course'       => $other->id,
            'availability' => $this->tree([condition::get_json(50)]),
        ])->cmid;

        $requests = [
            [$not, 0, 50, 'mobile_notoffered'],
            [$cmid, 0, 1, 'mobile_notoffered'],
            [$elsewhere, 0, 50, 'noid'],
            [0, 0, 50, 'noid'],
        ];

        foreach ($requests as [$module, $section, $cost, $error]) {
            try {
                $this->pay($module, $section, $cost, $cost);
                $this->fail("Expected the error $error.");
            } catch (moodle_exception $e) {
                $this->assertSame($error, $e->errorcode);
            }
        }

        $this->assert_state(200, 0);
    }

    /**
     * A user who is not in the course cannot see or pay anything.
     */
    public function test_not_enrolled(): void {
        $cmid = $this->create_page($this->tree([condition::get_json(50)]));
        $this->setUser($this->getDataGenerator()->create_user());

        foreach ([fn() => $this->quote($cmid, 0, 50), fn() => output::mobile_course(['courseid' => $this->course->id])] as $call) {
            try {
                $call();
                $this->fail('A user who is not enrolled must be refused.');
            } catch (\core\exception\require_login_exception $e) {
                $this->assertSame('requireloginerror', $e->errorcode);
            }
        }
    }

    /**
     * Nothing can be paid when the payment in the app is off.
     */
    public function test_spending_off(): void {
        $cmid = $this->create_page($this->tree([condition::get_json(50)]));
        config::make()->mobile_spend = 0;
        $this->assertFalse(mobile::has_page());

        $this->expectExceptionMessage(get_string('mobile_spenddisabled', 'enrol_wallet'));
        $this->pay($cmid, 0, 50, 50);
    }

    /**
     * A discount coupon lowers the price and is used once.
     */
    public function test_coupon(): void {
        global $DB, $SESSION;
        $cmid = $this->create_page($this->tree([condition::get_json(50)]));
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $generator->create_wallet_coupon(['code' => 'half', 'type' => 'percent', 'value' => 50]);
        $generator->create_wallet_coupon(['code' => 'gift', 'type' => 'fixed', 'value' => 10]);

        // Coupons are off in the app by default.
        $this->assertFalse($this->pay($cmid, 0, 50, 25, 'half')['status']);

        config::make()->mobile_coupons = 1;

        foreach (['gift', 'no<b>thing'] as $code) {
            $this->assertNotEmpty($this->quote($cmid, 0, 50, $code)['couponerror']);
            $this->assertFalse($this->pay($cmid, 0, 50, 50, $code)['status']);
        }

        $quote = $this->quote($cmid, 0, 50, 'half');
        $this->assertSame('', $quote['couponerror']);
        $this->assertEqualsWithDelta(25, $quote['costafter'], 0.001);
        $this->assert_state(200, 0);

        $this->assertTrue($this->pay($cmid, 0, 50, 25, 'half')['status']);
        $this->assert_state(175, 1);
        $this->assertEquals(1, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'half']));
        $this->assertEmpty($SESSION->enrol_wallet_coupon);
    }

    /**
     * The costs to pay in all kinds of restrictions.
     */
    public function test_opening_costs(): void {
        $wallet = fn($cost) => condition::get_json($cost);
        $date = (object)['type' => 'date', 'd' => '>=', 't' => 1];
        $group = fn($op, ...$conditions) => (object)['op' => $op, 'c' => $conditions];
        $costs = fn($op, ...$conditions) => paid_item::get_opening_costs($this->tree($conditions, $op));

        $this->assertSame([], paid_item::get_opening_costs(null));
        $this->assertSame([50.0], $costs('&', $wallet(50), $date));
        $this->assertSame([50.0, 80.0], $costs('|', $wallet(50), $group('&', $wallet(80), $wallet(50))));
        $this->assertSame([], $costs('!&', $wallet(50)));
        $this->assertSame([], $costs('&', $group('!|', $wallet(50)), $wallet(0)));
        $this->assertSame([50.0], $costs('!&', $group('!&', $wallet(50))));
    }

    /**
     * The page has what can be paid, with the price, and the script that pays.
     */
    public function test_page(): void {
        $date = (object)['type' => 'date', 'd' => '<', 't' => 1];
        $cmid = $this->create_page($this->tree([condition::get_json(50)]), ['name' => 'Mail me@example.com']);
        $this->create_page($this->tree([condition::get_json(30), $date]), ['name' => 'Too late']);
        $this->create_page('', ['name' => 'Free page']);
        $sectionid = $this->restrict_section(2, $this->tree([condition::get_json(70)]));

        $page = output::mobile_course(['courseid' => $this->course->id]);
        $html = $page['templates'][0]['html'];
        $this->assertStringContainsString("walletPay($cmid, 0, 50)", str_replace('50.0', '50', $html));
        $this->assertStringContainsString("walletPay(0, $sectionid, 70)", str_replace('70.0', '70', $html));
        $this->assertStringContainsString('Mail me&#64;example.com', $html);
        $this->assertStringNotContainsString('Free page', $html);
        $this->assertSame(1, substr_count($html, get_string('mobile_others', 'availability_wallet')));
        $this->assertStringContainsString('availability_wallet_mobile_pay', $page['javascript']);

        // Only a link to the site.
        config::make()->mobile_spend = 0;
        config::make()->mobile_weblink = 1;
        $page = output::mobile_course(['courseid' => $this->course->id]);
        $this->assertStringNotContainsString('walletPay', $page['templates'][0]['html']);
        $this->assertStringContainsString('/course/view.php?id=' . $this->course->id, $page['templates'][0]['html']);
        $this->assertSame('', $page['javascript']);
    }

    /**
     * The app shows the page only in the courses that have a wallet restriction.
     */
    public function test_init(): void {
        $other = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->user->id, $other->id);
        $this->assertSame([], output::mobile_init_course()['restrict']['courses']);

        $this->create_page($this->tree([condition::get_json(50)]));
        $this->restrict_section(2, $this->tree([condition::get_json(70)]));
        $this->assertSame([(int)$this->course->id], output::mobile_init_course()['restrict']['courses']);

        $this->setGuestUser();
        $this->assertSame(['disabled' => true], output::mobile_init_course());
    }

    /**
     * The app gets the page and the text of the restriction according to the settings.
     */
    public function test_addon_and_description(): void {
        $getaddons = function (): array {
            $addons = [];
            require(__DIR__ . '/../db/mobile.php');

            return $addons;
        };
        $method = $getaddons()['availability_wallet']['handlers']['course'];
        $this->assertTrue(\is_callable([output::class, $method['method']]));
        $this->assertTrue(\is_callable([output::class, $method['init']]));

        $page = get_string('mobile_tab', 'availability_wallet');
        $text = condition::get_app_description(50, false);
        $this->assertStringContainsString('50.00 EGP', $text);
        $this->assertStringContainsString($page, $text);
        $this->assertStringNotContainsString('<form', $text);

        config::make()->mobile_spend = 0;
        $this->assertSame([], $getaddons());
        $this->assertStringNotContainsString($page, condition::get_app_description(50, false));
        $this->assertNotSame(condition::get_app_description(50, true), condition::get_app_description(50, false));
    }
}
