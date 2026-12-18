# MiamMenu

MiamMenu is a WordPress plugin for managing food menus. It registers a **Menus** post type and menu categories, provides single-menu templates for classic and block themes, Gutenberg blocks, and a shortcode for featured and related menus.

## Features

- Create and categorize menus in the WordPress admin.
- Show featured or related menus with the **Featured menus** block or the `[get-menus]` shortcode. Both use the same renderer and produce the same markup and CSS.
- Build menu content with the **Menu item** block (a heading, description and price grouped together).
- Show price, description, minimum order, salads and bread options with the **Menu details** block (used in the single-menu template).
- Single-menu templates for block themes (Site Editor) and classic themes (PHP).
- Preview and migrate selected legacy menu content from **Settings → MiamMenu Migration**.
- Optionally use Advanced Custom Fields (ACF) to provide an editing interface for menu fields. ACF is not required to activate the plugin or use its core features.

## Featured and related menus

Use whichever fits your theme; the output is identical.

| Where | How |
|---|---|
| Block editor (any theme) | Insert the **Featured menus** block. Options: featured only, number of menus (1–12), heading. |
| Classic templates, widgets, classic editor | `[get-menus]` or `[get-menus featured="yes"]` |

Both list up to three menus by default. On a single menu page they show **Related Menus** from the same category instead, and exclude the current menu. The editor preview can't show related menus because it isn't on a single menu page.

## Theme support

The plugin picks the single-menu template by theme type:

| Theme | Single menu page | Featured menus |
|---|---|---|
| Block theme (WordPress 6.7+) | `templates/single-menu.html`, registered as the **MiamMenu Single Menu** template, using the theme's header and footer | Featured menus block, already in the template |
| Classic theme | `templates/single-menu.php` | `[get-menus]`, already in the template |

- WordPress **6.7 or newer** is only needed for the block-theme template (`register_block_template`). On older versions a block theme shows an admin notice. Classic themes don't use that function.
- The blocks themselves work in the editor of any theme, including classic ones.
- **Classic themes:** a `single-menus.php` in your theme takes priority over the plugin's template. Remove or rename it to use the plugin's.
- **Unmigrated menus:** if a menu has no editor content, both templates fall back to the legacy ACF `menu` field.
- **Classic Editor plugin:** blocks and migrated block content need the block editor. With the Classic Editor plugin active, use the shortcode, and don't edit migrated menus there.
- To preview the PHP template on a block theme, an administrator can add `?miam-menu-template=php` to a single menu URL.

## Requirements

- A WordPress installation.
- PHP 8.2 or newer is recommended for development.
- [Composer](https://getcomposer.org/) for PHP dependencies and linting.
- Node.js and npm to build the editor scripts and CSS.
- WordPress 6.7 or newer for the block-theme single-menu template (see above).

## Installation with Composer

The plugin is a private package (`jvanstone/miam-menu`, type `wordpress-plugin`), installed from its GitHub repository. The compiled `build/` and `assets/css/` files are committed, so no npm build is needed on the site.

In the site's `composer.json`, add the repository, the installer path for plugins and the requirement:

```json
{
  "repositories": [
    { "type": "vcs", "url": "git@github.com:jvanstone/miam-menu.git" }
  ],
  "require": {
    "jvanstone/miam-menu": "^1.0"
  },
  "extra": {
    "installer-paths": {
      "wp-content/plugins/{$name}/": ["type:wordpress-plugin"]
    }
  },
  "config": {
    "allow-plugins": {
      "composer/installers": true
    }
  }
}
```

Then run `composer update jvanstone/miam-menu` (or `composer require jvanstone/miam-menu:^1.0`) and activate **MiamMenu** in the WordPress admin.

- Change `wp-content/plugins/` if the site uses another layout (for example `web/app/plugins/` on Bedrock).
- Composer needs read access to the private repository: an SSH deploy key, or a GitHub token (`composer config github-oauth.github.com <token>`, kept out of version control). On Platform.sh, add the key or token to the project as well.
- Versions come from git tags (`v1.0.0`, `v1.1.0`, ...). Tag a new release after pushing changes, and rebuild and commit `build/` and `assets/css/` first.
- When installed this way the plugin has no `vendor/` of its own; it uses the site's Composer autoloader.

## Installation and development

From the plugin directory, install PHP and JavaScript dependencies and build:

```bash
composer install
npm ci
npm run build
```

Activate **MiamMenu** from **Plugins** in the WordPress admin. ACF is optional; when installed, the plugin registers its menu fields with it.

For ongoing development, use `npm run start` to rebuild the editor scripts as files change. CSS is compiled separately with `npm run build:css`.

## Build outputs

| Command | Output |
|---|---|
| `npm run build:js` | `build/menu-options/` (menu settings panel and Menu item block), `build/featured-menus/`, `build/menu-details/`, each with an `index.js` and `index.asset.php` |
| `npm run build:css` | `assets/css/frontend.css`, compiled from `assets/scss/` |

`build/` and `assets/css/frontend.css` are committed and must be rebuilt after changing `src/*/index.js` or `assets/scss/`. If a build folder is missing, its block still registers but the editor can't load it.

## Styles

All styles come from one compiled stylesheet, `assets/css/frontend.css`, registered once as `miam-menu-frontend` (`src/Assets.php`). The shortcode, the single-menu templates and the blocks all use that handle, so the front end and the editor load the same CSS. Edit the SCSS, not the compiled file. Styles use `:where()` so a theme can override them easily.

## Filters

| Filter | Purpose |
|---|---|
| `miam_menu_fallback_image` | Image (`['src' => ..., 'alt' => ...]`) for featured/related menus without a featured image. |
| `miam_menu_contact_url` | URL of the contact button in the menu details. |
| `miam_menu_salads_url` | URL of the salads page linked in the menu details. |

## Project structure

- `miam-menu.php` — plugin entry point.
- `src/` — post type, menu display, block registration, assets and migration logic.
- `src/blocks/*/block.json` — block definitions (Menu item, Menu details, Featured menus).
- `src/menu-options/`, `src/featured-menus/`, `src/menu-details/` — editor script sources.
- `templates/` — single-menu templates (PHP and block) and the shared featured-menus markup.
- `assets/scss/` — SCSS source; `assets/css/` — compiled and editor CSS.
- `build/` — generated editor scripts and dependency metadata.

## Linting and formatting

| Command | What it does |
|---|---|
| `composer format` | Formats PHP with Laravel Pint. |
| `composer lint` | Checks formatting with Pint, then checks WordPress Coding Standards with PHPCS. |
| `vendor/bin/phpcbf` | Automatically fixes supported PHPCS issues. |

## Production package

Build the editor scripts and CSS and install only production Composer dependencies before packaging the plugin:

```bash
npm ci
npm run build
composer install --no-dev --optimize-autoloader
```

Include the generated `build/` files, `assets/css/` and `vendor/` directory in the plugin package.
