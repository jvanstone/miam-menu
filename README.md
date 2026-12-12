# MiamMenu

MiamMenu is a WordPress plugin for managing food menus. It registers a **Menus** post type and menu categories, provides menu display templates and Gutenberg blocks, and includes a shortcode for featured and related menus.

## Features

- Create and categorize menus in the WordPress admin.
- Display up to three menus with `[get-menus]`; use `[get-menus featured="yes"]` to show featured menus.
- Use the **Menu Item** and **Menu details** blocks in menu content.
- Provide single-menu templates for classic and block themes.
- Preview and migrate selected legacy menu content from **Settings → MiamMenu Migration**.
- Optionally use Advanced Custom Fields (ACF) to provide an editing interface for menu fields. ACF is not required to activate the plugin or use its core features.

## Requirements

- A WordPress installation.
- PHP 8.2 or newer is recommended for development.
- [Composer](https://getcomposer.org/) for PHP dependencies and linting.
- Node.js and npm to build the editor script.
- WordPress 6.7 or newer for the plugin's block-theme single-menu templates.

## Installation and development

From the plugin directory, install PHP and JavaScript dependencies and build the editor script:

```bash
composer install
npm ci
npm run build
```

Activate **MiamMenu** from **Plugins** in the WordPress admin. ACF is optional; when installed, the plugin registers its menu fields with it.

For ongoing development, use `npm run start` to rebuild the editor script as files change.

## Project structure

- `miam-menu.php` — plugin entry point.
- `src/` — post type, menu display, block, and migration logic.
- `templates/` — single-menu templates.
- `assets/` — front-end and editor styles.
- `src/menu-options/` — editor script source.
- `build/menu-options/` — generated editor script and dependency metadata.

## Linting and formatting

| Command | What it does |
|---|---|
| `composer format` | Formats PHP with Laravel Pint. |
| `composer lint` | Checks formatting with Pint, then checks WordPress Coding Standards with PHPCS. |
| `vendor/bin/phpcbf` | Automatically fixes supported PHPCS issues. |

## Production package

Build the editor script and install only production Composer dependencies before packaging the plugin:

```bash
npm ci
npm run build
composer install --no-dev --optimize-autoloader
```

Include the generated `build/` files and `vendor/` directory in the plugin package.
