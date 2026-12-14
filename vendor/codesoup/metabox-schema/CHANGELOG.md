# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.1] - 2026-12-13

### Removed

- Erroneous WordPress plugin bootstrap (`metabox-schema.php`) and `readme.txt` — this package is distributed via Composer only; consumers load classes through `vendor/autoload.php`.

### Changed

- Minimum PHP version is **8.2** (aligned with `composer.json` only; no standalone plugin headers).

### Documentation

- README installation is Composer-only; `docs/release-version-sync.md` uses `composer.json` as the version source of truth.

## [1.3.0] - 2026-07-05

### Added

- **Wrapper ID Generation**: All field wrappers now have auto-generated ID in format `{field-id}-wrap`
- **Custom Wrapper Classes**: New `wrapper_class` field option (supports string or array)
- **Automatic Required Class**: Wrapper automatically gets CSS class when field is required
    - Default class: `has-required`
    - Configurable via `required_class` field option
    - Global override via `default_required_class` in Renderer config
- **Help Text Position Control**: New `help_position` field option
    - Values: `'before'` (between label and field) or `'after'` (after field, default)
    - Global override via `default_help_position` in Renderer config
- **Field-Level Filters**: New WordPress filters for per-field customization
    - `codesoup_metabox_field_required_class` - Filter required class per field
    - `codesoup_metabox_field_help_position` - Filter help position per field
- **New Constants**:
    - `DEFAULT_REQUIRED_CLASS = 'has-required'`
    - `DEFAULT_HELP_POSITION = 'after'`
    - `VALID_HELP_POSITIONS = ['before', 'after']`
- **New Field Methods**:
    - `get_wrapper_id()` - Returns wrapper element ID
    - `get_wrapper_class()` - Returns combined wrapper CSS classes
    - `get_required_class()` - Returns required class name (with filter support)
    - `get_help_position()` - Returns help text position (with filter support)
- **Radio field** (`radio`) - Single selection from inline options with option allowlist validation
- **Checkbox field** (`checkbox`) - Single yes/no or agreement checkbox

### Changed

- Wrapper elements now output `id` and `class` attributes
- Help text rendering now respects `help_position` configuration
- Config sanitizer now handles `wrapper_class`, `required_class`, and `help_position`

- **Architecture**: Global defaults no longer mutate schema array
    - Defaults passed through field config instead
    - Fields resolve defaults via getter methods with fallback chain
    - Improved memory efficiency and eliminated side effects

### Fixed

- Optional fields with empty POST values now resolve schema `default` (including callables) instead of always returning an empty string
- `required` validation treats empty arrays as empty (fixes required `checkbox_group` when no boxes are selected)
- `checkbox_group` submitted values are validated against defined `options`
- `min` / `max` on `checkbox_group` use selection count instead of string length
- `label` and `help` display field types are excluded from validation
- `checkbox_group` checked state normalizes stored values to strings for reliable comparison

### Documentation

- Added `docs/wrapper-features-summary.md` - Complete implementation guide
- Added `docs/wrapper-features-examples.md` - Usage examples
- Added `docs/radio-checkbox-fields.md` and `docs/radio-checkbox-example.php`
- Updated README with wrapper features, `radio` / `checkbox` field types, and filter examples
- Updated all skills documentation
- Updated `docs/extend-renderer.php` example

## [1.2.1] - 2026-06-29

- Checkbox group bugfixes

## [1.2.0] - 2026-05-30

### Added

- Checkbox group field type with multiple selection support
- `codesoup_metabox_schema_sanitize_default` filter for custom field type sanitization

### Fixed

- Entity method resolution now takes precedence over callable resolution
- When field value is a string like 'get_post_types', entity method resolution occurs before callable resolution
- Prevents conflicts when a global function exists with the same name as an entity method
- Ensures entity methods (e.g., `$entity->get_post_types()`) take precedence over global functions (e.g., WordPress core's `get_post_types()`)

## [1.1.0] - 2026-04-25

### BREAKING CHANGES

**Custom field registration now instance-based**

Before: `Field_Factory::register_field_type()` (static, global state)
After: `$renderer->register_field_type()` (instance, isolated)

Why: Prevents plugin conflicts. Static registry = last registration wins.

Migration:

```php
// Old
Field_Factory::register_field_type( 'type', Class::class );
Renderer::render( $config );

// New
$renderer = new Renderer();
$renderer->register_field_type( 'type', Class::class );
$renderer->render_fields( $config );
```

### Added

- Instance-based field registration - Prevents plugin conflicts
- Optgroup support for select fields
- Field name/prefix validation - Alphanumeric, hyphens, underscores only
- HTML field custom allowlist - Configurable wp_kses tags

### Changed

- Renderer::render_fields() now public (was protected)
- Validator::validate_value() renamed to has_validation_errors()
- Field IDs force dashes (underscores converted)

### Security

- Added escaping to wrapper tags, select options, attributes
- Replaced inline styles with CSS classes

### Fixed

- Injection prevention: Type validation for field config values
- Optgroup handling in select field sanitization and validation
- Grid auto-close now triggers WP_DEBUG notice
- Number sanitization preserves integer type

### Removed

- Field_Factory::register_field_type() and static custom field registry (BREAKING)
- Unused Select_Field methods and Constants

### Performance

- Form buffering optimization (1 buffer per form vs per field)
- Config sanitizer singleton pattern
- Removed unnecessary function calls

## [1.0.0] - 2026-03-14

### Added

- Field_Factory class for creating field instances
- Abstract_Field base class for all field types
- Dedicated field classes: Input_Field, Textarea_Field, Select_Field, Media_Field, WP_Editor_Field, HTML_Field, Label_Field, Help_Field
- Media field with WordPress media library integration
- HTML field for custom content display
- Label and Help field types
- Constants: DEFAULT_GRID_CLASS, DEFAULT_DATE_FORMAT, RESERVED_ATTRIBUTES
- Media field assets (CSS/JS) in field subdirectories
- Template structure with subdirectories (input/template.php, etc.)

### Changed

- PHP 8.1+ required
- Template structure uses subdirectories
- Field assets organized in field-specific folders
- Method names follow WordPress snake_case convention
- Grid class now configurable via get_grid_class() method

### Fixed

- XSS vulnerability in field attributes
- DRY violations and code duplication
- Error handling in Value_Resolver trait
- Float comparison precision issues
- WPCS violations

## [0.0.4] - 2026-02-28

### Added

- Constants class - centralized package constants
- Config_Sanitizer class - configuration sanitization
- String_Formatter class - string formatting utilities
- Value_Resolver trait - shared value resolution logic
- Terminology section in README
- Advanced Usage section in README
- Package Architecture section in README
- utility-classes Agent Skill

### Changed

- Field class now uses Value_Resolver trait and Config_Sanitizer
- Validator class now uses Value_Resolver trait and String_Formatter
- All utility class names use WordPress underscore convention
- Updated all documentation with new architecture
- Enhanced Requirements section with WordPress functions list
- Improved Extending Classes section with utility class examples

### Fixed

- Removed dead code in Validator::resolve_default()
- Removed duplication between Field and Validator classes
- Date validation now uses strict DateTime::createFromFormat()
- URL validation now uses wp_http_validate_url() for consistency
- Reserved keyword warning for $default parameter
- Field constructor now uses array_key_exists() instead of isset() to allow null entity values
- Field class now references Constants:: instead of self:: for package constants

## [0.0.3] - 2026-02-07

### Changed

- Improved `Field::resolveValue()` method with better type safety and callable handling
- Refactored value resolution logic to handle callables, entity methods, and static values more reliably

### Added

- Added comprehensive "Field Values" section to README explaining four value resolution approaches
- Added "How Value Resolution Works" section to README with detailed examples
- Added `value` property examples to all example files
- Added inline comments to `Field::resolveValue()` method for clarity
- Added entity wrapper examples in WordPress metabox implementation

### Fixed

- Fixed type safety issue in `Field::resolveValue()` where `trim()` was called on non-string values
- Fixed null-safe entity access in `Field::resolveValue()` to prevent notices
- Fixed callable detection to properly handle closures, array callables, and invokable objects

## [0.0.2] - 2026-02-07

### Changed

- **Breaking**: Changed all `private` methods to `protected` in `Validator` class to enable extensibility
- **Breaking**: Changed all `private` methods to `protected` in `Field` class to enable extensibility
- **Breaking**: Refactored `Renderer` class to support extensibility with protected instance methods

### Added

- Added `protected renderFields()` method to `Renderer` class
- Added `protected renderField()` method to `Renderer` class
- Added `protected createField()` method to `Renderer` class
- Added `protected openGrid()` method to `Renderer` class
- Added `protected closeGrid()` method to `Renderer` class
- Added `protected handleRenderError()` method to `Renderer` class
- Added `docs/extend-validator.php` demonstrating custom validation rules
- Added `docs/extend-renderer.php` demonstrating custom rendering with Bootstrap integration
- Added "Extending Classes" section to README.md with documentation and examples

### Fixed

- Fixed `Validator::isEmptyValue()` incorrectly treating `0` and `'0'` as empty values
- Fixed `sanitizeByType()` using `absint()` which did not handle negative numbers or decimals correctly

## [0.0.1] - 2026-02-01

### Added

- Initial release
- Core `Validator` class for schema-based validation and sanitization
- Core `Field` class for field rendering
- Core `Renderer` class for form rendering
- Template system with overridable templates
- Support for text, email, url, number, textarea, and select field types
- Validation rules: required, min, max, pattern, options, format, custom callbacks
- Sanitization by type with callback support
- WordPress integration examples
- Custom template examples
- Basic usage examples
- Comprehensive README documentation
