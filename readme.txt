=== Tudo em Sites Multi Atendente Chat ===
Contributors: jonyvieira2030
Tags: chat, support, multi-agent, floating-button, customer-service
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 6.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Floating chat widget with multiple support agents, automatic business hours scheduling, real-time online status, and contextual messages.

== Description ==

**Tudo em Sites Multi Atendente Chat** goes beyond a basic floating button. It organizes your sales and customer support team with automatic working hours detection and page-aware pre-filled messages.

**Key Features Included:**

* **Automatic Business Hours Schedule:** Set individual working days and hours for each support agent. The plugin detects your WordPress site timezone and automatically switches between *Online* (green dot) and *Away* (amber dot).
* **Smart Agent Prioritization:** Online agents currently within their scheduled shift always appear at the top of the list.
* **Contextual Page Messages:** Use dynamic placeholders `{pagina}` and `{url}` to automatically include the current page title and URL in the initial message.
* **Verified Badge & Short Bio:** Highlight team specialists with a verified checkmark badge and a short role description.
* **Random Agent Order:** Optionally shuffle the order of available online agents on each page load.

**Optional PRO Add-on Features:**

* WooCommerce integration (`{produto}`, `{preco}`, and `{sku}` placeholders, plus dedicated Cart and Checkout messages).
* Offline lead capture form with CSV export.
* Exit-intent discount popup to recover abandoning visitors.
* Click analytics dashboard per agent and date range.

== Installation ==

1. Upload the `tudo-em-sites-multi-atendente` folder to the `/wp-content/plugins/` directory, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Multi Atendente** in your WordPress admin menu to add your agents and configure their working schedules.

== Changelog ==

= 6.2.3 =
* Verified full compliance with WordPress.org Plugin Review requirements, Plugin Check (PCP) rules, and functional weekly business hours scheduling.

= 6.2.2 =
* Fixed string quoting syntax in inline admin JavaScript using nowdoc.

= 6.2.1 =
* Updated plugin name to comply with WordPress.org trademark guidelines.
* Translated `readme.txt` descriptions into standard English and trimmed short description under 150 characters.
* Added PHPCS validation comment for recursive array sanitization on `$_POST['agents']`.
