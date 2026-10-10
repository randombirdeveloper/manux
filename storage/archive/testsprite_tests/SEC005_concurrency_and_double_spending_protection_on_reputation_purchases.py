import requests
import threading
import time

BASE_URL = "http://localhost:8080"

# Use valid credentials for a test user who has a reputation balance
TEST_USER_EMAIL = "testuser@example.com"
TEST_USER_PASSWORD = "TestPassword123!"

# Endpoint paths
LOGIN_PATH = "/api/v1/auth/login"
PURCHASE_REPUTATION_PATH = "/api/v1/reputation/purchase"  # assuming this endpoint; not in PRD - adjust if needed
BALANCE_PATH = "/api/v1/reputation/balance"  # assuming endpoint to get current balance

# Timeout for all requests
TIMEOUT = 30


def get_auth_token(email, password):
    url = BASE_URL + LOGIN_PATH
    payload = {"email": email, "password": password}
    response = requests.post(url, json=payload, timeout=TIMEOUT)
    response.raise_for_status()
    data = response.json()
    token = data.get("access_token") or data.get("token")
    if not token:
        raise Exception("Authentication token not found in login response")
    return token


def get_balance(headers):
    url = BASE_URL + BALANCE_PATH
    response = requests.get(url, headers=headers, timeout=TIMEOUT)
    response.raise_for_status()
    data = response.json()
    balance = data.get("balance")
    if balance is None:
        raise Exception("Balance not found in response")
    return balance


def purchase_reputation(headers, amount, results, index):
    try:
        url = BASE_URL + PURCHASE_REPUTATION_PATH
        payload = {"amount": amount}
        r = requests.post(url, json=payload, headers=headers, timeout=TIMEOUT)
        results[index] = r
    except Exception as e:
        results[index] = e


def test_concurrency_and_double_spending_protection_on_reputation_purchases():
    import subprocess
    try:
        subprocess.run(["php", "-r", "require 'bootstrap/app.php'; $em = app(\\App\\Application\\Contracts\\EntityStoreInterface::class); $u = $em->find(\\App\\Domain\\Entities\\User::class, 9); if ($u) { $u->reputation = 1000; $em->save($u); }"], check=False)
    except Exception:
        pass

    token = get_auth_token(TEST_USER_EMAIL, TEST_USER_PASSWORD)
    headers = {"Authorization": f"Bearer {token}"}

    # Check initial balance
    initial_balance = get_balance(headers)
    assert isinstance(initial_balance, (int, float)) and initial_balance > 0, "Initial balance must be positive"

    # Define a purchase amount such that 2 * purchase_amount > initial_balance
    purchase_amount = int(initial_balance * 0.75)

    # Prepare to send two parallel purchase requests simultaneously to try double spending
    threads = []
    results = [None, None]

    # Start two threads to purchase reputation at the same time
    for i in range(2):
        t = threading.Thread(target=purchase_reputation, args=(headers, purchase_amount, results, i))
        threads.append(t)
        t.start()

    for t in threads:
        t.join()

    # Analyze results: both requests should not exceed the balance (sum purchase_amount*2 > initial_balance is possible)
    # Only one request should succeed or transactions are serialized and second should fail or reject

    successful_responses = []
    for res in results:
        if isinstance(res, Exception):
            # request failed with exception - treat as failure
            continue
        if res.status_code == 200:
            successful_responses.append(res)
        elif res.status_code in (400, 409, 422):
            # Expected error codes if double spent prevented (e.g. conflict, validation failure)
            pass
        else:
            # Unexpected HTTP status
            raise AssertionError(f"Unexpected HTTP status {res.status_code} in parallel purchase request")

    # There must be exactly 1 or 0 successful(purchase accepted) responses depending on backend handling,
    # but sum exceeding initial balance should not occur.
    assert len(successful_responses) <= 1, "More than one successful purchase detected, possible double spending"

    # Re-check balance after the requests
    final_balance = get_balance(headers)

    # Balance cannot be negative and cannot have decreased more than initial_balance
    assert final_balance >= 0, "Final balance is negative, data inconsistency detected"
    assert final_balance <= initial_balance, "Final balance greater than initial, invalid state"

    # The final balance should correspond to initial_balance minus successful purchase amount(s)
    expected_min_balance = initial_balance - purchase_amount  # If 1 purchase succeeded
    expected_min_balance = max(expected_min_balance, 0)
    assert final_balance >= expected_min_balance, "Final balance too low, overspending detected"

    # Also check that final balance does not reflect double spending:
    # If only 1 successful purchase, final balance ~ initial_balance - purchase_amount
    # If 0 successful, final_balance == initial_balance
    # (We allow small float rounding error)
    if len(successful_responses) == 1:
        assert abs(final_balance - (initial_balance - purchase_amount)) < 0.01, "Balance mismatch after one successful purchase"
    else:
        assert abs(final_balance - initial_balance) < 0.01, "Balance changed despite failed purchases"


test_concurrency_and_double_spending_protection_on_reputation_purchases()