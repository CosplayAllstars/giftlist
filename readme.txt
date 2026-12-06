=== Family Gift Registry ===
Contributors: k2joom
Tags: family, wishlist, gift registry, private, gifts
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A private, front-end family gift list with owner-controlled entries and private gift reservations.

== Description ==

Family Gift Registry provides front-end gift submission and browsing for logged-in WordPress users.

Version 0.1.0 includes:
* Custom database tables for gifts and reservations
* Front-end gift submission, editing and deletion
* Family list with member, occasion and availability filters
* Reservation status hidden from the gift owner
* Email notifications to other registered users when enabled
* Theme-inherited styling with minimal plugin CSS
* Data retained on uninstall by default

== Installation ==

1. Upload the ZIP through Plugins > Add New Plugin > Upload Plugin
2. Activate Family Gift Registry
3. Create a private page and add the shortcode [family_gift_registry]
4. Ensure the page is only accessible to logged-in family members
5. Create WordPress user accounts for family members
6. Configure notifications at Settings > Family Gift Registry

You can also use [family_gift_add] and [family_gift_list] separately.

== Important ==

* This plugin does not create or manage WordPress accounts
* WordPress registration should remain disabled unless you intend to allow public registration
* Restrict the registry page to logged-in users
* Email delivery depends on the site's WordPress mail configuration
* Claimant identity is not displayed in the front end
* The gift owner cannot see or change the Taken status
* This release uses fixed occasions: Christmas, Birthday and Other
* This is a test release and has not yet undergone a full independent security audit

== Changelog ==

= 0.1.3 =
* Add csv import function

= 0.1.2 =
* Added tool tips to TAKEN check boxes

= 0.1.1 =
* Added colour coded checkboxes
Checkbox state	Appearance	                    Meaning
Green tick	    Green background, white tick	The logged-in user has reserved this gift
Blue tick	    Blue background, white tick	    Another family member has reserved this gift
Unchecked	    White background, grey border	Gift is available

= 0.1.0 =
* Initial development release
* Custom gift and claim tables
* Front-end gift management
* Family list and filters
* Owner-hidden reservation status
* Optional new-gift email notifications
