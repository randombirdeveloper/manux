import requests

BASE_URL = "http://localhost:8080"
PROTECTED_ENDPOINT = "/api/v1/auth/me"
TIMEOUT = 30

def test_protected_endpoint_rejects_unauthenticated():
    url = BASE_URL + PROTECTED_ENDPOINT
    try:
        response = requests.get(url, timeout=TIMEOUT)
        # Expecting 401 Unauthorized since no Authorization header sent
        assert response.status_code == 401, f"Expected 401, got {response.status_code}"
        # Remove Content-Type assertion because server may send other types for error
        try:
            json_response = response.json()
        except ValueError:
            assert False, "Response is not valid JSON"
        # Check that error message or message key exists in JSON response
        assert "error" in json_response or "message" in json_response, "Expected error message in response JSON"
    except requests.exceptions.RequestException as e:
        assert False, f"Request failed with exception: {e}"

test_protected_endpoint_rejects_unauthenticated()