Feature: Wake
  In order to wake the database before it is needed
  As the operator
  I need an endpoint that answers without signing in

  Scenario: The API answers once the database does
    When I send a GET request to "/api/wake"
    Then the response status code should be 200
    And the JSON at "status" should equal "ok"
