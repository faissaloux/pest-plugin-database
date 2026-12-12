## [Unreleased](https://github.com/faissaloux/pest-plugin-database/compare/v0.4.0...main)

## [v0.4.0](https://github.com/faissaloux/pest-plugin-inside/compare/v03.0...v0.4.0) - 2026-12-12
* Support `pest5` by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/6
* Support `php8.5` by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/7
* Support `laravel13` by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/8
* Support `php8.6` by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/9
* Tests by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/10
* Rector config by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/11
### Changed
* `->tables->toBe()` to `->tables->toContain()` by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/10

## [v0.3.0](https://github.com/faissaloux/pest-plugin-inside/compare/v0.2.0...v0.3.0) - 2026-04-30
### Added
* Connection by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/4

## [v0.2.0](https://github.com/faissaloux/pest-plugin-inside/compare/v0.1.0...v0.2.0) - 2026-03-05
### Added
* Support Postgresql by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/1
### Changed
* `->tables->...` by @faissaloux in https://github.com/faissaloux/pest-plugin-database/pull/2

## v0.1.0 - 2026-02-21
### Added
Add expectations by [@faissaloux](https://github.com/faissaloux).
* `expect()->driver->toBe('mysql')`
* `expect()->database->toBe('database')`
* `expect()->database->toContainTables(['users', 'posts'])`
* `expect()->database->toContainTablesCount(9)`
