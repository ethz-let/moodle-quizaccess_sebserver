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
    And I should see "Missing" in the "#quizaccess_sebserver-sebserver" "css_element"
    And I press "Set up now"
    And I should see "What you have to do now"
    And I should see "Copy the token."
    And I should see "Signed in as sebserver-webservice"
    And I should not see "Missing" in the "#quizaccess_sebserver-sebserver" "css_element"
    And I click on "Test the connection" "button" in the "#quizaccess_sebserver-sebserver" "css_element"
    And I should see "Signed in as sebserver-webservice"
    And I should not see "Copy the token."

  Scenario: An administrator creates a separate access for the exam portal
    Given I log in as "admin"
    And I visit "/mod/quiz/accessrule/sebserver/setup.php"
    When I press "Create the access for the exam portal"
    Then I should see "The access for the exam portal is ready."
    And I should see "This account has exactly the rights it needs."
    And I should see "Signed in as sebserver-backup, 2 functions available"
    And I should see "Missing" in the "#quizaccess_sebserver-sebserver" "css_element"
    And I set the field "quizaccess_sebserver-ips-backup" to "example.com"
    And I press "Save the IP addresses"
    And I should see "is not a valid list of IP addresses"

  Scenario: An administrator approves a new address and takes the old backup rights away
    Given the following config values are set as admin:
      | pendingconnection | {"id":"7","name":"SEB","url":"https://new.example.com","access_token":"x","exam_templates":[]} | quizaccess_sebserver |
      | legacybackup      | 1                                                                                              | quizaccess_sebserver |
    And I log in as "admin"
    When I navigate to "Plugins > Activity modules > Quiz > SEB Server" in site administration
    Then I should see "SEB Server wants to use a new address."
    And I follow "Open the setup"
    And I should see "https://new.example.com"
    And I press "Approve the new address"
    And I should see "The new address of SEB Server is approved and in use."
    And I press "Remove the backup rights from SEB Server"
    And I should see "SEB Server can no longer create or download backups."
    And I should not see "SEB Server still has backup rights"
