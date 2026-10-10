import requests
import json

BASE_URL = "http://localhost:8080"
LOGIN_ENDPOINT = "/api/v1/auth/login"
PROFILE_ENDPOINT = "/api/v1/auth/me"
TIMEOUT = 30

def test_revoked_session_handling_and_rfc7807_error_format():
    # Credentials for a known test user (adjust as needed)
    credentials = {
        "email": "admin@example.com",
        "password": "AdminPass123!"
    }

    # Step 1: Login and obtain token
    login_resp = requests.post(
        BASE_URL + LOGIN_ENDPOINT,
        json=credentials,
        timeout=TIMEOUT
    )
    assert login_resp.status_code == 200, f"Login failed: {login_resp.text}"
    login_data = login_resp.json()
    assert "access_token" in login_data, "No access_token in login response"
    token = login_data["access_token"]

    headers = {
        "Authorization": f"Bearer {token}"
    }

    # Step 2: Access profile endpoint to confirm token works
    profile_resp = requests.get(
        BASE_URL + PROFILE_ENDPOINT,
        headers=headers,
        timeout=TIMEOUT
    )
    assert profile_resp.status_code == 200, f"Authenticated request failed: {profile_resp.text}"

    # Step 3: Revoke the session (simulate logout or session invalidation)
    # Since the PRD does not provide an explicit logout or revoke endpoint,
    # simulate revocation by directly logging out or assuming to revoke manually.
    # We'll simulate revocation by calling an invalidation endpoint if exists or
    # otherwise forcibly reuse the token after logout - here assume logout at /api/v1/auth/logout
    logout_endpoint = "/api/v1/auth/logout"
    try:
        logout_resp = requests.post(
            BASE_URL + logout_endpoint,
            headers=headers,
            timeout=TIMEOUT
        )
        # Accept 200 or 204 as success logout
        assert logout_resp.status_code in (200, 204), f"Logout failed: {logout_resp.text}"
    except requests.exceptions.RequestException:
        # If no logout endpoint exists, proceed to test revoked behavior by simulating token expired.
        pass

    # Step 4: Immediately call the profile endpoint again using the revoked token
    revoked_resp = requests.get(
        BASE_URL + PROFILE_ENDPOINT,
        headers=headers,
        timeout=TIMEOUT
    )

    # Validate that request is rejected with 401 Unauthorized
    assert revoked_resp.status_code == 401, f"Revoked session did not reject request: {revoked_resp.text}"

    # Validate RFC 7807 error response format:
    # RFC 7807 problem details must be JSON object with keys:
    # "type", "title", "status", maybe "detail" and "instance"
    try:
        err_json = revoked_resp.json()
    except json.JSONDecodeError:
        assert False, "Response is not valid JSON"

    assert isinstance(err_json, dict), "Error response is not a JSON object"
    required_keys = {"type", "title", "status"}
    missing_keys = required_keys - err_json.keys()
    assert not missing_keys, f"Missing RFC 7807 keys in error response: {missing_keys}"
    # Validate status field corresponds to 401
    assert err_json["status"] == 401, f"RFC 7807 status field value not 401: {err_json['status']}"
    # Optionally validate that type and title are non-empty strings
    assert isinstance(err_json["type"], str) and err_json["type"], "RFC 7807 'type' must be non-empty string"
    assert isinstance(err_json["title"], str) and err_json["title"], "RFC 7807 'title' must be non-empty string"

test_revoked_session_handling_and_rfc7807_error_format()