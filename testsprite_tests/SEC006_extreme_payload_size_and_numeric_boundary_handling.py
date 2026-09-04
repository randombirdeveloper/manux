import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

# Use valid login credentials for authentication, adjust as needed
ADMIN_EMAIL = "admin@example.com"
ADMIN_PASSWORD = "adminpassword"


def test_extreme_payload_size_and_numeric_boundary_handling():
    """
    Verify that oversized string payloads >10000 characters and extreme numeric boundaries like negative IDs and
    max safe integers are rejected with 422 or 404 and do not cause 500 internal server errors.
    """
    session = requests.Session()

    # Authenticate to get access token
    auth_payload = {"email": ADMIN_EMAIL, "password": ADMIN_PASSWORD}
    auth_resp = session.post(f"{BASE_URL}/api/v1/auth/login", json=auth_payload, timeout=TIMEOUT)
    assert auth_resp.status_code == 200, f"Failed to authenticate, status {auth_resp.status_code}"
    auth_data = auth_resp.json()
    token = auth_data.get("access_token")
    assert token and isinstance(token, str), "Access token missing or invalid"

    headers = {
        "Content-Type": "application/json",
        "Authorization": f"Bearer {token}"
    }

    # Test oversized string payload for creating a thread
    oversized_title = "A" * 10001
    oversized_content = "B" * 15000

    # Provide a valid category id by fetching categories or use 1 as a common default
    try:
        resp_categories = session.get(f"{BASE_URL}/api/v1/categories", timeout=TIMEOUT)
        resp_categories.raise_for_status()
        categories = resp_categories.json()
        if categories and isinstance(categories, list) and len(categories) > 0:
            category_id = categories[0].get("id") or 1
        else:
            category_id = 1
    except Exception:
        category_id = 1  # fallback to 1 if any error occurs

    payload_oversized = {
        "category": category_id,
        "title": oversized_title,
        "content": oversized_content
    }

    resp_oversized = session.post(f"{BASE_URL}/api/v1/threads", json=payload_oversized, headers=headers, timeout=TIMEOUT)
    assert resp_oversized.status_code in (422, 400, 404), \
        f"Expected 422 or 404 or 400 for oversized payload, got {resp_oversized.status_code}"
    # Ensure no 500 internal server error
    assert resp_oversized.status_code != 500, "Server error 500 returned on oversized payload"

    # Test numeric boundary for thread retrieval with negative ID (should 404)
    negative_id = -1
    resp_neg = session.get(f"{BASE_URL}/api/v1/threads/{negative_id}", timeout=TIMEOUT)
    assert resp_neg.status_code in (404, 422), f"Expected 404 or 422 for negative ID thread fetch, got {resp_neg.status_code}"
    assert resp_neg.status_code != 500, "Server error 500 returned on negative ID thread fetch"

    # Test numeric boundary for thread retrieval with extremely large safe integer (max safe JS integer)
    max_safe_integer = 9007199254740991
    resp_max = session.get(f"{BASE_URL}/api/v1/threads/{max_safe_integer}", timeout=TIMEOUT)
    assert resp_max.status_code in (404, 422), f"Expected 404 or 422 for max safe integer ID thread fetch, got {resp_max.status_code}"
    assert resp_max.status_code != 500, "Server error 500 returned on max safe integer ID thread fetch"



test_extreme_payload_size_and_numeric_boundary_handling()