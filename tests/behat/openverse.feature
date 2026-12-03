@repository @repository_openverse @_file_upload @javascript
Feature: Openverse images in the file picker
  In order to use openly licensed images and credit them
  As a teacher
  I need to search Openverse from the file picker and keep each image's licence and creator

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Hana      | Okafor   | teacher1@example.com |
    And the Openverse API is faked

  Scenario: Search, pick an image, and keep its licence and creator
    Given I log in as "teacher1"
    And I follow "Private files" in the user menu
    And I click on "Add..." "button" in the "Files" "form_row"
    And I select "Openverse" repository in file picker
    And I should see "not endorsed or certified by Openverse"
    And I set the field "Search for" to "volcano"
    And I press "Submit"
    And I should see "Lava field, Hawaii" "file" in repository content area
    And I should not see "Krakatoa"
    When I click on "Lava field, Hawaii" "file" in repository content area
    Then the open file dialogue shows author "Ana Kealoha" and licence "Creative Commons - ShareAlike 4.0 International"
    And I press "Select this file"
    And I press "Save changes"
    And I follow "Private files" in the user menu
    And I click on "Lava field, Hawaii.png" "link" in the "Files" "form_row"
    And the open file dialogue shows author "Ana Kealoha" and licence "Creative Commons - ShareAlike 4.0 International"

  Scenario: An older Creative Commons licence stays with the credit
    Given I log in as "teacher1"
    And I follow "Private files" in the user menu
    And I click on "Add..." "button" in the "Files" "form_row"
    And I select "Openverse" repository in file picker
    And I set the field "Search for" to "volcano"
    And I press "Submit"
    When I click on "Chaparrastique Volcano Eruption Captured by Satellite" "file" in repository content area
    Then the open file dialogue shows author "NASA Goddard Photo and Video (CC BY 2.0)" and licence "Licence not specified"

  Scenario: Too many requests says so
    Given I log in as "teacher1"
    And I follow "Private files" in the user menu
    And I click on "Add..." "button" in the "Files" "form_row"
    And I select "Openverse" repository in file picker
    And I set the field "Search for" to "ratelimit"
    And I press "Submit"
    Then I should see "Openverse has had too many requests from this site for now"
