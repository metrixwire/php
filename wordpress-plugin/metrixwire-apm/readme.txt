=== MetrixWire APM ===
Contributors: platkadigital
Tags: apm, performance, monitoring, observability, database
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.6.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Zero-config APM for WordPress — one click to start, then trace every request and read the results without leaving wp-admin.

== Description ==

MetrixWire APM traces every WordPress request end-to-end: response time, status, and each `$wpdb` query
as its own span. Detectors flag N+1 queries, slow endpoints, slow queries,
`SELECT *`, query floods and unhandled exceptions in the traces this plugin sends.

Setup is one button. Click **Quick start monitoring** in the banner or under **MetrixWire → Connect**: the
plugin creates your MetrixWire workspace, its project and its API key for you. No email address, no password,
no URL to enter — add an email and password later, under **Account**.

Already have an account, or several sites? Sign in, or paste a project's API key, to connect the site to it
instead. A site that started with a quick start can be moved to an existing account from **Account**.

From then on everything lives in wp-admin:

* **Dashboard** — issue counts and their 7-day trend, a per-day chart, top issues, worst-affected routes, plan usage.
* **Issues** — every detection, filterable by severity, time range and route. Each one explains why it was flagged, shows the evidence (status code, exception, stack trace, the query involved), a 30-day activity chart, its latest occurrences and the sample request with each database query as a waterfall.
* **Alerts** — email or webhook rules for this site, with a test send.
* **Settings** — project name, collection toggles, query capture, API key rotation.
* **Account** — set the account's email and password, see its plan and this month's trace usage, sign the site out.

A single **Open MetrixWire** button signs you into the full dashboard in a browser tab when you want it —
no password prompt, no second login.

Already have a MetrixWire account? Choose **Sign in instead** on the connect screen — the site attaches to
your existing account, and reuses its project if that site was connected before.

= External services =

This plugin is a client for MetrixWire, a hosted application performance monitoring service at
https://metrixwire.com (or your own instance, if you self-host it).

**When you connect**, the plugin sends this site's URL and title and its WordPress and plugin versions, so
MetrixWire can create your workspace and its project. No personal data is sent at this point: the account
starts without an email address. If you later set one from the Account screen, or sign in to an account you
already have, that address and password are sent too — the password is verified remotely and is never
stored on this site.

**While connected**, each request sends the HTTP method, path, response status and duration, and the SQL text
and duration of each database query (switch this off under Settings → "Capture database queries"). The admin screens read this
site's own monitoring data back from the same service. Nothing is sent before you connect, and nothing is
sent while the "Send traces from this site" toggle is off. Traces leave the site on the `shutdown` hook,
after the response has already reached the visitor.

Service terms: https://metrixwire.com/terms — Privacy policy: https://metrixwire.com/privacy

== Installation ==

1. Install through **Plugins → Add New**, or upload the `metrixwire-apm` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu.
3. Click **Quick start monitoring** in the banner (or go to **MetrixWire → Connect**). That's the whole setup.

== Frequently Asked Questions ==

= Do I need a MetrixWire account before installing? =

No — and you don't need to create one by hand either. One click on the connect screen sets everything up.
The account has no email or password until you add them under **Account**, which you only need if you want
to sign in on metrixwire.com directly or recover the account later. If you already have an account, use
**Sign in instead** on the connect screen.

= Where do I enter my MetrixWire URL? =

Nowhere. The plugin uses the hosted service at metrixwire.com. If you run MetrixWire yourself, point the
plugin at it with `define( 'METRIXWIRE_ENDPOINT', 'https://your-instance.example.com' );` in
`wp-config.php`.

= Do I have to open the MetrixWire website at all? =

No. Connecting, reading issues, changing settings, managing alert rules and checking plan usage all happen
in wp-admin. The **Open MetrixWire** button is there when you want the full dashboard, and signs you in
automatically. Changing your paid plan is the one thing that leaves WordPress, because checkout is handled
by the payment provider.

= Can I configure this via wp-config.php instead? =

Yes. Define `METRIXWIRE_KEY`, and optionally `METRIXWIRE_ENABLED` or `METRIXWIRE_ENVIRONMENT`, as constants in
`wp-config.php` — they take precedence over the saved settings, and the fields they cover are shown
read-only. A site configured this way traces without connecting, though the in-dashboard screens still
need a connection, since reading data back takes its own credential.

= Why aren't database query spans showing up? =

Once the site is connected the plugin turns on WordPress's query log (`SAVEQUERIES`) itself, as early as a plugin
can, so nothing needs editing. It cannot do so if `wp-config.php` or another plugin already set `SAVEQUERIES` to
`false` — Settings shows "Blocked" in that case. Queries that ran before this plugin loaded are not captured.

= Does this slow down my site? =

Traces are sent on the `shutdown` hook, after the response has already been sent to the visitor, over a
short-timeout non-blocking request. Failures to reach MetrixWire are swallowed silently. The admin screens
cache what they read for a minute, so browsing them doesn't hammer the service either.

= Who can see the data? =

Anyone who can administer this WordPress site — the screens require the `manage_options` capability, and
the **Open MetrixWire** button signs that administrator into the connected account.

= Does it work on multisite? =

Yes. Each site connects separately, keeping its own project and credentials, and uninstalling removes
those from every site in the network.

= What happens if I sign the site out? =

The site stops tracing and its credentials are removed. Your MetrixWire project and its history are kept,
so signing back in later picks that project up instead of starting a new one.

== Screenshots ==

1. Connect: one click starts monitoring. Or sign in, or use an API key.
2. Dashboard: issue counts and their 7-day trend, a per-day chart, top issues, worst-affected routes and plan usage.
3. Issues: every detection on this site, filterable by severity, time range and route.
4. Issue detail: what was detected, a suggested fix, and the sample request with each database query as a waterfall.
5. Alerts: email or webhook rules for this site, with a test send.
6. Settings: project name, collection toggles, query capture and API key rotation.

== Changelog ==

= 1.6.0 =
* Each request now reports who made it — device, browser, operating system, country and city, and network type —
  so the dashboard can show where traffic comes from and which visitors are affected by an issue. The visitor's
  IP address is only used for the lookup and is never stored. Define `METRIXWIRE_VISITOR` as `off` in
  `wp-config.php` to turn this off.
* The site's environment is reported too: WordPress's own environment type (`production`, `staging`, …), or
  whatever you set with `METRIXWIRE_ENVIRONMENT`, so staging copies stay apart from the live site.
* No MetrixWire URL needs to be configured anywhere: the hosted service is the default.

= 1.5.2 =
* No change to the plugin itself. This release fixes the Node.js SDK (mysql2 pool queries) and the Python SDK
  (traces were refused by Cloudflare), so every SDK shares one version number again.

= 1.5.1 =
* A fatal error now shows its real type (for example `Error` or `TypeError`), a one-line message and
  the stack where it was thrown, instead of the whole stack folded into the message.

= 1.5.0 =
* The issue page explains each issue in full: why it was flagged (with your thresholds), the evidence
  from the latest occurrence (status code, exception and where it was thrown, duration, request path),
  the related query and stack trace.
* New activity chart for the last 30 days, the concrete paths behind a route and the latest occurrences.
* Requests now report their HTTP status code, and a fatal error is recorded as the request's exception.
* Tested on WordPress 6.0 (PHP 8.1) and 7.1 (PHP 8.3).

= 1.4.2 =
* A token MetrixWire no longer recognises is now checked on every screen without the one-minute cache,
  so a site whose project was just transferred always lands on Connect with the right menu.
* The Connect screen's steps no longer claim a project is created when you sign in or use an API key.
* Tested on WordPress 6.0 (PHP 8.1), 6.5 (PHP 8.2) and 7.1 (PHP 8.3).

= 1.4.1 =
* A site whose connection MetrixWire no longer recognises (for example after its project was transferred)
  now goes straight to Connect, with the right menu and an empty sign-in form, instead of showing a stale
  address from the previous owner.
* The Account screen of a site connected with an API key no longer shows "Open MetrixWire" twice.
* Tested on WordPress 6.0 with PHP 8.1 and on WordPress 6.5 and 7.1.

= 1.4.0 =
* Database queries are captured automatically once the site is connected — no `wp-config.php` edit.
  Turn it off under Settings if you prefer.
* A set-up banner appears across wp-admin until the site is monitored, with one-click **Quick start
  monitoring**. "Remind me later" hides it for 3 days.
* Connect an existing account by signing in or by pasting a project's API key. A key-only connection
  cannot change the account, its alert recipients or open the dashboard from wp-admin.
* Move a site started with Quick start into an existing account from **Account**, keeping its history.
* Shorter wording throughout.

= 1.3.1 =
* Signing a site out and pressing "Start monitoring" again now reconnects it to the same MetrixWire
  account and project instead of creating a second account. The plugin keeps a random install secret
  for this that signing out does not clear; uninstalling removes it like every other setting.
* If that account has since been given an email and password, the setup screen asks you to sign in
  with them instead.
* "Already have a MetrixWire account?" now has its own card on the setup screen, so sites belonging to
  someone who already signed up on the web are easier to connect to that account.

= 1.3.0 =
* New "Critical" severity for requests that are broken — exceptions, 5xx responses and failing
  external APIs — shown above High on the dashboard, in the issue list filter and the daily chart.
* Alert rules can be limited to critical issues only; "High only" is now "High and up".

= 1.2.1 =
* The bundled SDK now defaults to https://metrixwire.com instead of a local address, so a site
  configured through `wp-config.php` constants alone no longer posts its traces where nothing is
  listening. Sites that set `METRIXWIRE_ENDPOINT` themselves are unaffected.

= 1.2.0 =
* Setup is now a single button: the account, project and API key are created with nothing to type — no
  email, no password, no URL — and no visit to metrixwire.com.
* Added an Account screen for setting the account's email and password afterwards, and for signing the
  site out.
* New top-level MetrixWire menu with Dashboard, Issues, Alerts, Settings and Account screens — issue
  lists, detail views with a query waterfall, alert rules and plan usage, all inside WordPress.
* Added an "Open MetrixWire" button that signs the administrator into the dashboard with a one-time,
  60-second ticket.
* The service URL field is gone; the hosted service is assumed, and self-hosted installs set
  `METRIXWIRE_ENDPOINT` in `wp-config.php`.
* The API key is issued automatically, shown masked, and can be rotated from Settings.
* Added Sign out, which revokes this site's credentials while keeping the project and its history.

= 1.1.0 =
* Renamed the plugin slug and text domain to `metrixwire-apm`, with translation-ready strings and a
  bundled `.pot` template.
* Settings screen rebuilt on the WordPress Settings API, with a "Settings" shortcut on the Plugins row.
* wp-config.php constants now render as read-only values per field instead of disabling the form, so
  saving no longer clears the options they cover.
* Options are prefixed `metrixwire_apm_*`; activation migrates values saved by the 1.0 plugin.
* Uninstall now clears options on every site of a multisite network.
* Traces are posted with `wp_remote_post()` instead of cURL, so the site's HTTP transport, proxy
  settings and filters apply.

= 1.0.0 =
* Initial release: settings screen, wp-config.php constant override, test-connection check, automatic
  request + database query tracing.

== Upgrade Notice ==

= 1.2.0 =
Settings moved to a new top-level MetrixWire menu, which now shows your monitoring data directly in
wp-admin. Existing API keys keep working; one click on MetrixWire → Connect unlocks the new screens.
