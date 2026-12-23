@javascript @mod_quiz @quizaccess @quizaccess_sebserver
Feature: First-time setup
  In order to connect SEB Server
  As an administrator
  I need to prepare the web service access

  Scenario: An administrator completes the setup from the plugin settings
    Given I log in as "admin"
    When I navigate to "Plugins > Activity modules > Quiz > SEB Server" in site administration
    Then I should see "SEB Server is not connected yet."
    And I follow "Open the setup"
    And I should see "Missing"
    And I press "Set up now"
    And I should see "What you have to do now"
    And I should see "Copy the token."
    And I should see "Signed in as sebserver-webservice"
    And I should not see "Missing"
    And I press "Test the connection"
    And I should see "Signed in as sebserver-webservice"
    And I should not see "Copy the token."
