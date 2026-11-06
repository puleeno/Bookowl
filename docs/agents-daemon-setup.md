# Bookowl Agents Daemon Setup (Linux / systemd)

This document describes how to install and run the Bookowl agents service daemon (`bookowl-agents-service`) as a systemd service on Linux. The daemon supervises the PPDVN Lùu chiếu crawler (Python) with auto-restart on crash, memory guard, and structured logging.

## Overview

The Rust service binary (`agents/target/debug/bookowl-agents-service`) runs in the foreground and spawns the Python crawler as a child process. systemd supervises the Rust binary, which in turn supervises the crawler:

```
systemd → bookowl-agents-service (Rust) → ppdvn_luu_chieu.py (Python child)
```

Key features:
- **Auto-restart** on crawler crash (backoff: 10s → 60s)
- **Memory guard**: restarts crawler if RSS exceeds `--mem-limit-mb` (default 1024 MB)
- **Interval**: crawler runs every `--interval-sec` (default 3600s)
- **PID file** + **structured log file** (JSON-style `[ts LEVEL/PID] msg`)
- **crawler.out / crawler.err**: child stdout/stderr redirected to log files (avoids pipe-buffer deadlock)

## Prerequisites

- Linux (systemd)
- Rust toolchain installed (to build the service binary)
- Python 3.9+ venv at `agents/.venv/bin/python` with `requests`, `beautifulsoup4`, `pymysql`
- MySQL database `bookowl` with prefix `bow_` and migration `002_bookowl_ppdvn_crawler` applied
- `bookowl-agents-service` binary built (see Build below)

## 1. Build the Service Binary

```bash
cd /Users/puleeno/Projects/bookowl.org/agents
cargo build -p bookowl-agents-service --release
```

The binary is produced at:

```text
agents/target/release/bookowl-agents-service
```

Use `--release` for production. For testing, `cargo build -p bookowl-agents-service` (debug) is sufficient.

## 2. Prepare the Crawler Environment

Ensure the Python venv is activated and dependencies installed:

```bash
cd /Users/puleeno/Projects/bookowl.org
source agents/.venv/bin/activate
pip install requests beautifulsoup4 pymysql
```

Verify the crawler imports without errors:

```bash
python3 -c "import ast; ast.parse(open('agents/python/crawlers/ppdvn_luu_chieu.py').read()); print('OK')"
```

## 3. Install as a systemd Service

From the project root, run the install command with absolute paths:

```bash
cd /Users/puleeno/Projects/bookowl.org

sudo agents/target/release/bookowl-agents-service install \
  --python /Users/puleeno/Projects/bookowl.org/agents/.venv/bin/python \
  --crawler /Users/puleeno/Projects/bookowl.org/agents/python/crawlers/ppdvn_luu_chieu.py \
  --workdir /Users/puleeno/Projects/bookowl.org \
  --mem-limit-mb 1024 \
  --interval-sec 300
```

This writes `/etc/systemd/system/bookowl-agents.service`:

```ini
[Unit]
Description=Bookowl Agents Service
After=network.target

[Service]
Type=simple
WorkingDirectory=/Users/puleeno/Projects/bookowl.org
ExecStart=/Users/puleeno/Projects/bookowl.org/agents/target/release/bookowl-agents-service run --python /Users/puleeno/Projects/bookowl.org/agents/.venv/bin/python --crawler /Users/puleeno/Projects/bookowl.org/agents/python/crawlers/ppdvn_luu_chieu.py --workdir /Users/puleeno/Projects/bookowl.org --mem-limit-mb 1024 --interval-sec 300
Restart=always
RestartSec=10
MemoryMax=1024M
MemorySwapMax=0
OOMScoreAdjust=900
LimitNOFILE=65535

[Install]
WantedBy=multi-user.target
```

Then reload systemd and start:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now bookowl-agents.service
```

## 4. Manage the Service

| Action | Command |
|--------|---------|
| Start | `sudo systemctl start bookowl-agents.service` |
| Stop | `sudo systemctl stop bookowl-agents.service` |
| Restart | `sudo systemctl restart bookowl-agents.service` |
| Status | `sudo systemctl status bookowl-agents.service` |
| Enable at boot | `sudo systemctl enable bookowl-agents.service` |
| Disable at boot | `sudo systemctl disable bookowl-agents.service` |
| Uninstall | `sudo systemctl stop bookowl-agents.service && sudo systemctl disable bookowl-agents.service && sudo rm /etc/systemd/system/bookowl-agents.service && sudo systemctl daemon-reload` |

Or use the service binary's own status command (reads PID file + log):

```bash
agents/target/release/bookowl-agents-service status
```

## 5. Log Files

| File | Location | Contents |
|------|----------|----------|
| Service log | `agents/service/run/service.log` | Service lifecycle (start/stop, child PID, memory guard, restarts) |
| Crawler stdout | `agents/service/run/crawler.out` | Every `FETCH`, `SAVED`, `RANGE DONE` line (flushed immediately) |
| Crawler stderr | `agents/service/run/crawler.err` | Warnings, errors, tracebacks |
| Daemon stdout | `agents/service/run/daemon.stdout` | Output captured when started via `nohup ... > daemon.stdout` |
| PID file | `agents/service/run/service.pid` | service process PID |

Watch crawler progress live:

```bash
tail -f agents/service/run/crawler.out
```

Watch service lifecycle:

```bash
tail -f agents/service/run/service.log
```

## 6. CLI Reference

```
bookowl-agents-service <COMMAND>

Commands:
  run        Run the service daemon (foreground; supervised by system service manager)
  install    Install as a system service (Linux systemd / macOS launchd / Windows)
  uninstall  Uninstall the system service
  status     Show status of the service (PID + last log tail)
  help       Print this message or the help of the given subcommand(s)
```

`run` options:

| Option | Default | Description |
|--------|---------|-------------|
| `--python` | `.venv/bin/python` | Python venv executable |
| `--crawler` | `python/crawlers/ppdvn_luu_chieu.py` | Crawler script path |
| `--workdir` | `.` | Working directory (project root) |
| `--mem-limit-mb` | `1024` | Max RSS in MB before forced restart |
| `--interval-sec` | `3600` | Seconds between crawl runs |
| `--pid-file` | `agents/service/run/service.pid` | PID file path |
| `--log-file` | `agents/service/run/service.log` | Service log file path |

## 7. Verification

Confirm the service is active:

```bash
sudo systemctl is-active bookowl-agents.service
# → active
```

Confirm the crawler child is running:

```bash
ps aux | grep ppdvn_luu_chieu | grep -v grep
```

Confirm database records are growing:

```bash
php -r "
\$db = new PDO('mysql:host=localhost;port=3306;dbname=bookowl', 'root', 'root');
echo 'Masters: ' . \$db->query('SELECT COUNT(*) FROM bow_product_masters')->fetchColumn() . PHP_EOL;
echo 'Variants: ' . \$db->query('SELECT COUNT(*) FROM bow_product_variants')->fetchColumn() . PHP_EOL;
echo 'Identifiers: ' . \$db->query('SELECT COUNT(*) FROM bow_book_identifiers')->fetchColumn() . PHP_EOL;
"
```

Confirm crawl state:

```bash
php -r "
\$db = new PDO('mysql:host=localhost;port=3306;dbname=bookowl', 'root', 'root');
print_r(\$db->query(\"SELECT * FROM bow_crawl_state WHERE source='ppdvn'\")->fetch(PDO::FETCH_ASSOC));
"
```

## 8. Troubleshooting

### Service not starting

Check journald:

```bash
sudo journalctl -u bookowl-agents.service -n 50 --no-pager
```

Check service log:

```bash
tail -n 50 agents/service/run/service.log
```

### Crawler not making progress

The crawler saves state only after completing a full 6-month date range (all pages). `bow_crawl_state.last_processed_date` will not change mid-range. Check `crawler.out` for per-page `SAVED` lines to confirm work is happening.

### Pipe-buffer deadlock (fixed)

Older versions piped child stdout/stderr without reading, causing the crawler to block once the 16KB pipe buffer filled (0% CPU, ESTABLISHED connection, no progress). Current build redirects child output to `crawler.out`/`crawler.err` files. Rebuild if you see this symptom.

### Memory guard restart

If the crawler RSS exceeds `--mem-limit-mb`, the service kills it and restarts after `RestartSec`. Increase `--mem-limit-mb` if needed for large date ranges.

### Uninstall

```bash
sudo systemctl stop bookowl-agents.service
sudo systemctl disable bookowl-agents.service
sudo rm /etc/systemd/system/bookowl-agents.service
sudo systemctl daemon-reload
```

## 9. Related Files

- `agents/service/src/main.rs` — Rust service source (570 lines)
- `agents/python/crawlers/ppdvn_luu_chieu.py` — Python crawler (852 lines)
- `agents/service/run/` — runtime directory (PID, logs, proxy cache)
- `database/migrations/002_bookowl_ppdvn_crawler.php` — `bow_book_identifiers` + `bow_crawl_state` schema