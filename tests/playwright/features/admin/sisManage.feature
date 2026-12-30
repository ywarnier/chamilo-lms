@admin
Feature: SIS Manage area
  The Student Information System is a core area under /manage. It stays invisible
  unless config/packages/sis.yaml sets enabled: true. These scenarios cover the
  default (disabled) installation: no admin entry and /manage answers as missing.

  Scenario: Administrator does not see Manage while the SIS is disabled
    Given I am a platform administrator
    And I am on "/admin"
    Then I should not see "People management"

  Scenario: Direct /manage URL is not found while the SIS is disabled
    Given I am a platform administrator
    And I am on "/manage"
    Then the response status code should be 404
