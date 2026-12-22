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
 * Privacy Subsystem implementation for availability_wallet.
 *
 * @package    availability_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace availability_wallet\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem for availability_wallet: what each user paid for, kept per course (course context).
 *
 * @package    availability_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns meta data about this system.
     * @param collection $collection The initialized collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('availability_wallet', [
            'userid'     => "privacy:metadata:availability_wallet:userid",
            'cost'       => "privacy:metadata:availability_wallet:cost",
            'courseid'   => "privacy:metadata:availability_wallet:courseid",
            'cmid'       => "privacy:metadata:availability_wallet:cmid",
            'sectionid'  => "privacy:metadata:availability_wallet:sectionid",
            ], "privacy:metadata:availability_wallet");

        return $collection;
    }

    /**
     * Get the course contexts holding payments of the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {availability_wallet} aw ON aw.courseid = ctx.instanceid AND aw.userid = :userid
                 WHERE ctx.contextlevel = :level";
        $contextlist->add_from_sql($sql, ['userid' => $userid, 'level' => CONTEXT_COURSE]);
        return $contextlist;
    }

    /**
     * Add the users who paid for something in the course.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {availability_wallet} WHERE courseid = :courseid',
            ['courseid' => $context->instanceid]
        );
    }

    /**
     * Export the payments of the user, one set per course.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $records = $DB->get_records(
                'availability_wallet',
                ['userid' => $user->id, 'courseid' => $context->instanceid],
                'id ASC'
            );
            $data = [];
            foreach ($records as $record) {
                $data[] = (object)[
                    'cost' => $record->cost,
                    'cmid' => (int)$record->cmid,
                    'sectionid' => (int)$record->sectionid,
                    'timecreated' => transform::datetime($record->timecreated),
                ];
            }
            if ($data) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'availability_wallet')],
                    (object)['payments' => $data]
                );
            }
        }
    }

    /**
     * Delete the data of all users in the context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_course) {
            $DB->delete_records('availability_wallet', ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Delete the data of one user.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_course) {
                $DB->delete_records(
                    'availability_wallet',
                    ['userid' => $contextlist->get_user()->id, 'courseid' => $context->instanceid]
                );
            }
        }
    }

    /**
     * Delete the data of the listed users.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['courseid'] = $context->instanceid;
        $DB->delete_records_select('availability_wallet', "courseid = :courseid AND userid $insql", $params);
    }
}
