# Restriction by wallet balance #

[![Moodle Plugin CI](https://github.com/fmido88/moodle-availability_wallet/actions/workflows/moodle-ci.yml/badge.svg)](https://github.com/fmido88/moodle-availability_wallet/actions/workflows/moodle-ci.yml)

An availability condition ("Restrict access") for Moodle. It keeps an activity or a course section closed until the student pays for it from the wallet of [enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet).

> **Important:** earlier 6.0.x versions could open an activity or a section without charging the student. Update to 6.0.2 or later. See [CHANGELOG.md](CHANGELOG.md).

## Features ##

* Sell the access to a single activity or a whole section.
* The student sees the price and the current balance, and pays with one button.
* The charge and the record of the payment are saved together: if one fails, neither is kept.
* Once a payment is complete, refreshing the page or paying the same cost again does not charge again.
* The discounts of enrol_wallet (for example discount coupons) apply to the price.
* When category balances are used, the balance valid for the category of the course is used.
* Moodle app: the student sees the price and can pay from the page "Paid content" of the course.
* The privacy API is implemented. English and Arabic language strings are included.

## Requirements ##

* Moodle 5.0 to 5.3.
* [enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet) 6.4.0 or later.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/availability/condition/wallet

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## Settings and capabilities ##

This plugin has no settings and no capabilities of its own.

* Availability restrictions must be enabled for the site (_Site administration > Advanced features_).
* The currency shown with the price, the discount coupons and the source of the balance are settings of enrol_wallet.
* Who may add the restriction is decided by the normal Moodle permissions to edit activities and sections.

## How to use ##

### Teacher ###

1. Edit the activity or the section.
2. Open _Restrict access_ and choose _Add restriction..._, then _Wallet payment_.
3. Enter a cost greater than zero and save.

More than one wallet restriction can be added with different costs.

### Student ###

1. On the course page, the restricted item shows the price and your balance.
2. Press _Pay by wallet_. The price is taken from your balance and the item opens.
3. If the balance is not enough, a message says how much is required and there is no pay button. Top up your wallet first.

In the Moodle app, the restriction shows the price only. The student pays in the page _Paid content_ of the course, which is there when the settings of enrol_wallet for the app allow paying or linking to the website. An activity in a closed section is offered after the section is open.

The payments of a student for one item are added up. If the teacher later raises the cost above what the student has paid, the student is asked to pay the new cost in full.

This plugin does not refund payments.

## Privacy ##

The plugin stores, for each payment: the user, the course, the activity or the section, the cost and the time. The data can be exported and deleted with the Moodle privacy tools, per course. The changes of the balance itself are stored by enrol_wallet.

## Running the tests ##

enrol_wallet must be installed, and the site must be set up for [PHPUnit](https://moodledev.io/general/development/tools/phpunit) or [Behat](https://moodledev.io/general/development/tools/behat).

    $ vendor/bin/phpunit --testsuite availability_wallet_testsuite
    $ vendor/bin/behat --config /path/to/behat.yml --tags @availability_wallet

## Related plugins ##

* [enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet): the wallet itself and the enrolment by wallet.
* [auth_wallet](https://github.com/fmido88/moodle-auth_wallet): account confirmation by wallet payment.
* [block_wallet](https://github.com/fmido88/moodle-block_wallet): a block showing the wallet balance and the ways to top up.

## License ##

2023 Mohammad Farouk <phun.for.physics@gmail.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
