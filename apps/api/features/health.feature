Feature: Health
  In order to know whether the API is running
  As the operator
  I need an endpoint that answers without signing in

  Scenario: The API reports that it is up
    When I send a GET request to "/api/health"
    Then the response status code should be 200
    And the JSON at "status" should equal "ok"
