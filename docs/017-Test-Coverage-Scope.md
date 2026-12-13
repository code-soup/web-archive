# Test coverage scope (Phase 5)

PHPUnit runs on every CI build (PHP 8.2 and 8.3). A Clover coverage report is generated and `bin/coverage-check.php` enforces **100% line coverage** on the agreed scope below. There are no coverage waivers.

## Scoped paths

Patterns are defined in `tests/coverage-scope.php` (single source of truth):

| Path pattern | Rationale |
|--------------|-----------|
| `includes/autoloader.php` | PSR-4-style WordPress filename autoloading |
| `includes/options/class-post-type-options.php` | Options migration and post-type enablement |
| `includes/snapshot/*.php` | Snapshot domain (entity, repository, capture, storage) |
| `includes/snapshots/class-snapshot-record.php` | Admin view model for snapshot CPT rows |

## Out of scope (for this gate)

Service providers, core bootstrapping, admin wiring, and asset-only templates remain covered by PHPCS, PHPStan, and manual smoke checks until later phases add integration tests.

## Local commands

```bash
composer test:unit
composer test:coverage
composer coverage:check
composer phpstan
```