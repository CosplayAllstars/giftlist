# Family Gift Registry

**Version:** 0.1.3  
**Status:** Initial development release  
**Licence:** GPL-2.0-or-later

A private WordPress front-end gift registry for family members.

## Shortcodes

- `[family_gift_registry]` - combined add form and family gift list
- `[family_gift_add]` - gift submission form only
- `[family_gift_list]` - family gift list only

All shortcodes require a logged-in WordPress user.

## Installation and first test

1. Back up the WordPress site and database
2. Upload and activate the plugin
3. Create a page named Family Gift Registry
4. Add `[family_gift_registry]` to the page
5. Create at least three test accounts
6. Add gifts under each account
7. Test owner and non-owner views, edits, deletion and Taken status
8. Configure email notifications at Settings > Family Gift Registry

Do not use real family data until the privacy and permission tests have passed.

## Privacy behaviour

- The gift owner sees gift details but not Taken status
- Other logged-in users see whether a gift is Taken
- The identity of the person who marked a gift Taken is not displayed
- Only the gift owner (or an administrator for gift management) can edit or delete a gift
- A gift owner cannot change their own Taken status

## Database tables

- `{prefix}family_gifts`
- `{prefix}family_gift_claims`

The table prefix follows the WordPress installation.

## Version control

The plugin uses Semantic Versioning. The initial test release is `0.1.0`.
Increment the patch version for backwards-compatible fixes, the minor version for backwards-compatible features, and the major version for incompatible changes.

## Development notes

- PHP 7.4+
- WordPress 6.2+
- Uses `$wpdb`, `dbDelta()`, WordPress nonces, capability checks, sanitisation and output escaping
- No WooCommerce dependency
- No custom font or colour system; the front end inherits theme styling
- Uninstall preserves data unless the administrator explicitly enables deletion

## Testing status

This package is an initial implementation. It has not yet been run against the target UWH hosting account or independently security-audited. Validate on a staging subdomain and keep backups.
