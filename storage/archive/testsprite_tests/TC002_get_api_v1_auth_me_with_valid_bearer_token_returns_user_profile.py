import requests

BASE_URL = "http://localhost:8080"
ADMIN_EMAIL = "admin@forum.local"
ADMIN_PASSWORD = "admin123"
TIMEOUT = 30

def test_get_api_v1_auth_me_with_valid_bearer_token_returns_user_profile():
    login_url = f"{BASE_URL}/api/v1/auth/login"
    auth_me_url = f"{BASE_URL}/api/v1/auth/me"
    
    # Step 1: Obtain Bearer token by logging in
    login_payload = {
        "email": ADMIN_EMAIL,
        "password": ADMIN_PASSWORD
    }
    try:
        login_response = requests.post(login_url, json=login_payload, timeout=TIMEOUT)
        login_response.raise_for_status()
    except requests.RequestException as e:
        assert False, f"Login request failed: {e}"
    
    login_json = login_response.json()
    assert "access_token" in login_json and isinstance(login_json["access_token"], str) and login_json["access_token"], "No access_token in login response"
    token = login_json["access_token"]

    # Step 2: Use token to get authenticated user profile
    headers = {
        "Authorization": f"Bearer {token}"
    }
    try:
        auth_me_response = requests.get(auth_me_url, headers=headers, timeout=TIMEOUT)
        auth_me_response.raise_for_status()
    except requests.RequestException as e:
        assert False, f"GET /api/v1/auth/me request failed: {e}"
    
    # Verify status code 200
    assert auth_me_response.status_code == 200, f"Expected status code 200, got {auth_me_response.status_code}"

    # Verify response JSON content contains id, username, email keys
    profile = auth_me_response.json()
    assert isinstance(profile, dict), "Response JSON is not an object"
    for key in ["id", "username", "email"]:
        assert key in profile, f"'{key}' not found in profile response"

test_get_api_v1_auth_me_with_valid_bearer_token_returns_user_profile()