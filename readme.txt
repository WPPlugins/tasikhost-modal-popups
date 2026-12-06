=== TasikHost Modal Popups ===
Contributors: tasikhost
Tags: popup, modal, banner, qris, donation
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Responsive WordPress modal popup plugin supporting banners, HTML editor, QRIS donation cards, time/scroll triggers, and close countdowns.

== Description ==

**TasikHost Modal Popups** is a lightweight and flexible WordPress plugin for displaying responsive modal popups without slowing down your site.

**Key Features:**

* **3 Popup Content Modes:**
  * **Full Banner / Image:** Supports JPG, JPEG, PNG, GIF, and WEBP with WordPress Media Library integration and custom link targets (`_blank` or `_self`).
  * **WordPress HTML / Text Editor:** Design custom content freely using the built-in Visual/Text editor, including images and shortcodes.
  * **Custom Donation Popup (QRIS):** A modern donation card featuring a QRIS code, a *Download QRIS Code* button, and supported payment method notes.
* **Flexible Triggers:**
  * **Time Delay:** Display the popup after a set number of seconds.
  * **Scroll Percentage:** Display the popup after the visitor scrolls a specific percentage of the page (e.g., 30%).
* **Display Frequency Rules:**
  * Always show on every page load.
  * Once per browser session.
  * Once per day (24 hours).
  * Once per week (7 days).
* **Close Button Countdown:**
  * Optional countdown timer (in seconds) before visitors can click the close (`×`) button.
* **Page Targeting & Controls:**
  * Show on all pages or homepage only.
  * Optional close on overlay click or `ESC` key.

== Installation ==

1. Upload the `tasikhost-modal-popups` folder to `/wp-content/plugins/`, or install directly via **Plugins -> Add New -> Upload Plugin** using the ZIP file.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Modal Popup** in your WordPress admin sidebar to configure your content, trigger, frequency, and enable the popup.

== Frequently Asked Questions ==

= Does this plugin support animated GIF and WebP images? =
Yes, both Full Banner and QRIS modes support JPG, JPEG, PNG, GIF, and WEBP formats.

= How do I test the popup again if frequency is set to once per day? =
On the **Modal Popup** settings page, click **Reset Riwayat di Browser Saya** to clear your browser's popup history for immediate testing.

== Changelog ==

= 1.2.0 =
* Added a configurable close button countdown timer (in seconds).

= 1.1.0 =
* Added Custom Donation Popup (QRIS) mode with a direct QRIS image download button.

= 1.0.0 =
* Initial release: Full Banner, HTML/Text Editor, time/scroll triggers, and display frequency rules.
