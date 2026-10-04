import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

def test_get_api_v1_threads_returns_public_discussion_list():
    url = f"{BASE_URL}/api/v1/threads"
    headers = {
        "Accept": "application/json"
    }
    try:
        response = requests.get(url, headers=headers, timeout=TIMEOUT)
        response.raise_for_status()
    except requests.RequestException as e:
        assert False, f"Request to {url} failed: {e}"

    assert response.status_code == 200, f"Expected HTTP 200, got {response.status_code}"

    try:
        json_data = response.json()
    except ValueError:
        assert False, "Response is not valid JSON"

    # Validate paginated response structure and thread records
    # Expected JSON structure can typically have keys like: data, meta, links, etc.
    # Check top-level keys that commonly exist in paginated APIs
    assert isinstance(json_data, dict), "Response JSON root is not an object"

    # Common pagination keys
    for key in ["data", "meta"]:
        assert key in json_data, f"Missing key '{key}' in JSON response"

    # Validate "data" is a list (array of threads)
    threads = json_data.get("data")
    assert isinstance(threads, list), "'data' should be a list of threads"

    # If there are threads, validate each thread has expected keys
    if threads:
        expected_thread_keys = {"id", "title", "content", "created_at", "category_id"}
        for thread in threads:
            assert isinstance(thread, dict), "Each thread item should be a JSON object"
            missing_keys = expected_thread_keys - thread.keys()
            assert not missing_keys, f"Thread object missing keys: {missing_keys}"

    # Validate meta contains pagination info (like current_page, total, per_page, etc.)
    meta = json_data.get("meta")
    required_meta_keys = {"current_page", "per_page", "total", "last_page"}
    for key in required_meta_keys:
        assert key in meta, f"Pagination meta missing key: {key}"

test_get_api_v1_threads_returns_public_discussion_list()