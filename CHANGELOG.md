# Changelog

## 0.1.4 - Minor release

- Added a dedicated frontend stylesheet at `css/family-gift-registry.css`
- Added distinct reservation indicators: green for the current user's reservation and blue for another family member's reservation
- Added explanatory tooltips to reservation indicators
- Preserved the rule that gift owners cannot see reservation status for their own gifts
- Enqueued the stylesheet using the plugin version for cache invalidation
- Updated plugin documentation and release metadata
- No database schema changes

## 0.1.3 - Minor release

- Added administrator CSV import for gift lists
- Added downloadable CSV template
- Added upload validation and import preview
- Added row-level validation and duplicate warnings
- Added confirmation step before importing valid rows
- Existing gift records are not overwritten or deleted by imports

## 0.1.2 - Minor release

- Added tooltips to reservation checkboxes

## 0.1.1 - Minor release

- Added colour-coded reservation checkboxes
- Green indicates a reservation made by the current user
- Blue indicates a reservation made by another family member

## 0.1.0 - Initial development release

- Added custom database tables for gift records and reservations
- Added front-end gift submission, editing and deletion
- Added family gift list with member, occasion and availability filters
- Added reservation status with owner privacy protection
- Added optional email notifications for new gift submissions
- Added administrator settings for notifications and uninstall data retention
- Added translation-ready strings and theme-inherited presentation
- Added uninstall handler that preserves data by default

## Current limitations

- Occasions are fixed to Christmas, Birthday and Other
- The registry uses a single reserved/taken state, not separate reserved and purchased states
- Claimant identity is not displayed in the front end
- Email notifications use `wp_mail()` and depend on working site email delivery
- User account creation and family membership are managed by WordPress
- The plugin has not undergone an independent security audit
