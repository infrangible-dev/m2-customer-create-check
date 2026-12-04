# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0.
- The permission of the settings is now `Infrangible_CustomerCreateCheck::config_infrangible_customercreatecheck`
  instead of the misnamed `Infrangible_RetailStore::config_infrangible_customercreatecheck`. Roles with restricted
  access need it granted again.
- The check moved from the registration controller to the creation of the account. The plugin class
  `Plugin\Customer\Controller\Account\CreatePost` is replaced by `Plugin\Customer\Api\AccountManagement`.
- Patterns are matched in UTF-8, so `.` and character classes match characters instead of bytes.
- The preset deny pattern of the names ignores the case, so web addresses in capital letters are rejected too. Stores
  that saved their own pattern keep it.

### Fixed

- The address fields of the registration form were not checked.
- An allow pattern that was no valid regular expression refused all registrations. Invalid patterns can no longer be
  saved, and stored ones are logged and ignored.
- Patterns with an unescaped slash were no valid regular expression.
- The module used the store helper of `infrangible/m2-core` without requiring it; it now reads the settings itself.

### Changed

- Accounts created through the REST, SOAP and GraphQL APIs are checked as well.
- The pattern fields explain what they expect.
- The settings are translated into 24 locales.
- The module is loaded after the modules it uses.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.

### Added

- Unit tests.
- README with the behavior, the settings, the requirements and the installation.
