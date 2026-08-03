# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Official Emailchef WordPress plugin (slug: `emailchef`). It syncs form submissions from popular form plugins (Contact Form 7, WPForms/WPForms Lite, Elementor/Elementor Pro, Jetpack, Fast Secure Contact Form) into Emailchef lists as contacts. Structured on the WordPress Plugin Boilerplate (WPPB): an `Emailchef_Loader` collects hooks, the core `Emailchef` class (includes/class-emailchef.php) wires everything together in `define_admin_hooks()` / `define_public_hooks()`.

## Commands

There is no asset build, no tests and no PHP linting configured. CSS/JS in `admin/css` and `admin/js` are plain hand-written files; PHP is loaded directly by WordPress.

Toolchain: Node 20 (`.nvmrc`) + pnpm 9 (pinned via `packageManager`, use through corepack: `corepack enable` once, then plain `pnpm` works). It only exists for the dev environment and WP-CLI helper scripts — nothing compiles.

## Local dev environment (wp-env)

`@wordpress/env` (needs Docker) spins up WordPress with the plugin mounted and activated; config in `.wp-env.json` (PHP 8.2, `WP_DEBUG` on).

```bash
pnpm install
pnpm run env:start    # http://localhost:8888 — admin: admin/password
pnpm run env:stop
pnpm run env:destroy  # remove containers + volumes
pnpm run env:cli ...  # WP-CLI inside the container, e.g. pnpm run env:cli option get emailchef_settings
```

## Release / versioning

Releases are driven by **conventional commits** (`feat:`, `fix:`, …) via `commit-and-tag-version`:

```bash
pnpm run release:dry   # preview: next version + changelog (no side effects)
pnpm run release       # bump versions, update changelogs, commit, create tag
git push --follow-tags origin master   # push manually — this triggers the WP.org deploy
```

`pnpm run release` computes the next semver from commits since the last tag and updates every version location in one commit: the `Version:` header in `emailchef.php`, `Stable tag:` in `.wordpress-org/readme/README.md`, `package.json`, and `CHANGELOG.md`. It also regenerates the user-facing `== Changelog ==` entry in the WP.org readme from the conventional commits (via `scripts/patch-version.sh`, hooked as the `postbump` lifecycle script). Config is in `.versionrc.js`; the custom updaters live in `scripts/version-updaters/`. Tags are plain versions with no `v` prefix (e.g. `3.5.2`). Never bump versions by hand.

`scripts/patch-version.sh` can still be run standalone, e.g. `--tested-up 7.0` to update `Tested up to:` or `--changelog "<text>"` to override the auto-generated readme entry (run before `pnpm run release`, or re-run after and amend).

Deployment to the WordPress.org SVN repo happens automatically via GitHub Actions (`.github/workflows/deploy.yml`) when a git tag is pushed; the same workflow attaches the deployed zip to a GitHub release for the tag. A package check workflow (`.github/workflows/build.yml`) runs on every PR and uploads the zip as an artifact. `.distignore` controls what is excluded from the deployed zip (dev files like `CLAUDE.md`, `CHANGELOG.md`, `scripts/`, `.claude/` are excluded).

## Architecture

### Bootstrap (emailchef.php)

Defines `EMAILCHEF_PLUGIN_FILE_PATH` / `EMAILCHEF_PLUGIN_PATH`, loads the vendored Emailchef PHP library (`lib/emailchef/vendor/autoload.php`), registers activation/deactivation hooks and runs the `Emailchef` core class. Activation schedules a daily `check_emailchef_credentials` cron event (cleared on deactivation) that validates the stored API credentials and wipes them (setting the `emailchef_invalid_credentials_notice` flag) on a 401.

### Form drivers (includes/drivers/)

`Emailchef_Drivers_Forms::getAll()` returns one driver instance per supported form plugin; each extends `Emailchef_Drivers_Forms_Abstract` (`isActive()`, `getForms()`, `getFormFields()`, `intercept()`, `sendSubmission()`). On `define_public_hooks()` every active driver's `intercept()` registers the plugin-specific submission hook; captured submissions are mapped to Emailchef list fields and sent through the API library. Per-form mapping config is stored (JSON-encoded) in the `emailchef_forms` option, managed by `Emailchef_Forms_Option`.

To support a new form plugin: add a driver class in `includes/drivers/forms/`, extend the abstract class, and register it in `Emailchef_Drivers_Forms::getAll()`.

### API library (lib/emailchef/)

Vendored PSR-4 library (`EMailChef\` namespace, Composer autoloader committed). `Service\ApiService::call()` wraps the WordPress HTTP API (`wp_remote_request()`) against `https://app.emailchef.com` (endpoint overridable with the `emailchef_endpoint_url` filter), authenticating with `consumerKey`/`consumerSecret` headers; the JSON response body is decoded to objects and returned as `['body' => ..., 'code' => ...]`, and connection failures throw `\Exception`. One class per API operation in `Command/Api/` (e.g. `GetListsCommand`, `CreateContactCommand`, `ImportContactsCommand`). Don't hand-edit `lib/emailchef/vendor/`.

### Admin (admin/class-emailchef-admin.php)

Single class holding the menu (`emailchef` top-level page — shows the settings page until credentials are configured, the forms page afterwards), the settings registration (`emailchef_settings` option: `consumer_key`, `consumer_secret`), the invalid-credentials admin notice, and the AJAX endpoints (`emailchef_check_login`, `emailchef_disconnect`, `emailchef_forms_form`). Page markup lives in `admin/partials/`.

### Options

- `emailchef_settings` — `consumer_key`, `consumer_secret`.
- `emailchef_forms` — JSON-encoded per-driver, per-form field mappings.
- `emailchef_invalid_credentials_notice` — flag set when the daily credential check gets a 401.

## Translations

- All user-facing strings go through `__()`/`_e()` with the `emailchef` text domain.
- Translations are delivered as automatic language packs from translate.wordpress.org (GlotPress), keyed on the `Text Domain` plugin header (`load_plugin_textdomain()` is deliberately not called). The `languages/` catalog (`emailchef.pot`, legacy `it_IT` files) is regenerated with `pnpm run makepot` (wraps `wp i18n make-pot`; requires the `wp` binary — not installed by default).

## Conventions

- Code style is WordPress-flavored PHP as in existing files; match the surrounding file.
- Commit messages follow conventional commits (`feat:`, `fix:`, `chore:`, …) — the release changelog is generated from them.
- Everything written to the repo or GitHub is in **English**: PR titles and bodies, commit messages, code comments, and docs — regardless of the language used in conversation.
