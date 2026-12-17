# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.1.2] - 17 December 2026
### Fixed
- Autocommitting common files [skip ci]

## [3.1.1] - 16 December 2026
### Fixed
- Always pass store scope to scopeConfig reads

## [3.1.0] - 08 December 2026
### Added
- Invalid IP patterns (like 192.168.1.*, 192.168.1.0/33 or a reversed range) are now rejected with an error message when saving a rule, instead of being silently skipped

### Fixed
- Trusted proxies written in a different notation (uppercase, expanded or IPv4-mapped IPv6) were not recognized
- Require yireo/magento2-salesblock2 2.3.0 or newer, which provides the rule validation interface used by this module

## [3.0.0] - 25 November 2026
### Changed
- BREAKING: No longer overrides Magento's RemoteAddress to trust X-Forwarded-For globally, which let visitors fake their IP and weakened core features (maintenance allowlist, CAPTCHA, rate limits); stores behind a reverse proxy must now configure RemoteAddress themselves (see README)
- Drop PHP 8.1 support, add PHP 8.5 support
- Declare magento/framework dependency and Magento_Backend module sequence

### Added
- New "Trusted proxies" setting: X-Forwarded-For is only used when the request comes from a listed proxy IP, read from the right
- IPv6 range matching and recognition of alternative notations of the same IP (case, zero compression, IPv4-mapped)
- Documentation of the IP pattern syntax, wildcards and the trusted proxies setting

### Fixed
- Visitors could bypass IP rules by faking the X-Forwarded-For header
- An invalid IP range (like 10.0.0.0/33) caused an exception on add-to-cart and checkout for every visitor
- The customer message revealed the configured blocklist pattern; it now shows a generic message with the visitor's own IP
- A cached IP could be reused across requests on long-running app servers, and any code could overwrite the detected IP via setIp()

## [2.1.3] - 26 November 2026
### Security
- Backport of security advisory YIREO-SALESBLOCK2-BY-IP-2026-001 from 3.0.0

### Fixed
- Visitors could bypass IP rules by faking the X-Forwarded-For header: the global RemoteAddress override is removed, which also restores Magento core features relying on RemoteAddress (maintenance allowlist, CAPTCHA, rate limits); stores behind a reverse proxy must configure the new "Trusted proxies" setting (see README)
- An invalid IP range (like 10.0.0.0/33) caused an exception on add-to-cart and checkout for every visitor
- The customer message revealed the configured blocklist pattern; it now shows a generic message with the visitor's own IP
- A cached IP could be reused across requests on long-running app servers, and any code could overwrite the detected IP via setIp()

### Added
- New "Trusted proxies" setting: X-Forwarded-For is only used when the request comes from a listed proxy IP, read from the right
- IPv6 range matching and recognition of alternative notations of the same IP

## [2.1.2] - 21 November 2025
### Fixed
- Switch from wikimedia/ip-set to wikimedia/ip-utils [#3 @Krinkle]

## [2.1.1] - 10 April 2024
### Fixed
- Rename RuleMatch namespace because of compat PHP 8.2

## [2.1.0] - 25 April 2022
### Added
- This CHANGELOG

### Removed
- Removed unneeded module version

## [2.1.0] - 16 April 2022
### Fixed
- Remove PHP dep from composer
- PHP 8 compatibility (and therefore Magento 2.4.4)

Previous versions were not added to CHANGELOG
