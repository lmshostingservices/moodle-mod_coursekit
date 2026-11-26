@mod @mod_coursekit
Feature: Teachers add Course Kit content blocks that learners can read
  In order to give every course consistent, well designed content
  As a teacher
  I need to add Course Kit blocks from the library or from scratch

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "courses" exist:
      | fullname           | shortname | format |
      | Coxswain essentials | CX1       | topics |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | CX1    | editingteacher |
      | student1 | CX1    | student        |

  Scenario: A blank block shows its own content on the course page
    Given the following "activities" exist:
      | activity  | course | name          | intro | templateid | mode | display |
      | coursekit | CX1    | Welcome block | x     | 0          | 1    | 0       |
    And I am on the "Welcome block" "coursekit activity editing" page logged in as teacher1
    And I set the following fields to these values:
      | Content | <p>Welcome aboard {coursefullname}</p> |
    And I press "Save and return to course"
    When I am on the "Coxswain essentials" course page logged in as student1
    Then I should see "Welcome aboard Coxswain essentials"
    And I should not see "{coursefullname}"

  Scenario: A block on its own page is opened from the course page
    Given the following "activities" exist:
      | activity  | course | name             | templateid | mode | display |
      | coursekit | CX1    | Assessment guide | 0          | 1    | 1       |
    When I am on the "Assessment guide" "coursekit activity" page logged in as student1
    Then I should see "Assessment guide"

  @javascript
  Scenario: A teacher picks a library template and keeps it linked
    Given I log in as "teacher1"
    And I add a coursekit activity to course "Coxswain essentials" section "1"
    And I set the field "Name" to "Course outline block"
    And I click on "//div[@data-coursekit-pickercard][.//strong[normalize-space()='Course outline']]//label" "xpath_element"
    And I press "Save and return to course"
    When I am on the "Coxswain essentials" course page logged in as student1
    Then I should see "CX1" in the ".mod-coursekit" "css_element"
    And I should not see "{courseshortname}"
