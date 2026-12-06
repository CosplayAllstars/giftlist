# Family Gift Registry

**Version:** 0.2.0  
**Status:** Working development release  
**Licence:** GPL-2.0-or-later

A private WordPress front-end gift registry for family members. Logged-in users can add and manage their own gift ideas, browse other family members' lists and privately reserve gifts.

## Features

- Front-end gift submission, editing and deletion
- Combined registry, add-only and list-only shortcodes
- Filters by family member, occasion and availability, updated in place via AJAX (with a no-JavaScript fallback) and reflected in the page URL
- Private gift reservations with owner privacy protection; reserving or releasing a gift also updates in place via AJAX
- Green tick for a gift reserved by the current user
- Blue tick for a gift reserved by another family member
- Optional email notifications when a new gift is added
- Administrator CSV import with preview and validation
- Theme-inherited presentation with a dedicated plugin stylesheet
- Data retained on uninstall by default, unless deletion is explicitly enabled

## Shortcodes

- `[family_gift_registry]` - combined add form and family gift list
- `[family_gift_add]` - gift submission form only
- `[family_gift_list]` - family gift list only

All shortcodes require a logged-in WordPress user. When logged out, `[family_gift_add]` returns nothing and `[family_gift_list]` / `[family_gift_registry]` show a single login prompt, so combined pages do not duplicate the message.

## Installation

1. Back up the WordPress site and database
2. Upload the plugin ZIP through **Plugins > Add New Plugin > Upload Plugin**
3. Activate Family Gift Registry
4. Create a page for the registry and add `[family_gift_registry]`
5. Restrict access to the page to the intended family members
6. Create and manage family member accounts through WordPress
7. Configure notifications at **Settings > Family Gift Registry**

The plugin does not create or manage WordPress user accounts. Keep public registration disabled unless it is deliberately required.

## Privacy behaviour

- A gift owner can see their own gift details but cannot see whether that gift has been reserved
- Other logged-in users can see whether a gift is available or reserved
- A green tick identifies a reservation made by the current user
- A blue tick indicates that another family member has reserved the gift
- The identity of another person who reserved a gift is never displayed
- Only the gift owner or an administrator can edit or delete a gift
- A gift owner cannot reserve or release their own gift

## CSV import

Administrators can access **Settings > Import Gift Lists**.

1. Download the supplied CSV template
2. Populate it using Excel or Google Sheets, then export it as CSV
3. Upload the CSV to generate a validation preview
4. Review invalid rows and duplicate warnings
5. Confirm the import to add valid rows

The CSV must contain these six columns, in this exact order:

`USER`, `GIFT NAME`, `OCCASION`, `PRODUCT LINK`, `DESCRIPTION`, `PRICE`

- `USER` is required and must be an existing numerical WordPress user ID
- `GIFT NAME` is required and limited to 200 characters
- `OCCASION` is required and must be Christmas, Birthday or Other
- Product link, description and price are optional
- Product links must use HTTP or HTTPS
- Price must be a non-negative amount
- Maximum upload size is 5 MB
- The preview expires after 30 minutes
- Invalid rows are excluded; duplicate warnings do not prevent import
- Existing gift records are not overwritten or deleted

The importer does not create WordPress users or match usernames.

## Database tables

- `{prefix}family_gifts`
- `{prefix}family_gift_claims`

The table prefix follows the WordPress installation. Version 0.2.0 does not change the database schema.

## Development and compatibility

- PHP 7.4+
- WordPress 6.2+
- Uses WordPress database APIs, nonces, capability checks, sanitisation and output escaping
- No WooCommerce dependency
- No custom font system; the front end inherits the active theme's typography and general styling
- Plugin-specific reservation indicator styling is stored in `css/family-gift-registry.css`
- Uninstall preserves data unless the administrator explicitly enables deletion

## Testing status

Version 0.1.4 was confirmed working on the target site. Version 0.2.0 (AJAX filters and reservation toggles, plus fixes) is awaiting live testing on the target site. The plugin has not undergone an independent security audit. Maintain regular backups and test future changes before deploying them to a live site.
