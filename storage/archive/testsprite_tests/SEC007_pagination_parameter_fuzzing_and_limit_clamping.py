import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

def test_pagination_parameter_fuzzing_and_limit_clamping():
    url = f"{BASE_URL}/api/v1/threads"
    test_params = [
        {"limit": -10},
        {"limit": 100000},
        {"limit": "NaN"},
        {"limit": None},
        {"limit": "abc"},
        {"limit": 0},
        {"limit": 1},
        {"limit": 50}
    ]

    for params in test_params:
        try:
            response = requests.get(url, params=params, timeout=TIMEOUT)
        except requests.RequestException as e:
            assert False, f"Request failed with exception: {e}"

        assert response.status_code == 200, f"Expected 200 OK but got {response.status_code} for params={params}"

        try:
            data = response.json()
        except ValueError:
            assert False, "Response is not valid JSON"

        # Validate pagination limit clamping and safe handling:
        # The response should not contain excessive results that risk memory exhaustion.
        # Check that response data is a list and its length is reasonable (<= 100 by common practical limit)
        assert isinstance(data, dict), "Expected JSON response to be a dictionary"
        assert "data" in data or "threads" in data or isinstance(data.get("data", data.get("threads", None)), list), (
            "Response should contain a list of threads under key 'data' or 'threads'"
        )
        threads_list = data.get("data") or data.get("threads") or []
        assert isinstance(threads_list, list), "Threads list is not a list"

        # If limit param is invalid or huge, the backend should clamp to a max sensible value (e.g., <= 100)
        # So number of threads returned should not be unreasonable
        assert len(threads_list) <= 100, f"Returned too many threads: {len(threads_list)} for params={params}"

test_pagination_parameter_fuzzing_and_limit_clamping()