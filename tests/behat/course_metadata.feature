@oercourseinfo @oercourseinfo_tugraz
Feature: Course metadata from TUGRAZonline is used for open educational resources
  In order to release files with correct course information
  As a teacher
  I need to see the metadata of the TUGRAZonline courses linked to my course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following config values are set as admin:
      | metadataaggregator | tugraz | local_oer |

  Scenario: The metadata of the Moodle course is used when no TUGRAZonline course is linked
    When I am on the "Course 1" "oercourseinfo_tugraz > Fixture" page logged in as "teacher1"
    Then I should see "Course: moodlecourse-"
    And the "value" attribute of "[name^='coursename_moodlecourse']" "css_element" should contain "Course 1"

  Scenario: Courses that are not linked anymore are removed
    Given the following "local_oer > external courses" exist:
      | course | coursecode | coursename  | subplugin |
      | C1     | MAT123     | Mathematics | tugraz    |
    When I am on the "Course 1" "oercourseinfo_tugraz > Fixture" page logged in as "teacher1"
    Then I should see "Course: moodlecourse-"
    And I should not see "MAT123"

  Scenario: Edited courses that are not linked anymore are marked as deleted
    Given the following "local_oer > external courses" exist:
      | course | coursecode | coursename  | coursename_edited | subplugin |
      | C1     | MAT123     | Mathematics | 1                 | tugraz    |
    When I am on the "Course 1" "oercourseinfo_tugraz > Fixture" page logged in as "teacher1"
    Then I should see "Course: MAT123 (Deleted)"

  @javascript @accessibility
  Scenario: The form is accessible
    When I am on the "Course 1" "oercourseinfo_tugraz > Fixture" page logged in as "teacher1"
    And I expand all fieldsets
    Then the page should meet accessibility standards

  Scenario: Users have to be logged in
    When I am on the "Course 1" "oercourseinfo_tugraz > Fixture" page
    Then the url should match "/login/index.php"
