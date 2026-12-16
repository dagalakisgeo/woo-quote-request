# Woo Quote Request

[![CI](https://github.com/dagalakisgeo/woo-quote-request/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/dagalakisgeo/woo-quote-request/actions/workflows/ci.yml)

A WooCommerce plugin that lets visitors request a quote for products sold without a public price.

Visitors add products to a quote basket and send one request with their contact details. The shop gets an email, the customer gets a receipt, and the shop manager follows each request in wp-admin.

![A product without a price, with the Add to quote button](docs/screenshot-product.png)

![The quote page: the basket and the request form](docs/screenshot-form.png)

![WooCommerce, Quote requests: the list with status filters](docs/screenshot-admin.png)

## Contents

1. [Features](#features)
2. [Requirements](#requirements)
3. [Install](#install)
4. [Usage](#usage)
5. [REST API](#rest-api)
6. [Data model](#data-model)
7. [Security](#security)
8. [Development](#development)
9. [Decisions and trade-offs](#decisions-and-trade-offs)
10. [Known limitations and next steps](#known-limitations-and-next-steps)
11. [License](#license)

## Features

- **Add to quote** button on every product that has no price.
- A quote basket that keeps up to 50 products between pages, stored in the visitor's browser.
- A request form from one shortcode, `[dgwqr_quote_form]`: name, email, phone, message, and the basket with quantities.
- Three REST endpoints: guests send a quote; shop managers list quotes and change their status.
- **WooCommerce → Quote requests** in wp-admin: newest first, 20 per page, filter links per status, and a status change on each row.
- Four statuses: New, In progress, Quoted, Closed.
- Two plain-text emails per request: a notice to the shop (with Reply-To set to the customer) and a receipt to the customer.
- Spam protection without a captcha: a hidden honeypot field and a limit of 5 saved quotes per hour from one address.
- English and Greek.
- No paid plugin or add-on needed.

## Requirements

| Software | Minimum | Tested with |
| --- | --- | --- |
| WordPress | 6.5 | 7.1.5 |
| WooCommerce | 11.3 | 11.3.0 |
| PHP | 8.1 | 8.3 (local site and CI) |

The minimums are the ones in the plugin header. PHP 8.1 and 8.2 are allowed by the header but have not been tested. The tests themselves need PHP 8.3, because PHPUnit 12 does.

## Install

WooCommerce must be installed and active first. WordPress will not activate this plugin without it.

### From the release zip

1. Open the [latest release](https://github.com/dagalakisgeo/woo-quote-request/releases/latest).
2. Under **Assets**, download `woo-quote-request-<version>.zip`. Do not use **Source code (zip)**: it has no `vendor/` folder, and the plugin then shows a notice instead of running.
3. In wp-admin: **Plugins → Add New Plugin → Upload Plugin**, choose the zip, **Install Now**, then **Activate**.

### From source

```bash
cd wp-content/plugins
git clone https://github.com/dagalakisgeo/woo-quote-request.git
cd woo-quote-request
composer install --no-dev
```

Then activate **Woo Quote Request** under **Plugins**. Node.js is not needed: the built script, `assets/js/quote.js`, is in the repository.

Activation creates the table `{prefix}dgwqr_quotes`. Deleting the plugin from the Plugins screen removes the table and the plugin's option; deactivating it keeps them.

## Usage

### Set up the shop (5 minutes)

1. Create a page, for example "Request a quote", and add the shortcode `[dgwqr_quote_form]` with a Shortcode block. Publish it.
2. Add that page to your menu. The button does not link to it on its own.
3. For each product you sell on request, leave **Regular price** empty. Only products without a price can be quoted. Tested with simple products.
4. Requests are emailed to the address in **Settings → General → Administration Email Address**.

### The visitor's side

1. On a product without a price, the visitor clicks **Add to quote**. A message under the button confirms it and counts the products in the quote. Clicking again adds one more of the same product.
2. On the quote page, the basket lists the products. The visitor can change a quantity (1 to 999) or remove a product.
3. They fill in name and email (required), phone and message (optional), and click **Send quote request**.
4. On success, the page shows "Thank you. Your quote request #12 has been sent.", the basket is emptied, and both emails go out. If a field is wrong, the message appears next to that field.

### The shop's side

1. In wp-admin, open **WooCommerce → Quote requests**. Administrators and Shop Managers see it: it needs the `manage_woocommerce` capability.
2. Each row shows the ID, the date, the customer (name, email link, phone), the products and quantities, the message, and the status.
3. Use the links above the list to show one status, with its count.
4. To change a status, pick it in the row's dropdown and click **Change**. A notice confirms it.

### Filters for developers

| Filter | Default | Use |
| --- | --- | --- |
| `dgwqr_shop_email` | The site's admin email | Send the shop notice to another address |
| `dgwqr_client_ip` | `$_SERVER['REMOTE_ADDR']`, validated | Give the rate limit the visitor's real address behind a reverse proxy |

```php
add_filter( 'dgwqr_shop_email', fn() => 'sales@example.com' );
```

## REST API

Base: `/wp-json/woo-quote-request/v1`. Request and response bodies are JSON. The examples leave out the headers that don't matter.

| Method and route | Who may call it | Answers |
| --- | --- | --- |
| `POST /quotes` | Anyone | 201 with the new id; 400 for bad input; 429 at the limit; 500 if the database refuses |
| `GET /quotes` | Users with `manage_woocommerce` | 200 with one page of quotes, newest first; 400 for a bad parameter; 401 or 403 |
| `PATCH /quotes/{id}` | Users with `manage_woocommerce` | 200 with the whole quote; 400 for a missing or unknown status; 404; 401 or 403 |

The two admin endpoints need an authenticated request: an [application password](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/) sent as Basic auth, or a logged-in browser that sends the `X-WP-Nonce` header. Keep application passwords out of code and screenshots.

### POST /quotes

| Field | Rules |
| --- | --- |
| `name` | Required. Text, up to 100 characters, not blank once sanitized |
| `email` | Required. A valid email, up to 100 characters |
| `phone` | Optional. Up to 40 characters: digits, spaces, `+`, `(`, `)`, `-` |
| `message` | Optional. Up to 2,000 characters |
| `items` | Required. 1 to 50 objects, each `{ "product_id": int ≥ 1, "quantity": 1 to 999 }`, no other keys. Each product must exist, be published and have no price |
| `website` | The honeypot. Must be empty or left out |

```bash
curl -s -i -X POST "https://shop.example/wp-json/woo-quote-request/v1/quotes" \
  -H "Content-Type: application/json" \
  -d '{"name":"Maria K.","email":"maria@example.com","phone":"+30 210 000 0000","message":"Delivery to Athens?","items":[{"product_id":42,"quantity":2}]}'
```

```http
HTTP/1.1 201 Created

{"id":12}
```

When a field fails, WordPress answers 400 `rest_invalid_param`. `data.params` holds one message per field, and `data.details` holds each error's code:

```json
{
  "code": "rest_invalid_param",
  "message": "Invalid parameter(s): name",
  "data": {
    "status": 400,
    "params": { "name": "Enter your name." },
    "details": { "name": { "code": "dgwqr_name_required", "message": "Enter your name.", "data": null } }
  }
}
```

A required field left out gives 400 `rest_missing_callback_param`, with the missing names in `data.params`. The sixth saved quote within an hour from one address gives 429 `dgwqr_rate_limited` and a `Retry-After` header with the seconds to wait.

### GET /quotes

Query parameters: `page` (from 1), `per_page` (1 to 100, default 20), `status` (`new`, `in_progress`, `quoted` or `closed`; leave it out for all).

```bash
curl -s -i -u "shop-manager:APPLICATION_PASSWORD" \
  "https://shop.example/wp-json/woo-quote-request/v1/quotes?status=new&per_page=10"
```

```http
HTTP/1.1 200 OK
X-WP-Total: 1
X-WP-TotalPages: 1

[
  {
    "id": 12,
    "status": "new",
    "name": "Maria K.",
    "email": "maria@example.com",
    "phone": "+30 210 000 0000",
    "message": "Delivery to Athens?",
    "items": [ { "product_id": 42, "name": "Studio flash kit", "quantity": 2 } ],
    "created_at": "2026-12-16T09:30:00+00:00",
    "updated_at": "2026-12-16T09:30:00+00:00"
  }
]
```

Dates are in UTC, in ISO 8601. `items[].name` is the product's name when the quote was sent.

### PATCH /quotes/{id}

```bash
curl -s -i -X PATCH -u "shop-manager:APPLICATION_PASSWORD" \
  "https://shop.example/wp-json/woo-quote-request/v1/quotes/12" \
  -H "Content-Type: application/json" \
  -d '{"status":"quoted"}'
```

```http
HTTP/1.1 200 OK

{"id":12,"status":"quoted","name":"Maria K.", … ,"updated_at":"2026-12-16T11:05:00+00:00"}
```

The answer is the whole quote, as in `GET`. An unknown id gives 404 `dgwqr_quote_not_found`.

## Data model

One table, `{prefix}dgwqr_quotes`, created with `dbDelta()`:

| Column | Type | Notes |
| --- | --- | --- |
| `id` | `bigint(20) unsigned`, auto increment | Primary key |
| `status` | `varchar(20)`, default `new` | One of the four statuses. Indexed |
| `customer_name` | `varchar(100)` | |
| `customer_email` | `varchar(100)` | |
| `customer_phone` | `varchar(40)`, default `''` | |
| `message` | `text` | |
| `items` | `longtext` | JSON: `[{"product_id":42,"name":"Studio flash kit","quantity":2}]` |
| `created_at` | `datetime` | UTC. Indexed, for "newest first" |
| `updated_at` | `datetime` | UTC. Changes with the status |

Also stored:

- The option `dgwqr_schema_version`. On each request the plugin compares it with the code's schema version and updates the table when they differ.
- One transient per visitor address for the rate limit, named `dgwqr_rl_` plus a salted hash of the address. The address itself is never stored. Each transient expires within the hour.

## Security

**`POST /quotes` is open to guests**, so it cannot rely on a login nonce: a visitor has no account, and pages may be cached. It is protected in layers instead:

1. **Schema validation.** Types, lengths, the email format, the phone pattern, 1 to 50 items, quantities 1 to 999, and no unknown keys. WordPress then sanitizes each text field by its format, before the request reaches the plugin's handler.
2. **Business rules.** The name must not be blank after sanitizing. Every product must exist, be published and have no price, so the endpoint cannot be used to "quote" a normal product.
3. **Honeypot.** The form has a `website` field that people never see. Bots that fill every field are refused.
4. **Rate limit.** 5 saved quotes per address per hour, in a fixed window. Only saved quotes count. The sixth gets 429 with `Retry-After`.
5. **No cookies.** The form's script sends the request with `credentials: 'omit'`, so it runs as a guest even for a logged-in user. The endpoint never depends on who is logged in.

**`GET /quotes` and `PATCH /quotes/{id}`** check `current_user_can( 'manage_woocommerce' )` before anything else runs. `status` must be one of the four values, and `id` a positive integer.

**The admin screen** checks the capability when it shows the list and again when a status form arrives. Each row's form carries a nonce for that quote, checked with `check_admin_referer()`, so another site cannot change a status in your name. The handler redirects back after saving (Post/Redirect/Get), so a reload does not send the form twice.

**Everywhere:** output is escaped where it is printed (`esc_html()`, `esc_attr()`, `esc_url()`). SQL goes through `$wpdb->insert()`, `$wpdb->update()` or `$wpdb->prepare()`; in `prepare()` the table name is an `%i` placeholder. The client address is validated with `FILTER_VALIDATE_IP`. Emails are plain text.

## Development

You need PHP 8.3 or later and Composer 2. Node.js and npm only if you change the TypeScript.

```bash
composer install      # PHPUnit, PHPCS and the WordPress Coding Standards
composer lint         # PHPCS with the rules in phpcs.xml.dist
composer fix          # phpcbf: fixes what it can
composer test         # the unit tests

npm install
npm run typecheck     # tsc in strict mode, no output files
npm run build         # esbuild: assets/ts/quote.ts → assets/js/quote.js
npm run watch         # rebuild on every save
```

Commit `assets/js/quote.js` after a build, so installs need no Node.

**Tests.** 31 PHPUnit tests cover the statuses, the rate limiter and the REST validators. They run without WordPress: `tests/stubs.php` replaces the WordPress and WooCommerce functions those classes call, so a run takes well under a second. They do not test the database or WordPress itself.

**Code style.** The [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards), with the exceptions listed in `phpcs.xml.dist`, each with its reason. The few `phpcs:ignore` lines name their sniff and give a reason.

**CI.** [GitHub Actions](.github/workflows/ci.yml) runs `composer validate --strict`, `composer lint` and `composer test` on PHP 8.3 for every pull request and every push to `main`. `main` only accepts changes through pull requests, and the check must pass before a merge.

```text
woo-quote-request.php    Plugin header, guards, activation hook, bootstrap
uninstall.php            Drops the table and the option
src/                     PHP classes, PSR-4: Dagalakisgeo\WooQuoteRequest\
  Plugin.php             Registers every hook
  Installer.php          The table and its schema version
  QuoteRepository.php    All SQL
  QuoteStatus.php        The four statuses (a backed enum)
  RateLimiter.php        5 per address per hour, in transients
  QuoteMailer.php        The two emails
  QuoteButton.php        The Add to quote button
  QuoteForm.php          The [dgwqr_quote_form] shortcode
  Assets.php             Script, style and the strings the script needs
  Rest/                  The REST controller
  Admin/                 The Quote requests screen
assets/ts/               TypeScript source: basket, button, form, API call
assets/js/quote.js       The built script
languages/               Greek translation (.po and .mo)
tests/                   PHPUnit tests and the WordPress stubs
```

**How this was built.** I wrote this plugin with Claude (Anthropic) as a tutor and reviewer: it explained the WordPress and WooCommerce APIs, drafted code when I asked, and checked each diff before I committed it. I made every change in my own editor, ran every test, and can explain every line.

## Decisions and trade-offs

- **Guests can send a quote without a nonce.** A login nonce would shut out guests and break on cached pages, so `POST /quotes` relies on validation, a honeypot and a rate limit instead. Details under [Security](#security).
- **A custom table, not a custom post type.** A quote is a record with a status and dates, not content. A table gives plain columns, indexes for the list, and simple SQL. The cost: no free admin screens, and `uninstall.php` must clean up.
- **Products stored as JSON with their name.** The quote keeps what the customer asked for, even if a product is renamed or deleted later. The cost: SQL cannot search quotes by product.
- **The basket in `localStorage`, not the WooCommerce session.** It works for guests without server-side sessions, and product pages stay cacheable. The cost: the basket belongs to one browser on one device.
- **`WP_List_Table` for the admin list.** It gives the native look, paging and filter links for little code. Core marks the class as private, meaning not a stable public API, so a WordPress update could change it. WooCommerce itself extends it, and the alternative was rebuilding all of that by hand.
- **`manage_woocommerce`, not `manage_options`.** Shop Managers can handle quotes without being administrators.
- **A PHP enum for the statuses.** One list feeds the table values, the REST `enum`, the admin dropdown and the labels.
- **The server decides what is valid.** The form shows the API's own field errors instead of repeating the rules in TypeScript, so the browser and the API cannot disagree.
- **Unit tests with hand-written stubs**, not the WordPress test suite. They need no database, and a run takes under a second. The cost: they don't prove WordPress behaves as the stubs assume.

## Known limitations and next steps

- In the admin list, typing a page number in the pager and pressing Enter does nothing. The list is not wrapped in one form, because each row has its own status form and forms cannot be nested. Use the arrows next to it.
- The Add to quote button does not link to the quote page. Next: a setting for the quote page, and a "View quote" link after adding.
- The basket lives in one browser. Clearing the site's data empties it.
- Quotes cannot be deleted from wp-admin, and they are not part of WordPress's personal data export and erase tools. Next: a delete action and privacy exporter and eraser hooks, since quotes hold names, emails and phone numbers.
- The rate limit is per IP address. Visitors behind one shared address share the limit. Behind a reverse proxy, every visitor looks the same until `dgwqr_client_ip` returns the real address.
- Emails are plain text and go to one address.
- Translations: English and Greek only.
- No integration tests against a real WordPress and database yet.
- Out of scope by design: prices or discounts on quotes, PDF export, customer accounts, a Gutenberg block, an Elementor widget.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
