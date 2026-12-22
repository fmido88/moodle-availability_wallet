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

/**
 * Tests of the form of the condition.
 *
 * @package    availability_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \availability_wallet\frontend
 */
#[\PHPUnit\Framework\Attributes\CoversClass(frontend::class)]
final class frontend_test extends \basic_testcase {
    /**
     * Every string sent to the JavaScript exists, with the ones the script uses.
     */
    public function test_javascript_strings_exist(): void {
        $method = new \ReflectionMethod(frontend::class, 'get_javascript_strings');
        $identifiers = $method->invoke(new frontend());

        $this->assertContains('error_validnumber', $identifiers);
        $this->assertContains('fieldlabel', $identifiers);

        foreach (array_merge($identifiers, ['title', 'description']) as $identifier) {
            $this->assertTrue(
                get_string_manager()->string_exists($identifier, 'availability_wallet'),
                "Missing string $identifier"
            );
        }
    }
}
