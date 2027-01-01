# Site Porter for WordPress

Moves a whole WordPress site to another server, and keeps encrypted backups of it: code, themes, plugins, database, uploads and configuration.

> **Alpha version.** Try it on a copy before relying on it, and try to restore your backups.

## What it does

- **Transfer.** Makes a package: one or more archives and an installer. Put them in the empty web space of the new server, open the installer with the browser, give it the password and the access data of the new database. Choose between a *test copy* (no emails, scheduled work off) and *replacing* the old site. The address is changed everywhere in the contents.
- **Backups.** Every backup is the whole site and restores itself in the same way. Daily, on chosen days of the week, on a day of the month, or for example on the second and fourth Tuesday. The old ones are deleted by number or by age.
- **Destinations.** This server (with download), FTP and FTPS, SFTP, Amazon S3 and compatible services, Google Drive, Dropbox, OneDrive. Three attempts, and a copy stays here if one does not arrive.
- **Log and emails.** What was done and what went wrong. Emails always, only with errors (the default) or never; to the administrator, to other addresses too, or only to those. They leave with the email settings of the site.
- **Encryption.** Database, uploaded files and configuration are encrypted with a password of yours (AES-256-GCM, key from PBKDF2 with 600,000 rounds). The code of the site is not. **Nobody can recover that password**: without it a backup is useless.
- Made for ordinary hostings: no command line, no root, short steps that are resumed if the server cuts them, little memory.
- English and Italian.

## Requirements

- WordPress 6.0 or later, PHP 7.4 or later. Tested on WordPress 7.2 with PHP 7.4 and 8.4.
- PHP extensions mysqli, openssl, zlib, mbstring, curl; also zip on the new server.

## Installation

1. Download `siteporter.zip` from the [releases](https://github.com/UncleDan/wp-siteporter/releases).
2. Plugins → Add plugin → Upload plugin, choose the file and activate it.
3. Tools → Site Porter.

Only administrators can open it. Scheduled backups use WP-Cron, so they start when somebody visits the site; for exact times let the cron of the server call `wp-cron.php`.

## Limits

- Only MySQL and MariaDB, and the new server needs the same kind.
- The server needs free space about as large as the site while it prepares a package, also when the backup goes elsewhere.
- The new server needs a PHP version suitable for that site: Site Porter moves a site as it is, it does not upgrade it.
- The installer works on empty web spaces and empty databases. It does not overwrite a site.
- The old `.htaccess` at the root is not carried over: its rules often belong to the old server.
- Google Drive, Dropbox and OneDrive need an application registered by you. In this version they have been tested only against simulated answers, **not against the real services**.
- No multisite. The address of the site and that of WordPress must be the same, and `wp-content` must be inside the folder of WordPress.
- Left out: caches, `advanced-cache.php`, `object-cache.php`, the backups of other plugins, and folders at the root that hold another WordPress.
- CSS files that page builders write in the uploads may contain the old address: after a transfer, regenerate them from the builder.
- On nginx `.htaccess` is not read: packages kept on the server are protected by a folder name that cannot be guessed.

## Development

`classes/engine`, `assets`, `languages`, `lib` and `tests/engine` come from [moodle-tool_siteporter](https://github.com/UncleDan/moodle-tool_siteporter): change them there, then run `php tools/sync.php ../moodle-tool_siteporter` (with `--check` it only says whether they differ). `classes/Site.php` and `installer/wordpress.php` hold all that concerns WordPress.

Tests, inside a WordPress used only for that: `WP_PATH=/path/to/wordpress vendor/bin/phpunit`.

## Licence and name

Site Porter is free software: [GNU GPL, version 3 or later](LICENSE). You can use it, study it, change it and share it, for any purpose, under the terms of that licence; who distributes a changed version must do so under the same licence, keeping the copyright notices.

**The name is not part of the licence.** The name "Site Porter" and its logo, if any, belong to Daniele Lolli (UncleDan). Ask for written consent before using them in the name, or in the promotion, of a commercial product or service, or of a changed version. Saying truthfully that something uses, contains or derives from Site Porter needs no consent. To ask, open an issue.

[phpseclib](https://phpseclib.com) and [constant_time_encoding](https://github.com/paragonie/constant_time_encoding) (both MIT) travel in `lib/`.
