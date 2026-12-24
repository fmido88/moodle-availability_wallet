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
 * Language strings.
 *
 * @package availability_wallet
 * @copyright 2023 Mohammad Farouk
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['ajaxerror'] = 'Error contacting server';
$string['already_paid'] = 'Already paid {$a->cost}';
$string['alreadypaid'] = 'You have already paid for this, your balance was not charged again.';
$string['debitdesc'] = 'Due to access to: {$a}';
$string['description'] = 'Restriction by payment by wallet balance.';
$string['eitherdescription'] = 'You need to pay {$a->cost} for access. Your current balance is {$a->balance} {$a->paybutton} {$a->couponform}';
$string['eithernotdescription'] = 'A cost of {$a->cost} already paied. Your current balance is {$a->balance}<br>';
$string['error_validnumber'] = 'Enter a cost greater than zero.';
$string['fieldlabel'] = 'cost';
$string['insufficientbalance'] = 'Insufficient balance to access, {$a->cost} required while your balance is {$a->balance}';
$string['invalidcost'] = 'ERROR: Invalid cost, please enter a valid cost.';
$string['mobile_cost'] = 'You pay {$a} from your wallet.';
$string['mobile_costhint'] = 'You pay {$a->cost} from your wallet. To pay, open “{$a->page}” in this course.';
$string['mobile_costnot'] = 'You have not paid {$a} from your wallet.';
$string['mobile_nothing'] = 'There is nothing to pay for in this course now.';
$string['mobile_notoffered'] = 'This cannot be paid for now. Refresh the course and try again.';
$string['mobile_others'] = 'It has other restrictions too, so paying alone may not open it.';
$string['mobile_pay'] = 'Pay';
$string['mobile_payfor'] = 'Pay {$a}';
$string['mobile_payfree'] = 'Open for free';
$string['mobile_paysite'] = 'Pay on the website';
$string['mobile_tab'] = 'Paid content';
$string['module'] = 'Module';
$string['noid'] = 'No course module or section provided';
$string['paybuttonlabel'] = 'Pay by wallet';
$string['paymentfailed'] = 'The payment failed, your balance was not charged.';
$string['paymentnotenought'] = 'Payment isn\'t enough.';
$string['pluginname'] = 'Restriction by wallet payment.';
$string['privacy:metadata:availability_wallet'] = 'Store non-critical information about course modules and section that the user pay for';
$string['privacy:metadata:availability_wallet:cmid'] = 'The id of the course module if that what the user pay for.';
$string['privacy:metadata:availability_wallet:cost'] = 'The cost of the item paid for.';
$string['privacy:metadata:availability_wallet:courseid'] = 'The id of the course at which the item existed.';
$string['privacy:metadata:availability_wallet:sectionid'] = 'The id of the course section if that what the use pay for.';
$string['privacy:metadata:availability_wallet:userid'] = 'The id of the user.';
$string['success'] = 'Payment successful';
$string['title'] = 'Wallet payment';
