# Abuja Ledger

A WordPress demo project: a business news site with a searchable directory and awards nominations. The theme and the plugin are written from scratch, with no page builder and no other plugins.

The businesses, awards and nominations are made up. This is not client work.

## What is in here

| Path | What it does |
| --- | --- |
| `wp-content/plugins/ledger-directory` | Directory, awards, nominations, REST API and admin screens |
| `wp-content/themes/abuja-ledger` | The theme: front page, news, award and directory templates |
| `tools/seed.php` | Installs a local site and fills it with demo content |
| `tools/test.php` | 35 checks against the running site |

## Database

The directory has its own MySQL tables, created with `dbDelta()` when the plugin is activated.

| Table | Purpose | Indexes that matter |
| --- | --- | --- |
| `ledger_categories` | Category names | unique `slug` |
| `ledger_businesses` | One row per business | `(status, city, name)`, `(status, category_id, name)`, full-text on `name, description` |
| `ledger_nominations` | One row per nomination | unique `(award_id, business_id, nominator_email)` |

**Why not post meta?** `wp_postmeta` stores each field in its own row, so filtering by city and category needs a join for each field. Here both are columns on one row.

**Why does the database block duplicates?** Two quick clicks can both pass an "is it already there?" check in PHP. A unique key cannot be raced, so the plugin uses `INSERT IGNORE` and reads the affected row count.

Awards themselves are a custom post type, because editors write them like any other page.

## Security

- Values reach SQL through `$wpdb->prepare()`, `insert()` or `update()`.
- Forms check a nonce. Admin actions also check `current_user_can()`.
- Input is sanitised when it arrives and escaped when it is printed.
- Nominations wait for an editor before they count.
- A hidden field catches simple bots. A public site would also need rate limiting.

## REST API

```
GET /wp-json/ledger/v1/businesses?search=solar&city=Kano&category=technology&page=1
```

Totals are in the `X-WP-Total` and `X-WP-TotalPages` headers.

## Run it locally

You need PHP 8.0 or newer and MySQL or MariaDB. XAMPP has both.

1. Put WordPress in `htdocs/abuja-ledger`, then copy this repository over it.
2. Create an empty database called `abuja_ledger`, for example in phpMyAdmin.
3. Copy `wp-config-sample.php` to `wp-config.php` and fill in the database details. Add:
   ```php
   define( 'WP_HOME', 'http://localhost/abuja-ledger' );
   define( 'WP_SITEURL', 'http://localhost/abuja-ledger' );
   ```
4. Run `php tools/seed.php`. The admin password is written to `.local-admin.txt`. Delete that file after you save the password.
5. Log in and open Settings, Permalinks once, so WordPress writes its rewrite rules.
6. Run `php tools/test.php`.

## Credits

Built by Micheal Osagie with help from Claude Code. Fonts: Archivo and Source Serif 4, both under the SIL Open Font License.
