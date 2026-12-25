# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `[Unreleased]` for upcoming features.
- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [1.3.0] - 2026.12.25

### Changed

- Updated to work with Bones `v5.5`

## [1.2.2] - 2026.12.22

### Fixed

- Fixed `composer.lock` requiring PHP `8.4`, which prevented `v1.2.1` from being installed with PHP `8.2` and `8.3`

## [1.2.1] - 2026.12.22

### Changed

- Updated minimum required version of `bones-service-rbac` to `v1.7.2`

## [1.2.0] - 2026.12.22

### Added

- Tested up to PHP v8.5
- Added optional Bones `v5.4` values to the app config file
- Added `auth.password.tfa.excluded_domains`, `auth.otp.excluded_domains` and `user.impersonation` values to the API config file. 
These are set to not change existing functionality
- Added PHPUnit tests, PHPStan analysis and a GitHub Actions workflow
- Added `.gitattributes` file

### Changed

- Updated to work with Bones `v5.4`
- Updated the minimum PHP version to `8.2`, which was already required by Bones
- Updated all dependencies
- Replaced `user.unverified_expiration` with `user.unverified` in the API config file, as used by the API service. 
Unverified users are deleted after 7 days. Set `user.unverified.expiration` to `0` to disable
- Disabled `auth.otp` and `user.verification` in the API config file when the environment is `dev`
- `deploy:app` console command ensures the Git target exists before entering maintenance mode
- `deploy:app` console command can be run from any directory
- GitHub Actions workflow ensures `composer.lock` can be installed on each supported PHP version
- Updated documentation

### Fixed

- Fixed `deploy:app` console command continuing, and returning a successful exit code, when a step failed. 
The deployment now stops, and remains in maintenance mode if already entered
- Fixed `deploy:app` console command failing to update the cache when a cached class no longer exists
- Fixed DigitalOcean deploy template failing on first deployment, by removing unnecessary maintenance mode commands from the build
- Fixed deprecated constants when using `DB_SECURE_TRANSPORT` with PHP `8.5`
- Fixed `delete-expired-buckets` scheduled job using a different default table name when `app.buckets_table` is not defined
- Fixed `composer.lock` containing a dependency which required PHP `8.4`

### Security

- `deploy:app` console command escapes the target argument
- Messages of 5xx exceptions are hidden when not in debug mode (see `app.hide_exception_messages`). 
This does not affect the API service, which already hides messages with a `500` status code
- Removed the `X-Application-Version` response header, which exposed the installed Bones version
- `APP_KEY` and `DB_PASSWORD` are encrypted when using the DigitalOcean deploy template

## [1.1.0] - 2025.03.07

### Added

- Added ability to define migrations database table name in `app.migrations_table` config value

### Changed

- Modified DigitalOcean deploy template
- Updated all dependencies

## [1.0.0] - 2025.01.09

### Added

- Initial release