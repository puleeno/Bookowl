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

## 2. Prepare the Rust Daemon `.env` (separate from root .env)

The Rust daemon uses its **own** `.env` file at `agents/service/.env`, separate from the root project `.env`. This keeps daemon-specific settings (DB connection, notification credentials, crawler interval) isolated.

Copy the example and fill in your values:

```bash
cd /Users/puleeno/Projects/bookowl.org
cp agents/service/.env.example agents/service/.env
# Edit agents/service/.env with your Slack webhook, Telegram bot token, DB credentials, etc.
```

Key settings in `agents/service/.env`:

| Variable | Description | Example |
|----------|-------------|---------|
| `AGENT_DB_TYPE` | Database driver: `mysql` or `postgres` | `mysql` |
| `AGENT_DB_HOST` | Database host | `localhost` |
| `AGENT_DB_PORT` | Database port | `3306` (mysql) / `5432` (postgres) |
| `AGENT_DB_NAME` | Database name | `bookowl` |
| `AGENT_DB_USER` | Database user | `root` / `prestoworld` |
| `AGENT_DB_PASSWORD` | Database password | `root` / `prestoworld` |
| `AGENT_DB_PREFIX` | Table prefix | `bow_` |
| `AGENT_CRAWLER_SOURCE` | Crawler source name | `ppdvn` |
| `AGENT_CRAWLER_SOURCE_TYPE` | Source type | `luu_chieu` |
| `AGENT_CRAWLER_START_DATE` | First crawl date | `2005-07-09` |
| `AGENT_CRAWLER_INTERVAL_SEC` | Seconds between crawl runs | `300` |
| `AGENT_CRAWLER_MEM_LIMIT_MB` | Memory guard limit (MB) | `1024` |
| `AGENT_SLACK_WEBHOOK_URL` | Slack Incoming Webhook URL | `https://hooks.slack.com/...` |
| `AGENT_SLACK_CHANNEL` | Slack channel (optional) | `#alerts` |
| `AGENT_TELEGRAM_BOT_TOKEN` | Telegram bot token | `123:ABC...` |
| `AGENT_TELEGRAM_CHAT_ID` | Telegram chat id | `123456789` |

**Note:** Zalo OA is not supported (discontinued 2023-06-20).

## 3. Install as a systemd Service

From the project root, run the install command with absolute paths:

```bash
cd /Users/puleeno/Projects/bookowl.org

sudo agents/target/release/bookowl-agents-service install \
  --env-file /Users/puleeno/Projects/bookowl.org/agents/service/.env \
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
ExecStart=/Users/puleeno/Projects/bookowl.org/agents/target/release/bookowl-agents-service run --env-file /Users/puleeno/Projects/bookowl.org/agents/service/.env --python /Users/puleeno/Projects/bookowl.org/agents/.venv/bin/python --crawler /Users/puleeno/Projects/bookowl.org/agents/python/crawlers/ppdvn_luu_chieu.py --workdir /Users/puleeno/Projects/bookowl.org --mem-limit-mb 1024 --interval-sec 300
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
| `--env-file` | `agents/service/.env` | Path to daemon .env configuration file |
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
- `agents/service/.env.example` — Rust daemon env template
- `agents/service/.env` — Rust daemon env (create from example, **do not commit**)
- `agents/python/crawlers/ppdvn_luu_chieu.py` — Python crawler (852 lines)
- `agents/service/run/` — runtime directory (PID, logs, proxy cache)
- `database/migrations/002_bookowl_ppdvn_crawler.php` — `bow_book_identifiers` + `bow_crawl_state` schema