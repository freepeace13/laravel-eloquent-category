# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package follows [Semantic Versioning](https://semver.org).

## [Unreleased]

## [0.2.0] - 2027-01-01

### Changed
- Category names only need to be unique within a cluster, so two models can use the same name. Categories now store their `cluster`.

### Added
- CI runs on MySQL and PostgreSQL as well as SQLite.

### Upgrading from 0.1.0

This release needs a new migration, which fills in the cluster of existing categories:

```bash
php artisan vendor:publish --provider="EloquentCategory\EloquentCategoryServiceProvider" --tag=migrations
php artisan migrate
```

## [0.1.0] - 2027-01-01

First tagged release. The entries below are relative to the untagged 2020 code.

### Changed
- Requires PHP 8.3+ and Laravel 12 or 13 (previously PHP 7.2 and Laravel 7).
- `CategoryRepository` requires a cluster name or model class.
- `getTree()` returns every level of the cluster instead of only the first.
- `getCollection()`, `getTree()` and `allInDepth()` return categories in tree order.

### Fixed
- `category()` and the per-cluster relations use the `categorizations` table that the migration creates.
- `setCategory()` throws `CategorizableException` for unassignable or unknown categories instead of a fatal error.
- `whereCategory()` matches nothing for an unknown category instead of failing.
- `CategoryRepository::create()` rejects unknown parents and the root of another cluster.
- The `CategoryExists` rule works, and both rules fail validation for unknown or malformed values instead of erroring.
- `allInDepth()` works on SQLite.
- `categories:sync` handles clusters without a `source_path`.
- The default `source_path` resolves to the bundled `products.json`.

### Removed
- The migration no longer drops an existing `categories` table.

### Added
- MIT license, Pest test suite, Pint, Larastan, and CI on PHP 8.3–8.5 with Laravel 12–13.

[Unreleased]: https://github.com/freepeace13/laravel-eloquent-category/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/freepeace13/laravel-eloquent-category/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/freepeace13/laravel-eloquent-category/releases/tag/v0.1.0
