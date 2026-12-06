=== Family Gift Registry ===
Contributors: k2joom
Tags: family, wishlist, gift registry, private, gifts
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A private, front-end family gift list with owner-controlled entries and private gift reservations.

== Description ==

Family Gift Registry provides a private front-end gift registry for logged-in WordPress users.

Features include:
* Front-end gift submission, editing and deletion
* Combined registry, add-only and list-only shortcodes
* Family member, occasion and availability filters, updated in place without a page reload (with a no-JavaScript fallback)
* Private gift reservations with owner privacy protection
* Green and blue reservation indicators to distinguish who made a reservation without revealing another member's identity
* Optional email notifications when a new gift is added
* Administrator CSV import with validation preview and confirmation
* Theme-inherited presentation with a dedicated stylesheet for plugin-specific indicators
* Data retained on uninstall by default

== Installation ==

1. Upload the ZIP through Plugins > Add New Plugin > Upload Plugin
2. Activate Family Gift Registry
3. Create a page and add the shortcode [family_gift_registry]
4. Restrict the page to the intended logged-in family members
5. Create and manage family member accounts through WordPress
6. Configure notifications at Settings > Family Gift Registry

You can also use [family_gift_add] and [family_gift_list] separately.

== CSV Import ==

Administrators can open Settings > Import Gift Lists.

1. Download the supplied CSV template
2. Populate it and save or export it as CSV
3. Upload the CSV to view a validation preview
4. Review invalid rows and duplicate warnings
5. Confirm the import to add valid rows

The CSV headings must be in this exact order:
USER, GIFT NAME, OCCASION, PRODUCT LINK, DESCRIPTION, PRICE

* USER is a required existing numerical WordPress user ID
* GIFT NAME is required and limited to 200 characters
* OCCASION is required: Christmas, Birthday or Other
* PRODUCT LINK, DESCRIPTION and PRICE are optional
* Product links must use HTTP or HTTPS
* Price must be a non-negative amount
* Maximum upload size is 5 MB
* Preview expires after 30 minutes
* Invalid rows are excluded; duplicate warnings do not prevent import
* Existing records are not overwritten or deleted

The importer does not create WordPress users or match usernames.

== Important ==

* This plugin does not create or manage WordPress accounts
* WordPress registration should remain disabled unless public registration is deliberately required
* Restrict the registry page to the intended logged-in users
* Email delivery depends on the site's WordPress mail configuration
* Claimant identity is not displayed in the front end
* The gift owner cannot see or change the reservation status of their own gifts
* Reservation indicators: green means reserved by the current user; blue means reserved by another family member
* Occasions are fixed to Christmas, Birthday and Other
* Uninstall preserves data by default; deletion must be enabled in plugin settings
* The plugin has not undergone an independent security audit

== Changelog ==

= 0.2.0 =
* AJAX filters update the gift list in place; filtered views keep a shareable URL and still work without JavaScript
* AJAX reserve/release updates the row in place; the server returns the authoritative reservation state
* Fixed reserve toggle attempting to release another member's reservation
* [family_gift_add] returns nothing when logged out, so combined pages show one login prompt
* Action notices appear on standalone list pages, once per page
* Availability filtering moved into the database query; occasion filter uses the allowed-occasions list
* No database schema changes

= 0.1.4 =
* Added dedicated frontend stylesheet for reservation indicators
* Green tick for the current user's reservation
* Blue tick for another family member's reservation
* Preserved owner privacy
* No database schema changes

= 0.1.3 =
* Added administrator CSV import
* Added downloadable CSV template, validation preview and import confirmation
* Added row validation and duplicate warnings

= 0.1.2 =
* Added tooltips to reservation checkboxes

= 0.1.1 =
* Added colour-coded reservation checkboxes
* Green indicates the current user's reservation
* Blue indicates another family member's reservation

= 0.1.0 =
* Initial development release
* Custom gift and claim tables
* Front-end gift management
* Family list and filters
* Owner-hidden reservation status
* Optional new-gift email notifications
