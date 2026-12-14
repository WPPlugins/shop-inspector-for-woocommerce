=== Shop Inspector for WooCommerce ===
Contributors: mahdi63
Tags: woocommerce, elementor, product audit, product quality, inventory
Requires at least: 6.2
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 7.0
Tested up to: 7.2
Stable tag: 1.5.09.62
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Identify missing product data, catalog errors, and quality issues in your WooCommerce store. Scan products, review and fix issues right where you find them, and export detailed reports to CSV.

== Description ==

Shop Inspector reviews published WooCommerce products for missing featured images, prices, descriptions, SKUs, categories, and stock details, then reports its findings.

Features include:
* Review WooCommerce product data quality.
* Identify product pricing issues, including prices for variable product variations.
* Optionally report shippable products that have no WooCommerce shipping class, and assign one from the report. The check runs only when the store has created at least one shipping class and can be disabled in the settings.
* Choose to scan all variations or only published, in-stock variations.
* Filter and paginate findings by issue type.
* View reports and export them as CSV.
* Choose Gregorian, Solar Hijri (Jalali), or Islamic Hijri (Lunar) dates for scan reports and CSV filenames.
* Translation-ready interface; translations are managed on translate.wordpress.org.
* Display product health with an Elementor widget in page and archive templates.

= Third-party libraries =

* qrcode-generator by Kazuhiko Arase (MIT License), bundled in `admin/assets/js/vendor/`, creates donation QR codes locally in the browser. Its license text is included in `LICENSE-qrcode-generator.txt`.

= External services =

This plugin does not connect to any external service and does not send any data to third parties.

== Installation ==

1. In WordPress, go to Plugins > Add New Plugin > Upload Plugin and upload the plugin ZIP file.
2. Install and activate WooCommerce 7.0 or later.
3. Open Shop Inspector from the admin menu and run a product scan.

== Donations ==

Donations are optional and do not unlock or restrict any plugin features. Donation details are maintained in the plugin's `includes/class-donation.php` module and are not configurable in WordPress settings. Configured cryptocurrency addresses and an optional Iranian payment link appear behind the Donate / Support button. Each wallet displays its asset, network, locally generated QR code, and copy control.

== Developer ==

Developer: Mahdi Shobeiri
Website: 
Support: msoftdevg@outlook.com

== Important ==

Shop Inspector does not require an account, license, or external service for product scanning, the dashboard, or CSV export.

Donation details are optional and are only displayed when provided by the plugin maintainer in the donation module.

== Changelog ==

= 1.5.09.54 =
* Add Islamic Hijri (Lunar) date formatting, with Umm al-Qura support when PHP Intl is available.
* Preserve the selected Gregorian, Solar Hijri, or Islamic Hijri calendar in scan dates and CSV filenames.
* Add Persian, Arabic, Spanish, and Simplified Chinese localization updates.

= 1.5.09.41 =
* Improve the WordPress.org compliance structure and remove bundled translation loading.
* Add an extensible Elementor product health widget and update release packaging.
* Standardize plugin prefixes and preserve the stable WordPress.org plugin slug.

= 1.5.09.30 =
* Add an optional shipping class check and a shipping class selector in the inline product editor.
* Make remaining error messages translatable.

= 1.5.09.29 =
* Use standard WordPress translation functions and the plugin slug as text domain.
* Remove bundled translation files and legacy migration code.
* Output inline SVG icons through wp_kses().
* Document third-party libraries and external service usage.

= 1.5.09.17 =
* Initial WordPress.org submission.

= 1.5.09.7 =
* Stable release with Solar Hijri and Gregorian calendars, an improved interface, and CSV reports.