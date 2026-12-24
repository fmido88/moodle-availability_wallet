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
 * Upgrade steps.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param  int  $oldversion
 * @return bool
 */
function xmldb_availability_wallet_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026122401) {
        // The column had no decimals: a payment of 7.50 was saved as 7 and did not open the activity.
        $table = new xmldb_table('availability_wallet');
        $field = new xmldb_field('cost', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, null, 'sectionid');
        $dbman->change_field_type($table, $field);

        upgrade_plugin_savepoint(true, 2026122401, 'availability', 'wallet');
    }

    return true;
}
