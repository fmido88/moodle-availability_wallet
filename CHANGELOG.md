# Restriction by wallet balance #
## V 6.1.0 ##
- Moodle app: a new page of the course, "Paid content", shows the activities and sections that the student can open by paying, with the price after discount. The student pays there from the wallet, with a discount coupon if coupons are allowed in the app.
- Moodle app: the restriction of an activity or a section is now a readable text with the price. It was made for the website, with a button and a coupon form that do not work in the app.
- What can be done in the app follows the app settings of enrol_wallet. They are off by default, and then the app shows only the text.
- Requires enrol_wallet 6.4.0.

## V 6.0.3 ##
**Important, please update:** a cost with decimals (for example 7.50) was charged, but the payment was saved without the decimals (7). The activity stayed closed and the student could be charged again.

- The payments are now saved with their decimals. The upgrade changes the database column; payments that are already saved without decimals are not changed.

## V 6.0.2 ##
**Important, please update:** earlier 6.0.x versions could open the activity without charging the student. The payment was recorded and the page then failed before the balance was taken.

- The charge and the record of the payment are now saved in one transaction: if one fails, neither is kept.
- Once a payment is complete, refreshing the page or paying the same cost again does not charge again.
- An item that is neither an activity nor a section no longer gets access.
- The restriction form refuses an empty or zero cost and shows a message.
- The privacy provider now exports and deletes the payments. The old one caused a fatal error when the privacy system loaded it.
- Removed a call that is deprecated on PHP 8.5.
- Added the Arabic language file.
- Added a workflow that submits new releases to Moodle Marketplace.
- Added PHPUnit tests, Behat features and a GitHub CI workflow.

## V 6.0.1 ##
- Changes to the payment page.

## V 6.0.0 ##
- Refactored the condition and the privacy provider, and updated the dependencies.

## V 3.0.0 ##
- Changes to the condition and the payment page.

## V 2.2.0 ##
- More than one wallet restriction can be added.
- The payment page checks that the cost is one of the costs of the restriction.
- Added a privacy provider class.

## V 1.0 - 2.1.0 ##
- First releases.
