import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30


def test_non_existent_api_route_returns_structured_404_json_error():
    url = f"{BASE_URL}/api/v1/nonexistentendpoint"
    try:
        response = requests.get(url, timeout=TIMEOUT)
    except requests.RequestException as e:
        assert False, f"Request to non-existent endpoint failed: {e}"

    assert response.status_code == 404, f"Expected status code 404, got {response.status_code}"

    content_type = response.headers.get("Content-Type", "")
    assert "application/problem+json" in content_type or "application/json" in content_type, (
        f"Expected Content-Type to include 'application/problem+json' or 'application/json', got '{content_type}'"
    )

    try:
        data = response.json()
    except ValueError:
        assert False, "Response is not valid JSON"

    # RFC 7807 common fields: type, title, status, detail
    assert isinstance(data, dict), "Response JSON is not an object"
    expected_fields = {"type", "title", "status", "detail"}
    missing_fields = expected_fields - data.keys()
    assert not missing_fields, f"Response JSON missing fields: {missing_fields}"

    assert data["status"] == 404, f"Expected status field in JSON to be 404, got {data['status']}"
    assert isinstance(data["type"], str) and data["type"], "Field 'type' must be a non-empty string"
    assert isinstance(data["title"], str) and data["title"], "Field 'title' must be a non-empty string"
    assert isinstance(data["detail"], str) and data["detail"], "Field 'detail' must be a non-empty string"


test_non_existent_api_route_returns_structured_404_json_error()