import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

def test_get_api_v2_version_returns_system_release_metadata():
    url = f"{BASE_URL}/api/v2/version"
    headers = {
        "Accept": "application/json"
    }
    try:
        response = requests.get(url, headers=headers, timeout=TIMEOUT)
        response.raise_for_status()
    except requests.RequestException as e:
        assert False, f"HTTP request failed: {e}"
    
    assert response.status_code == 200, f"Expected status code 200 but got {response.status_code}"
    
    try:
        json_data = response.json()
    except ValueError:
        assert False, "Response is not valid JSON"
    
    # Validate expected keys in the JSON response based on PRD metadata structure
    # Example keys: 'project', 'date', 'prepared_by' inside some container, here we assume top-level or under version info
    # We'll check if keys containing version information and system metadata are present
    # Since the exact response schema is not given, check for some typical keys
    
    # The PRD states the API returns framework version information, so we expect some structured metadata.
    # Check basic structure is a dict and contains keys related to version or system info
    
    assert isinstance(json_data, dict), "Response JSON should be an object"
    
    # The description states it returns framework version information.
    # Checking for keys that likely reflect 'version' and 'system' metadata:
    # We check at least that 'version' key or 'framework' or 'meta' exist in the response.
    
    keys = json_data.keys()
    assert any(k.lower() in ['version', 'meta', 'framework', 'system'] for k in keys), "Response JSON missing expected version/system metadata keys"

test_get_api_v2_version_returns_system_release_metadata()