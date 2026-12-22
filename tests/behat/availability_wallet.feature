@availability @availability_wallet
Feature: Restrict the access to activities and sections until a payment from the wallet
  In order to sell the access to a part of a course
  As a teacher
  I need students to pay from their wallet before they can open it

  Background:
    Given the following config values are set as admin:
      | enableavailability | 1   |              |
      | currency           | EGP | enrol_wallet |
    And the following "courses" exist:
      | fullname | shortname | numsections |
      | Course 1 | C1        | 1           |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Student   | One      |
      | student2 | Student   | Two      |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 100     |
      | student2 | 10      |

  Scenario: A student pays for a restricted page and opens it
    Given the following "activities" exist:
      | activity | course | name        | content         | section | availability                                                        |
      | page     | C1     | Paid page   | Secret content  | 1       | {"op":"&","c":[{"type":"wallet","cost":30}],"showc":[true]}         |
      | page     | C1     | Second page | Other content   | 1       | {"op":"&","c":[{"type":"wallet","cost":40}],"showc":[true]}         |
    And I am on the "Course 1" "course" page logged in as "student1"
    And I should see "You need to pay 30 EGP for access. Your current balance is 100 EGP" in the "Paid page" "activity"
    And "Paid page" "link" should not exist in the "region-main" "region"
    When I click on "Pay by wallet" "button" in the "Paid page" "activity"
    Then I should see "Payment successful"
    And I should see "You need to pay 40 EGP for access. Your current balance is 70 EGP" in the "Second page" "activity"
    And I follow "Paid page"
    And I should see "Secret content"

  Scenario: A student without enough balance cannot pay for a restricted page
    Given the following "activities" exist:
      | activity | course | name      | content        | section | availability                                                |
      | page     | C1     | Paid page | Secret content | 1       | {"op":"&","c":[{"type":"wallet","cost":30}],"showc":[true]} |
    When I am on the "Course 1" "course" page logged in as "student2"
    Then I should see "Insufficient balance to access, 30 EGP required while your balance is 10 EGP"
    And "Pay by wallet" "button" should not exist
    And "Paid page" "link" should not exist in the "region-main" "region"

  Scenario: A student pays for a restricted section
    Given the following "activities" exist:
      | activity | course | name         | content        | section |
      | page     | C1     | Section page | Secret content | 1       |
    And the section "1" of course "C1" is restricted by a wallet cost of "30"
    And I am on the "Course 1" "course" page logged in as "student1"
    And I should see "You need to pay 30 EGP for access. Your current balance is 100 EGP"
    And "Section page" "link" should not exist in the "region-main" "region"
    When I press "Pay by wallet"
    Then I should see "Payment successful"
    And "Pay by wallet" "button" should not exist
    And I follow "Section page"
    And I should see "Secret content"

  Scenario: A student without enough balance cannot pay for a restricted section
    Given the following "activities" exist:
      | activity | course | name         | content        | section |
      | page     | C1     | Section page | Secret content | 1       |
    And the section "1" of course "C1" is restricted by a wallet cost of "30"
    When I am on the "Course 1" "course" page logged in as "student2"
    Then I should see "Insufficient balance to access, 30 EGP required while your balance is 10 EGP"
    And "Pay by wallet" "button" should not exist
    And "Section page" "link" should not exist in the "region-main" "region"

  @javascript
  Scenario: A teacher adds the wallet restriction and must give a cost
    Given the following "activities" exist:
      | activity | course | name   |
      | page     | C1     | Page 1 |
    And I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I expand all fieldsets
    And I click on "Add restriction..." "button"
    And I click on "Wallet payment" "button" in the "Add restriction..." "dialogue"
    When I press "Save and return to course"
    Then I should see "Enter a cost greater than zero."
    And I set the field with xpath "//input[@name='cost']" to "25"
    And I press "Save and return to course"
    And I should see "25 EGP required"
