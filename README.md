# String Replacer (WordPress plugin)

Search for a string across your WordPress install and replace it safely with backups and logging.

## Features

- Adds a Tools → String Replacer screen for search and selective/bulk replace.
- Scans the WordPress root, skipping uploads, backups, logs, VCS folders, vendor, node_modules, and binary files.
- Backs up every edited file into a timestamped folder before writing changes.
- Logs each file update with timestamps and before/after values; exportable as CSV.
- Guardrail skips files larger than 5MB.

## Requirements

- WordPress 6.9+
- PHP 7.4+
- Capability: manage_options (admins only)

## Installation

1. Copy the plugin folder to `wp-content/plugins/string-replacer/`.
2. Ensure the web server can write to the plugin directory (for backups/logs).
3. Activate “String Replacer” from wp-admin → Plugins.

## How it works

- Entry point registers the admin page and assets: [string-replacer.php](string-replacer.php).
- Admin UI and request handling live in [admin/admin-page.php](admin/admin-page.php).
- Recursive search implementation: [classes/FileScanner.php](classes/FileScanner.php).
- Replace-with-backup flow: [classes/FileReplacer.php](classes/FileReplacer.php).
- Logging helper: [classes/Logger.php](classes/Logger.php).

### Search & Replace tab

1. Enter the search string and run **Search**.
2. Review results (file, line, snippet).
3. Enter the replacement text.
4. Choose **Replace Selected** (only checked rows) or **Replace All (Bulk)**.

### Logs tab

- Shows recent replacement entries.
- **Export Logs (CSV)** downloads the log for auditing.

## Storage

- Backups: `wp-content/plugins/string-replacer/backups/{timestamp}/…` mirrors the original paths.
- Logs: `wp-content/plugins/string-replacer/logs/replacements.log` (newest entries shown first in the UI).

## Safety notes

- Files are backed up before any write; permissions are preserved when possible.
- Binary-looking files and files over 5MB are skipped.
- Nonce checks on all actions; only administrators can run replacements.

## Development

- Enqueue points and hooks are defined in [string-replacer.php](string-replacer.php).
- UI rendering and POST handling are in [admin/admin-page.php](admin/admin-page.php).
- Replace algorithm sorts occurrences from end to start to avoid offset shifts (see [classes/FileReplacer.php](classes/FileReplacer.php)).

## Tips

- Test on staging first; keep backups for rollback.
- If you change the plugin path, ensure the web server can create `backups/` and `logs/`.
- For very large sites, consider narrowing scope by temporarily moving large asset directories outside the root while running the tool.
