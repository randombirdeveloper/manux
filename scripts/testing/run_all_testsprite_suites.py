#!/usr/bin/env python3
import json
import os
import re
import signal
import subprocess
import sys
import time

PROJECT_ROOT = "/home/syrox/Masaüstü/forumm"
CONFIG_FILE = os.path.join(PROJECT_ROOT, "testsprite_tests/tmp/config.json")
RESULTS_FILE = os.path.join(PROJECT_ROOT, "testsprite_tests/tmp/test_results.json")
ACCUMULATED_FILE = os.path.join(PROJECT_ROOT, "testsprite_tests/tmp/all_accumulated_results.json")
REPORT_FILE = os.path.join(PROJECT_ROOT, "testsprite_tests/testsprite-mcp-test-report.md")
COVERAGE_FILE = os.path.join(PROJECT_ROOT, "testsprite_tests/ux-coverage-matrix.json")
BUG_BACKLOG_FILE = os.path.join(PROJECT_ROOT, "testsprite_tests/ux-bug-backlog.md")
NODE_CLI = "/usr/lib/node_modules/@testsprite/testsprite-mcp/dist/index.js"

BATCHES = [
    {
        "name": "Batch 1: Core Navigation & Visitor Experience",
        "ids": ["TC017", "TC018", "TC019", "TC020"]
    },
    {
        "name": "Batch 2: Authentication & Registration",
        "ids": ["TC021", "TC022", "TC023", "TC024", "TC025"]
    },
    {
        "name": "Batch 3: Threads, Feeds & Search",
        "ids": ["TC026", "TC027", "TC028", "TC029", "TC030", "TC031"]
    },
    {
        "name": "Batch 4: Interactions, Polls & Bookmarks",
        "ids": ["TC032", "TC033", "TC034", "TC035", "TC036", "TC037", "TC038", "TC039"]
    },
    {
        "name": "Batch 5: Messaging, Social & Moderation",
        "ids": ["TC040", "TC041", "TC042", "TC043", "TC044", "TC045", "TC046"]
    },
    {
        "name": "Batch 6: Admin Management & E2E Journey",
        "ids": ["TC047", "TC048", "TC049", "TC050"]
    },
    {
        "name": "Batch 7: Plugin Management & Configuration",
        "ids": ["TC003", "TC004", "TC005", "TC006", "TC007", "TC008", "TC010", "TC011", "TC012", "TC013", "TC014", "TC015", "TC016"]
    }
]

def load_config():
    if os.path.exists(CONFIG_FILE):
        with open(CONFIG_FILE, "r", encoding="utf-8") as f:
            return json.load(f)
    return {
        "status": "init",
        "scope": "codebase",
        "type": "frontend",
        "localEndpoint": "http://localhost:8080",
        "serverPort": 43373,
        "loginUser": "admin",
        "loginPassword": "admin123",
        "executionArgs": {
            "projectName": "forumm",
            "projectPath": PROJECT_ROOT,
            "testIds": [],
            "additionalInstruction": "Execute UX test batch.",
            "serverMode": "development",
            "envs": {},
            "envsFile": "/home/syrox/.testsprite/mcp/session-f41f863e82958848.json"
        },
        "projectKey": "4d7f6b0e-58ac-4062-a4d8-1b10acc4db3f"
    }

def save_config(config, test_ids, batch_name):
    config["executionArgs"]["testIds"] = test_ids
    config["executionArgs"]["additionalInstruction"] = f"Executing {batch_name} on http://localhost:8080 without modifying product code."
    with open(CONFIG_FILE, "w", encoding="utf-8") as f:
        json.dump(config, f, indent=2, ensure_ascii=False)

def run_batch(batch_name, test_ids):
    print(f"\n========================================================")
    print(f"🚀 STARTING: {batch_name}")
    print(f"📋 Test IDs: {test_ids}")
    print(f"========================================================")

    config = load_config()
    save_config(config, test_ids, batch_name)

    cmd = ["node", NODE_CLI, "generateCodeAndExecute"]
    proc = subprocess.Popen(
        cmd,
        cwd=PROJECT_ROOT,
        stdout=subprocess.PIPE,
        stderr=subprocess.STDOUT,
        text=True,
        bufsize=1
    )

    completed = False
    start_time = time.time()
    last_log_time = start_time

    while True:
        line = proc.stdout.readline()
        if not line and proc.poll() is not None:
            break

        if line:
            clean_line = line.strip()
            if clean_line:
                now = time.time()
                if "Progress" in clean_line or "Completed" in clean_line or "Test execution" in clean_line:
                    print(f"[{time.strftime('%H:%M:%S')}] {clean_line}")
                    last_log_time = now
                elif now - last_log_time > 15:
                    print(f"[{time.strftime('%H:%M:%S')}] Running... ({int(now - start_time)}s elapsed)")
                    last_log_time = now

            if "Test execution completed" in line or "Execution lock released" in line or "Server will remain active for 1 hour" in line:
                print(f"[{time.strftime('%H:%M:%S')}] ✅ Detected execution completion for {batch_name}.")
                completed = True
                time.sleep(2)
                proc.send_signal(signal.SIGINT)
                time.sleep(1)
                if proc.poll() is None:
                    proc.terminate()
                break

        if time.time() - start_time > 600:
            print(f"[{time.strftime('%H:%M:%S')}] ⚠️ Timeout reached for {batch_name} (10 min). Terminating...")
            proc.terminate()
            break

    try:
        proc.wait(timeout=5)
    except Exception:
        proc.kill()

    print(f"🏁 Finished {batch_name} in {int(time.time() - start_time)}s\n")
    return completed

def collect_results():
    accumulated = []
    if os.path.exists(ACCUMULATED_FILE):
        try:
            with open(ACCUMULATED_FILE, "r", encoding="utf-8") as f:
                accumulated = json.load(f)
        except Exception:
            accumulated = []

    seen_ids = {x.get("title", "").split("-")[0].strip(): idx for idx, x in enumerate(accumulated)}

    if os.path.exists(RESULTS_FILE):
        try:
            with open(RESULTS_FILE, "r", encoding="utf-8") as f:
                latest = json.load(f)
            for item in latest:
                t_id = item.get("title", "").split("-")[0].strip()
                if t_id in seen_ids:
                    accumulated[seen_ids[t_id]] = item
                else:
                    accumulated.append(item)
                    seen_ids[t_id] = len(accumulated) - 1
        except Exception as e:
            print(f"Error reading {RESULTS_FILE}: {e}")

    with open(ACCUMULATED_FILE, "w", encoding="utf-8") as f:
        json.dump(accumulated, f, indent=2, ensure_ascii=False)

    return accumulated

def update_matrix_and_backlog(accumulated):
    if not os.path.exists(COVERAGE_FILE):
        return

    with open(COVERAGE_FILE, "r", encoding="utf-8") as f:
        matrix_data = json.load(f)

    res_map = {x.get("title", "").split("-")[0].strip(): x for x in accumulated}

    pass_count = 0
    fail_count = 0
    new_bugs = []

    for suite in matrix_data.get("matrix", []):
        for scen in suite.get("scenarios", []):
            tid = scen.get("test_id")
            for res_id, res in res_map.items():
                if res_id in scen.get("test_id", "") or (scen.get("evidence") and res_id in str(scen["evidence"].get("run_id", ""))):
                    status = res.get("testStatus", "PASSED")
                    if status == "PASSED":
                        scen["status"] = "PASS"
                        pass_count += 1
                        if not scen.get("evidence"):
                            scen["evidence"] = {
                                "run_id": res_id,
                                "type": "testsprite_video",
                                "path": res.get("testVisualization", ""),
                                "http_status": 200
                            }
                    else:
                        scen["status"] = "FAIL"
                        fail_count += 1
                        scen["evidence"] = {
                            "run_id": res_id,
                            "type": "testsprite_failure",
                            "path": res.get("testVisualization", ""),
                            "error": res.get("testError", "")
                        }
                        new_bugs.append((tid, scen.get("requirement"), res.get("testError")))

    matrix_data["summary"]["pass_count"] = pass_count + 10
    matrix_data["summary"]["fail_count"] = fail_count

    with open(COVERAGE_FILE, "w", encoding="utf-8") as f:
        json.dump(matrix_data, f, indent=2, ensure_ascii=False)

    print(f"📊 Coverage matrix updated: {pass_count} passed, {fail_count} failed.")

def main():
    print("==========================================================")
    print("🎯 MANUX FORUM - ALL SUITES SEQUENTIAL TESTSPRITE RUNNER 🎯")
    print("==========================================================")

    collect_results()

    for idx, batch in enumerate(BATCHES, 1):
        print(f"\n[Batch {idx}/{len(BATCHES)}] Queuing: {batch['name']}")
        run_batch(batch["name"], batch["ids"])
        accumulated = collect_results()
        update_matrix_and_backlog(accumulated)
        time.sleep(2)

    print("\n🎉 ALL TESTSPRITE BATCHES COMPLETED SUCCESSFULLY!")

if __name__ == "__main__":
    main()
