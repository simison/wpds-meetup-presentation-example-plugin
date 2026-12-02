# Movies Demo

A demo WordPress plugin for the WordPress Design System meetup: the movies I've watched and rated, and my watchlist, built with WordPress's new admin building blocks:

- **[WP Build](https://www.npmjs.com/package/@wordpress/build)** (`@wordpress/build`): builds the plugin, generates its PHP registration, pages and routes.
- **WP Boot** (`@wordpress/boot`) and **WP Router** (`@wordpress/route`): a full-screen admin app with a sidebar, file-based routes, a preview canvas and the block editor.
- **Admin UI** (`@wordpress/admin-ui`): the `Page` canvas of every screen, with the plugin icon.
- **DataViews** and **DataForm** (`@wordpress/dataviews`): the lists, the settings form, the "Mark as watched" form and the movie info in the block editor's sidebar.
- **`@wordpress/ui`** components and **WPDS design tokens** (`--wpds-*`) for everything else.
- **Entity Fields API** (WordPress 7.2, in Gutenberg 24.5) and **view config API** (WordPress 7.1): a DataViews page declared in PHP.
- **Abilities API**: AI agents can read, add, edit and delete movies, and read and change settings.

## Quick start

Needs Node.js 22.13+.

```bash
npm install
```

```bash
npm run demo
```

`npm run demo` builds the plugin and starts WordPress Playground at http://127.0.0.1:9400 (no Docker needed). It installs Gutenberg from WordPress.org with WP-CLI, activates the plugin, imports the movies and logs you in. The first start takes about two minutes.

With Docker, `npm run env:start` does the same in [wp-env](https://www.npmjs.com/package/@wordpress/env) at http://localhost:8888 (`admin` / `password`).

## Scripts

| Script                                           | What it does                                             |
| ------------------------------------------------ | -------------------------------------------------------- |
| `npm run build`                                  | Build with `wp-build`.                                   |
| `npm run watch`                                  | Rebuild on changes (`wp-build --watch`).                 |
| `npm run demo`                                   | Build and start WordPress Playground with the demo data. |
| `npm run env:start` / `env:stop` / `env:destroy` | Same in wp-env (Docker).                                 |
| `npm run import`                                 | Re-run the importer in wp-env.                           |
| `npm run lint`                                   | ESLint, Stylelint (with WPDS token rules) and PHPCS.     |
| `npm run format`                                 | Prettier (`wp-prettier`) and PHPCBF.                     |
| `npm run plugin-zip`                             | Build an installable zip.                                |

PHP linting uses Composer: run `composer install` once.

## The app

The admin page "Movies" (`?page=movies`) is one WP Boot app with these routes:

| Route                   | Screen                                                                                   |
| ----------------------- | ---------------------------------------------------------------------------------------- |
| `/`                     | Redirects to `/watched`.                                                                 |
| `/watched`              | **Watched movies**: client-side SPA.                                                     |
| `/watched/$movieId`     | The same list in the list layout, with the movie in a read-only editor canvas beside it. |
| `/watchlist`            | **Watchlist**: DataViews page defined in PHP.                                            |
| `/watchlist/$movieId`   | The same list in the list layout, with the movie in the preview canvas.                  |
| `/movies/$movieId/edit` | The block editor, full screen. Clicking a preview canvas, or the Edit action, opens it.  |
| `/settings`             | Settings, with DataForm.                                                                 |

Each route is a folder in [`routes/`](routes) with a `package.json` (`route.path`, `route.page`), and optional `stage.tsx`, `route.ts` (loader, canvas, title) and styles. WP Build turns them into script modules and registers them on the `movies` page declared in `wpPlugin.pages` in [`package.json`](package.json). The menu items are registered in PHP ([`includes/admin-page.php`](includes/admin-page.php)). Their icons are set by the init module [`packages/init`](packages/init), since PHP can't pass React icons. The same init module tells the boot canvas where movies are edited.

### Two ways to build the same DataViews page

Both lists show movies in a grid by default, with a table layout too, and both can filter in several ways. They're built in two opposite ways:

**Watched movies: everything in the browser** ([`src/watched-movies.tsx`](src/watched-movies.tsx), [`src/watched-fields.tsx`](src/watched-fields.tsx))

- Fields are defined in JavaScript, including fields computed on the client. Director and decade filters are built from the movies loaded.
- All watched movies are fetched once from the REST API (`per_page: -1`).
- DataViews' `filterSortAndPaginate()` filters, sorts, searches and paginates in memory.
- Filters: my rating, rated on (before, after, between, in the past), IMDb rating, year, decade, genres (any, all, none), directors, type, runtime.

**Watchlist: declared in PHP, queried on the server** ([`includes/entity-fields.php`](includes/entity-fields.php), [`src/watchlist.tsx`](src/watchlist.tsx))

- Fields are registered with `wp_register_entity_fields()` on `wp_entity_fields_api_init` and served by `/wp/v2/entity-fields`. They're plain data. Their ids are REST paths (`meta.year`, `title.raw`) that DataViews reads without JavaScript. Elements such as the genre list come from the database.
- What PHP can't declare (the cover's `render`, genre names, rating badges) comes from the script module [`packages/watchlist-fields`](packages/watchlist-fields), registered with the fields. The page imports the modules listed by `/wp/v2/entity-fields` and merges them in, the same way the editor does ([`src/entity-view.ts`](src/entity-view.ts)).
- The default view, layouts and tabs ("Movies", "Series", "Highly rated", "Short watch") come from the `get_entity_view_config_posttype_movie` filter, served by `/wp/v2/view-config`. The default view follows the plugin settings.
- The same filter declares the `form` the block editor's sidebar renders with DataForm in the panel layout: the poster (core's featured image field, the only core field kept), list, my rating and when (for watched movies), plot, type, year, runtime, certificate, ratings and directors. The editor reads the fields from `/wp/v2/entity-fields` too, so the sidebar edits the same fields the Watchlist shows.
- Each page is queried from the REST API. Filters are sent as JSON in a `filters` parameter and translated to `WP_Query` in [`includes/view-filters.php`](includes/view-filters.php).

## Data

[`data/movies.json`](data/movies.json) is a dump of my IMDb ratings (462 titles) and watchlist (488 more), with basic IMDb information, my rating and the date I rated each one. [`data/covers/`](data/covers) has a cover image for each one (948 of them).

The importer is a WP-CLI command ([`includes/class-movies-demo-cli.php`](includes/class-movies-demo-cli.php)). It creates a `movie` post for each entry, with IMDb details as post meta and genres in the `genre` taxonomy. It adds each cover to the media library as the featured image. Re-running it updates movies, matched by IMDb id.

```bash
wp movies-demo import
```

```bash
wp movies-demo import --list=watchlist --limit=50 --skip-covers
```

```bash
wp movies-demo clear --yes
```

## Abilities

[`includes/abilities.php`](includes/abilities.php) registers these abilities in the `movies-demo` category, available at `/wp-json/wp-abilities/v1/abilities`:

| Ability                        |                                                                                                         |
| ------------------------------ | ------------------------------------------------------------------------------------------------------- |
| `movies-demo/list-movies`      | List watched movies or the watchlist, filtered by search, genre, my minimum rating or year, and sorted. |
| `movies-demo/get-movie`        | A movie with its IMDb details, my rating and when I rated it.                                           |
| `movies-demo/add-to-watchlist` | Add a movie, to watched movies when given a rating.                                                     |
| `movies-demo/update-movie`     | Rate a movie, move it between lists, or edit it.                                                        |
| `movies-demo/delete-movie`     | Trash or delete a movie.                                                                                |
| `movies-demo/get-settings`     | List the settings and their values.                                                                     |
| `movies-demo/update-settings`  | Change settings.                                                                                        |

## Access

Movies follow the capabilities of posts:

| Role                     | Can                                                                             |
| ------------------------ | ------------------------------------------------------------------------------- |
| Visitors and subscribers | Nothing: the REST API refuses movies and genres to anyone who can't edit posts. |
| Contributors             | Use the Movies app, add movies for review (pending) and edit their own drafts.  |
| Authors                  | Also publish, and edit their own published movies.                              |
| Editors                  | Also edit anyone's movies and add genres.                                       |
| Administrators           | Also change settings.                                                           |

The abilities check the same capabilities. Meta is kept to plain text that matches its schema, and title and plot are filtered like post content for anyone without `unfiltered_html`.

## Requirements

WordPress 7.1 or later and the Gutenberg plugin 24.5 or later, which has the Entity Fields API until WordPress 7.2 ships it.

## Project layout

```
movies-demo.php            Plugin bootstrap
includes/                  Post type, meta, REST query, settings, entity fields
                           and view config, admin page, abilities, WP-CLI
packages/components        Shared UI: icon, cover, rating badge (bundled)
packages/init              Init module of the page (script module)
packages/watchlist-fields  JS parts of the PHP-registered fields (script module)
routes/                    WP Build routes
src/                       Screens and helpers shared by routes
data/                      IMDb dump and covers
blueprint.json             WordPress Playground setup
.wp-env.json               wp-env setup
```
