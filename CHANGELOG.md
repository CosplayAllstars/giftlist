## 0.1.4 - Minor release
- Added a dedicated frontend stylesheet for the reservation indicators
- Displayed a green tick for gifts reserved by the current user
- Displayed a blue tick for gifts reserved by another family member
- Preserved reservation privacy for gift owners
- No database changes

# Changelog
## 0.1.3 - Minor release
- Added csv import function

## 0.1.2 - Minor release
- Added tooltip to TAKEN check boxes 

## 0.1.1 - Minor release
- Added colour variations to TAKEN check boxes 

## 0.1.0 - Initial development release

- Added custom database tables for gift records and reservations
- Added front-end gift submission, editing and deletion
- Added family gift list with member, occasion and availability filters
- Added reservation status with owner privacy protection
- Added optional email notifications for new gift submissions
- Added administrator settings for notifications and uninstall data retention
- Added translation-ready strings and theme-inherited presentation
- Added uninstall handler that preserves data by default

## Known limitations

- Occasions are currently fixed to Christmas, Birthday and Other
- The first release uses a single Taken state, not separate reserved and purchased states
- No claimant identity is displayed in the front end
- Email notifications use wp_mail and depend on working site email delivery
- User account creation and family membership are managed by WordPress
- The plugin requires functional testing on the target hosting environment before wider use
