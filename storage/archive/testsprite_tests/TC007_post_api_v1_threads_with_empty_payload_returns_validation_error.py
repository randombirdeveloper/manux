import requests

BASE_URL = "http://localhost:8080"
ADMIN_EMAIL = "admin@forum.local"
ADMIN_PASSWORD = "admin123"
TIMEOUT = 30

def test_post_api_v1_threads_with_empty_payload_returns_validation_error():
    # Step 1: Authenticate as admin to obtain bearer token
    login_url = f"{BASE_URL}/api/v1/auth/login"
    login_payload = {
        "email": ADMIN_EMAIL,
        "password": ADMIN_PASSWORD
    }
    try:
        login_resp = requests.post(login_url, json=login_payload, timeout=TIMEOUT)
        login_resp.raise_for_status()
    except requests.RequestException as e:
        assert False, f"Admin login failed: {e}"
    token = login_resp.json().get("access_token")
    assert token and isinstance(token, str), "No access_token received on login"

    headers = {
        "Authorization": f"Bearer {token}",
        "Content-Type": "application/json",
        "Accept": "application/json"
    }

    # Step 2: POST empty JSON payload to /api/v1/threads
    threads_url = f"{BASE_URL}/api/v1/threads"
    try:
        resp = requests.post(threads_url, json={}, headers=headers, timeout=TIMEOUT)
    except requests.RequestException as e:
        assert False, f"Request to create thread with empty payload failed: {e}"

    # Step 3: Validate that response status code is 400 or 422
    assert resp.status_code in (400, 422), f"Expected HTTP 400 or 422 but got {resp.status_code}"

    # Step 4: Validate that response body contains structured validation error
    try:
        body = resp.json()
    except ValueError:
        assert False, "Response is not a valid JSON"
    
    # Common validation error keys might be 'errors', 'message', or 'detail'
    assert (
        isinstance(body, dict) and (
            "errors" in body or "message" in body or "detail" in body
        )
    ), f"Response JSON does not contain expected validation error keys: {body}"

test_post_api_v1_threads_with_empty_payload_returns_validation_error()