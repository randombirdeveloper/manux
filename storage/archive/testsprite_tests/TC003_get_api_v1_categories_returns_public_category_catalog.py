import requests

BASE_URL = "http://localhost:8080"

def test_get_api_v1_categories_returns_public_category_catalog():
    url = f"{BASE_URL}/api/v1/categories"
    headers = {
        "Accept": "application/json"
    }
    try:
        response = requests.get(url, headers=headers, timeout=30)
        assert response.status_code == 200, f"Expected HTTP 200, got {response.status_code}"
        data = response.json()
        assert isinstance(data, dict), "Response body should be a dict with category data"
        assert "data" in data, "Response JSON should contain 'data' field with category list"
        categories_field = data["data"]
        if isinstance(categories_field, dict) and "categories" in categories_field:
            categories = categories_field["categories"]
        else:
            categories = categories_field
        assert isinstance(categories, list), "'data' or 'data.categories' field should be a list of categories"
        for category in categories:
            assert isinstance(category, dict), "Each category should be a dict"
            # Check required keys
            assert "id" in category, "Category missing 'id' field"
            assert "name" in category, "Category missing 'name' field"
            assert "slug" in category, "Category missing 'slug' field"
            # Optional: check that these fields have valid types
            assert isinstance(category["id"], int) or isinstance(category["id"], str), "'id' should be int or str"
            assert isinstance(category["name"], str), "'name' should be a string"
            assert isinstance(category["slug"], str), "'slug' should be a string"
    except requests.RequestException as e:
        assert False, f"Request failed: {e}"
    except ValueError:
        assert False, "Response body is not valid JSON"

test_get_api_v1_categories_returns_public_category_catalog()
