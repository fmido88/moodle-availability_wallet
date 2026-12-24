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

use enrol_wallet\local\entities\cm;
use enrol_wallet\local\entities\section;
use moodle_exception;
use section_info;
use stdClass;

/**
 * An activity or a section of a course that the current user can open by paying from the wallet.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class paid_item {
    /**
     * Constructor.
     *
     * @param stdClass               $course
     * @param \cm_info|section_info  $info   the activity or the section, for the current user.
     */
    protected function __construct(
        /** @var stdClass the course. */
        protected stdClass $course,
        /** @var \cm_info|section_info the activity or the section. */
        protected \cm_info|section_info $info,
    ) {
    }

    /**
     * Get an activity or a section of a course. The caller must check that the user can access the course.
     *
     * @param  stdClass $course
     * @param  int      $cmid      0 for a section.
     * @param  int      $sectionid used if there is no activity.
     * @return self
     * @throws moodle_exception if it is not in this course.
     */
    public static function get(stdClass $course, int $cmid, int $sectionid): self {
        $modinfo = get_fast_modinfo($course);
        $info = $cmid > 0 ? ($modinfo->get_cms()[$cmid] ?? null) : null;

        if ($cmid <= 0 && $sectionid > 0) {
            foreach ($modinfo->get_section_info_all() as $section) {
                if ((int)$section->id === $sectionid) {
                    $info = $section;
                    break;
                }
            }
        }

        if ($info === null) {
            throw new moodle_exception('noid', 'availability_wallet');
        }

        return new self($course, $info);
    }

    /**
     * What the current user can pay for in a course, in the order of the course page.
     *
     * @param  stdClass $course
     * @return self[]
     */
    public static function get_payable(stdClass $course): array {
        $modinfo = get_fast_modinfo($course);
        $items = [];

        foreach ($modinfo->get_section_info_all() as $section) {
            $items[] = new self($course, $section);

            foreach ($modinfo->get_sections()[$section->section] ?? [] as $cmid) {
                $items[] = new self($course, $modinfo->get_cm($cmid));
            }
        }

        return array_values(array_filter($items, fn($item) => !empty($item->get_unpaid_costs())));
    }

    /**
     * The courses that have a wallet restriction, from a list of courses.
     *
     * @param  int[] $courseids
     * @return int[]
     */
    public static function filter_courses(array $courseids): array {
        global $DB;

        if (empty($courseids)) {
            return [];
        }

        $found = [];

        foreach (['course_modules', 'course_sections'] as $table) {
            [$in, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
            $like = $DB->sql_like('availability', ':type');
            $params['type'] = '%"wallet"%';
            $found += $DB->get_records_select_menu($table, "course $in AND $like", $params, '', 'DISTINCT course, course AS id');
        }

        return array_map('intval', array_keys($found));
    }

    /**
     * The costs that open an activity or a section. A condition that "must not" match closes it after the payment,
     * so its cost is not something to pay.
     *
     * @param  string|null $availability the restrictions as saved by Moodle.
     * @return float[]
     */
    public static function get_opening_costs(?string $availability): array {
        $tree = json_decode((string)$availability);

        return $tree instanceof stdClass ? array_values(array_unique(self::find_costs($tree, false))) : [];
    }

    /**
     * Find the costs in a part of the restrictions.
     *
     * @param  stdClass $node
     * @param  bool     $not  if the part is inside a "must not".
     * @return float[]
     */
    protected static function find_costs(stdClass $node, bool $not): array {
        if (isset($node->c) && \is_array($node->c)) {
            $not = $not !== str_starts_with((string)($node->op ?? ''), '!');

            return array_merge([], ...array_map(fn($child) => self::find_costs($child, $not), $node->c));
        }

        $cost = $node->cost ?? 0;

        return !$not && ($node->type ?? '') === 'wallet' && is_numeric($cost) && $cost > 0 ? [(float)$cost] : [];
    }

    /**
     * Are there restrictions of other types too? If so, the payment alone may not open it.
     *
     * @return bool
     */
    public function has_other_restrictions(): bool {
        return (bool)preg_match('/"type":"(?!wallet")/', (string)$this->info->availability);
    }

    /**
     * Is it closed for the user, and does the course page say why? What is hidden from the user must not be offered.
     *
     * @return bool
     */
    public function is_offered(): bool {
        if ($this->is_section()) {
            return !$this->info->uservisible && !empty($this->info->availableinfo);
        }

        return !$this->info->uservisible
            && !empty($this->info->availableinfo)
            && $this->info->is_visible_on_course_page()
            // While the section is closed, the course page does not show its activities.
            && $this->info->get_section_info()->uservisible;
    }

    /**
     * The costs that the user has not paid yet, empty if it is not offered to the user.
     *
     * @return float[]
     */
    public function get_unpaid_costs(): array {
        $costs = self::get_opening_costs($this->info->availability);

        if (empty($costs) || !$this->is_offered()) {
            return [];
        }

        $payment = new payment($this->get_entity());

        return array_values(array_filter($costs, fn($cost) => !$payment->is_paid($cost)));
    }

    /**
     * Is this one of the costs that open it?
     *
     * @param  float $cost
     * @return bool
     */
    public function has_cost(float $cost): bool {
        return \in_array($cost, self::get_opening_costs($this->info->availability), false);
    }

    /**
     * Is it a section?
     *
     * @return bool
     */
    public function is_section(): bool {
        return $this->info instanceof section_info;
    }

    /**
     * The id of the activity or the section.
     *
     * @return int
     */
    public function get_id(): int {
        return (int)$this->info->id;
    }

    /**
     * The name, formatted as html.
     *
     * @return string
     */
    public function get_name(): string {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        return $this->is_section() ? get_section_name($this->course, $this->info) : $this->info->get_formatted_name();
    }

    /**
     * The helper of enrol_wallet for the price after discount and the payment.
     *
     * @return cm|section
     */
    public function get_entity(): cm|section {
        return $this->is_section() ? new section($this->get_id()) : new cm($this->get_id());
    }
}
