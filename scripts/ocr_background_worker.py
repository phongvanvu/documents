"""
Background OCR & Scheduler Worker for Documents Management System.
Runs Laravel scheduler (`schedule:run`) and throttled queue worker (`queue:work`)
silently at low CPU priority so pending PDFs across the database are OCR'd
gradually without freezing the Windows host.
"""
import ctypes
import json
import os
import subprocess
import sys
import time
import urllib.error
import urllib.request
from datetime import datetime

# Fix for pythonw where stdout/stderr are None
if sys.stdout is None:
    sys.stdout = open(os.devnull, 'w')
if sys.stderr is None:
    sys.stderr = open(os.devnull, 'w')

PHP_BIN = r'D:\EnvKitData\services\php\8.4.27\php.exe'
PROJECT_DIR = r'D:\WebProjects\documents'
LOG_FILE = os.path.join(PROJECT_DIR, 'storage', 'logs', 'ocr_worker.log')
HEARTBEAT_FILE = os.path.join(PROJECT_DIR, 'storage', 'framework', 'ocr_worker_heartbeat.json')
PAPERLESS_PING_URL = 'http://127.0.0.1:8000'
MAX_LOG_BYTES = 2 * 1024 * 1024

# CREATE_NO_WINDOW (0x08000000) | BELOW_NORMAL_PRIORITY_CLASS (0x00004000)
CREATION_FLAGS = 0x08000000 | 0x00004000
MUTEX_NAME = 'Local\\DocumentsOcrBackgroundWorker'


def acquire_single_instance_mutex():
    kernel32 = ctypes.windll.kernel32
    handle = kernel32.CreateMutexW(None, False, MUTEX_NAME)
    last_error = kernel32.GetLastError()
    # ERROR_ALREADY_EXISTS = 183
    if not handle or last_error == 183:
        return None
    return handle


def log(msg: str) -> None:
    try:
        os.makedirs(os.path.dirname(LOG_FILE), exist_ok=True)
        if os.path.exists(LOG_FILE) and os.path.getsize(LOG_FILE) > MAX_LOG_BYTES:
            backup = LOG_FILE + '.old'
            if os.path.exists(backup):
                os.remove(backup)
            os.replace(LOG_FILE, backup)

        timestamp = time.strftime('%Y-%m-%d %H:%M:%S')
        with open(LOG_FILE, 'a', encoding='utf-8') as f:
            f.write(f'[{timestamp}] {msg}\n')
    except Exception:
        pass


def write_heartbeat(state: str) -> None:
    try:
        os.makedirs(os.path.dirname(HEARTBEAT_FILE), exist_ok=True)
        payload = {
            'pid': os.getpid(),
            'state': state,
            'updated_at': datetime.now().astimezone().isoformat(timespec='seconds'),
        }
        with open(HEARTBEAT_FILE, 'w', encoding='utf-8') as f:
            json.dump(payload, f, ensure_ascii=False, indent=2)
    except Exception:
        pass


def is_paperless_reachable() -> bool:
    try:
        req = urllib.request.Request(PAPERLESS_PING_URL, method='GET')
        with urllib.request.urlopen(req, timeout=2):
            return True
    except urllib.error.HTTPError as err:
        # HTTP 302/401/403 means Paperless webserver is up and responding
        return err.code in (200, 301, 302, 401, 403)
    except Exception:
        return False


def run_artisan(args: list[str], timeout_sec: int) -> None:
    try:
        res = subprocess.run(
            [PHP_BIN, 'artisan', *args],
            cwd=PROJECT_DIR,
            capture_output=True,
            text=True,
            encoding='utf-8',
            errors='replace',
            timeout=timeout_sec,
            creationflags=CREATION_FLAGS,
        )
        out = (res.stdout or '').strip()
        err = (res.stderr or '').strip()
        if out and 'No scheduled commands are ready to run' not in out:
            log(f'artisan {" ".join(args)} -> {out}')
        if res.returncode != 0 and err:
            log(f'artisan {" ".join(args)} error (rc={res.returncode}): {err}')
    except subprocess.TimeoutExpired:
        log(f'artisan {" ".join(args)} timed out after {timeout_sec}s')
    except Exception as exc:
        log(f'artisan {" ".join(args)} exception: {exc}')


def main() -> None:
    mutex = acquire_single_instance_mutex()
    if mutex is None:
        return

    log(f'=== Started OCR Background Worker (PID {os.getpid()}) ===')

    try:
        while True:
            write_heartbeat('running_schedule')
            run_artisan(['schedule:run'], timeout_sec=540)

            if is_paperless_reachable():
                write_heartbeat('running_queue')
                run_artisan(
                    [
                        'queue:work',
                        '--stop-when-empty',
                        '--max-jobs=3',
                        '--max-time=240',
                        '--tries=2',
                        '--timeout=300',
                        '--sleep=3',
                    ],
                    timeout_sec=300,
                )

            write_heartbeat('idle')
            time.sleep(60)
    except KeyboardInterrupt:
        log('Worker stopped by KeyboardInterrupt')
    finally:
        ctypes.windll.kernel32.CloseHandle(mutex)


if __name__ == '__main__':
    main()
