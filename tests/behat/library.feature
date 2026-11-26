@mod @mod_coursekit
Feature: Managers look after the Course Kit template library
  In order to keep course content consistent across the site
  As a manager
  I need a template library that only the right people can change

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname            | shortname |
      | Coxswain essentials | CX1       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | CX1    | editingteacher |

  Scenario: The starter templates are in the library after install
    Given I log in as "admin"
    When I visit "/mod/coursekit/admin.php?tab=templates"
    Then I should see "Course outline"
    And I should see "Course introduction"
    And I should see "Getting started"
    And I should see "Assessment instructions"
    And I should see "Weekly overview"
