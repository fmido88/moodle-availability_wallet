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

use core_availability\info_module;
use core_availability\info_section;
use enrol_wallet\local\config;

/**
 * Tests of the wallet condition.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \availability_wallet\condition
 */
#[\PHPUnit\Framework\Attributes\CoversClass(condition::class)]
final class condition_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The student. */
    private \stdClass $user;

    /** @var int The id of the course module of a page restricted by a cost of 100. */
    private int $cmid;

    /**
     * A course with a student and a restricted page.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enableavailability', 1);
        config::make()->currency = 'EGP';

        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['numsections' => 1]);
        $this->user = $gen->create_and_enrol($this->course, 'student');
        $tree = ['op' => '&', 'c' => [condition::get_json(100)], 'showc' => [true]];
        $page = $gen->create_module('page', ['course' => $this->course->id, 'availability' => json_encode($tree)]);
        $this->cmid = (int)$page->cmid;
        $this->setUser($this->user);
    }

    /**
     * The info object of the restricted page.
     *
     * @return info_module
     */
    private function cm_info_object(): info_module {
        return new info_module(get_fast_modinfo($this->course)->get_cm($this->cmid));
    }

    /**
     * The info object of the section 1 of the course.
     *
     * @return info_section
     */
    private function section_info_object(): info_section {
        return new info_section(get_fast_modinfo($this->course)->get_section_info(1));
    }

    /**
     * Record a payment of the student.
     *
     * @param  float $cost
     * @param  array $where the cmid or the sectionid
     * @return void
     */
    private function add_payment(float $cost, array $where): void {
        global $DB;
        $DB->insert_record('availability_wallet', (object)($where + [
            'userid'      => $this->user->id,
            'courseid'    => $this->course->id,
            'cost'        => $cost,
            'timecreated' => time(),
        ]));
    }

    /**
     * Give the student some balance.
     *
     * @param  float $amount
     * @return void
     */
    private function add_balance(float $amount): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $generator->create_wallet_balance(['userid' => $this->user->id, 'balance' => $amount]);
    }

    /**
     * The description of the condition of the restricted page, for the current user.
     *
     * @return string
     */
    private function describe(): string {
        global $PAGE;
        $PAGE->set_url('/course/view.php', ['id' => $this->course->id]);
        $PAGE->set_context(\context_course::instance($this->course->id));

        return (new condition(condition::get_json(100)))->get_description(true, false, $this->cm_info_object());
    }

    /**
     * The condition keeps the cost through the constructor and save().
     */
    public function test_structure(): void {
        $json = condition::get_json(25);
        $this->assertSame('wallet', $json->type);
        $this->assertSame(25.0, $json->cost);

        $saved = (new condition($json))->save();
        $this->assertEquals($json, $saved);
    }

    /**
     * The activity is available after the payment only, and the other way round when inverted.
     */
    public function test_is_available_activity(): void {
        $condition = new condition(condition::get_json(100));
        $info = $this->cm_info_object();

        $this->assertFalse($condition->is_available(false, $info, false, $this->user->id));
        $this->assertTrue($condition->is_available(true, $info, false, $this->user->id));

        $this->add_payment(100, ['cmid' => $this->cmid]);

        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
        $this->assertFalse($condition->is_available(true, $info, false, $this->user->id));

        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->assertFalse($condition->is_available(false, $info, false, $other->id));
    }

    /**
     * A payment for a section opens the section, not the activity.
     */
    public function test_is_available_section(): void {
        $condition = new condition(condition::get_json(100));
        $info = $this->section_info_object();

        $this->assertFalse($condition->is_available(false, $info, false, $this->user->id));

        $this->add_payment(100, ['sectionid' => $info->get_section()->id]);

        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
        $this->assertFalse($condition->is_available(false, $this->cm_info_object(), false, $this->user->id));
    }

    /**
     * The payments are added up and must reach the cost.
     */
    public function test_payments_must_reach_the_cost(): void {
        $condition = new condition(condition::get_json(100));
        $info = $this->cm_info_object();

        $this->add_payment(40, ['cmid' => $this->cmid]);
        $this->assertFalse($condition->is_available(false, $info, false, $this->user->id));

        $this->add_payment(60, ['cmid' => $this->cmid]);
        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
    }

    /**
     * A condition without a cost restricts nothing.
     */
    public function test_zero_cost(): void {
        $condition = new condition(condition::get_json(0));
        $info = $this->cm_info_object();

        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
        $this->assertTrue($condition->is_available(true, $info, false, $this->user->id));
        $this->assertSame(get_string('invalidcost', 'availability_wallet'), $condition->get_description(true, false, $info));
    }

    /**
     * An item which is neither an activity nor a section does not get access.
     */
    public function test_unsupported_info_class(): void {
        $condition = new condition(condition::get_json(100));
        $info = $this->createMock(\core_availability\info::class);

        $this->assertFalse($condition->is_available(false, $info, false, $this->user->id));
        $this->assertDebuggingCalled();
        $this->assertFalse($condition->is_available(true, $info, false, $this->user->id));
        $this->assertDebuggingCalled();
    }

    /**
     * Without enough balance the description says so and has no pay button.
     */
    public function test_description_insufficient_balance(): void {
        $this->add_balance(10);
        $description = $this->describe();

        $a = (object)['cost' => '100 EGP', 'balance' => '10 EGP'];
        $this->assertSame(get_string('insufficientbalance', 'availability_wallet', $a), $description);
    }

    /**
     * With enough balance the description offers to pay.
     */
    public function test_description_payable(): void {
        $this->add_balance(150);
        $description = $this->describe();

        $this->assertStringContainsString('You need to pay 100 EGP', $description);
        $this->assertStringContainsString('Your current balance is 150 EGP', $description);
        $this->assertStringContainsString(get_string('paybuttonlabel', 'availability_wallet'), $description);
        $this->assertStringContainsString('/availability/condition/wallet/process.php', $description);
    }

    /**
     * After the payment the description says it is paid.
     */
    public function test_description_paid(): void {
        $this->add_balance(150);
        $this->add_payment(100, ['cmid' => $this->cmid]);

        $a = (object)['cost' => '100 EGP', 'balance' => '150 EGP'];
        $this->assertSame(get_string('already_paid', 'availability_wallet', $a), $this->describe());
    }
}
