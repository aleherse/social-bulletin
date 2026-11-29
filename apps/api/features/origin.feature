Feature: Origin verification
  In order to keep the API reachable only through CloudFront
  As the operator
  I need requests that skip CloudFront to be refused

  Scenario: A request without the origin secret is refused
    Given the API requires the origin secret "s3cret-from-cloudfront"
    When I send a GET request to "/api/categories"
    Then the response status code should be 403
    And the response content type should be "application/vnd.api+json"
    And the JSON at "errors[0].status" should equal "403"

  Scenario: A request with the wrong origin secret is refused
    Given the API requires the origin secret "s3cret-from-cloudfront"
    And the request carries the origin secret "guessed"
    When I send a GET request to "/api/categories"
    Then the response status code should be 403

  Scenario: A request with the origin secret reaches the application
    Given the API requires the origin secret "s3cret-from-cloudfront"
    And the request carries the origin secret "s3cret-from-cloudfront"
    When I send a GET request to "/api/categories"
    Then the response status code should be 401

  Scenario: Without a configured secret no request is refused
    When I send a GET request to "/api/categories"
    Then the response status code should be 401
