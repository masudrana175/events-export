=== MCC Event Calendar Export ===
Contributors: montrealcameraclub
Tags: events, calendar, export, ics, google calendar, paid memberships pro
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Allows PRO members to export events from The Events Calendar Pro to Google Calendar, Apple Calendar, and Microsoft Outlook.

== Description ==

MCC Event Calendar Export integrates with The Events Calendar Pro and Paid Memberships Pro to add "Add to Calendar" export buttons exclusively for members holding a configured PRO membership level.

**Features:**

* Exports to Google Calendar, Apple Calendar (.ics), and Outlook (.ics)
* RFC 5545-compliant iCalendar generation with correct timezone handling
* Nonce-protected, membership-gated download endpoints
* Supports timed events, all-day events, and multi-day events
* Dropdown or individual button UI — configurable from Settings
* Assets loaded only on event pages (no site-wide overhead)
* Fully translatable

**Requirements:**

* The Events Calendar (free or Pro)
* Paid Memberships Pro

== Installation ==

1. Upload the `mcc-event-calendar-export` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu.
3. Go to **Settings → Event Calendar Export** and select the required membership level(s).
4. Visit **Settings → Permalinks** and click **Save Changes** to flush rewrite rules.

== Frequently Asked Questions ==

= Will non-members see the export buttons? =

No. The buttons are rendered only for logged-in users who hold an active PRO membership at one of the configured levels.

= Does this modify The Events Calendar or Paid Memberships Pro files? =

No. Integration is achieved entirely through WordPress hooks and their public APIs.

= What happens if a required plugin is deactivated? =

The plugin detects the missing dependency and displays an admin notice. No fatal errors occur.

== Changelog ==

= 1.0.0 =
* Initial release.
