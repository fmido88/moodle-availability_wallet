<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace availability_wallet\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;

/**
 * Privacy provider tests for availability_wallet.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \availability_wallet\privacy\provider
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * Two users paid in course 1, one of them also in course 2.
     *
     * @return array
     */
    private function setup_data(): array {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $c1 = $gen->create_course();
        $c2 = $gen->create_course();
        $u1 = $gen->create_user();
        $u2 = $gen->create_user();
        foreach ([[$u1, $c1], [$u2, $c1], [$u1, $c2]] as [$u, $c]) {
            $DB->insert_record('availability_wallet', [
                'courseid' => $c->id, 'userid' => $u->id, 'cmid' => 0, 'sectionid' => 5, 'cost' => 10, 'timecreated' => time(),
            ]);
        }
        return [$u1, $u2, $c1, $c2];
    }

    /**
     * Course contexts of the user are found.
     */
    public function test_get_contexts_for_userid(): void {
        [$u1, $u2, $c1, $c2] = $this->setup_data();
        $expected = [\context_course::instance($c1->id)->id, \context_course::instance($c2->id)->id];
        $this->assertEqualsCanonicalizing($expected, provider::get_contexts_for_userid($u1->id)->get_contextids());
        $this->assertEquals([\context_course::instance($c1->id)->id], provider::get_contexts_for_userid($u2->id)->get_contextids());
    }

    /**
     * Users of a course are listed.
     */
    public function test_get_users_in_context(): void {
        [$u1, $u2, $c1] = $this->setup_data();
        $userlist = new userlist(\context_course::instance($c1->id), 'availability_wallet');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$u1->id, $u2->id], $userlist->get_userids());
    }

    /**
     * The payments are exported.
     */
    public function test_export_user_data(): void {
        [$u1, , $c1] = $this->setup_data();
        $context = \context_course::instance($c1->id);
        provider::export_user_data(new approved_contextlist($u1, 'availability_wallet', [$context->id]));
        $this->assertTrue(\core_privacy\local\request\writer::with_context($context)->has_any_data());
    }

    /**
     * Deleting a user in one course keeps their other data and the other users.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        [$u1, $u2, $c1, $c2] = $this->setup_data();
        $context = \context_course::instance($c1->id);
        provider::delete_data_for_user(new approved_contextlist($u1, 'availability_wallet', [$context->id]));
        $this->assertFalse($DB->record_exists('availability_wallet', ['userid' => $u1->id, 'courseid' => $c1->id]));
        $this->assertTrue($DB->record_exists('availability_wallet', ['userid' => $u1->id, 'courseid' => $c2->id]));
        $this->assertTrue($DB->record_exists('availability_wallet', ['userid' => $u2->id, 'courseid' => $c1->id]));
    }

    /**
     * Deleting listed users and a whole course context.
     */
    public function test_delete_data_for_users_and_all(): void {
        global $DB;
        [$u1, $u2, $c1, $c2] = $this->setup_data();
        $context = \context_course::instance($c1->id);
        provider::delete_data_for_users(new approved_userlist($context, 'availability_wallet', [$u2->id]));
        $this->assertFalse($DB->record_exists('availability_wallet', ['userid' => $u2->id]));
        $this->assertEquals(2, $DB->count_records('availability_wallet'));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertEquals(1, $DB->count_records('availability_wallet'));
        $this->assertTrue($DB->record_exists('availability_wallet', ['courseid' => $c2->id]));
    }
}
