# Changelog

All notable changes to Heading & Alt Guard are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), versions follow [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-02

### Added
- One H1 per page: the first H1 with content stays, every further H1 becomes an H2 (optionally with class `h1`, so the look does not change).
- Missing image alt texts are added from the image title, a readable file name or the page title; camera names (IMG_4711) and hash names are skipped.
- Decorative images (`aria-hidden="true"`, `role="presentation"`/`none`) and empty `alt=""` stay untouched unless you choose otherwise.
- Scripts, styles, comments, `pre`, `code`, `textarea`, `template` and `noscript` blocks are never changed.
- Optional prefix, maximum length and scope (whole page, only `<main>`, or only the component output - works with every template).
- Report in the plugin settings: pages without H1, with several H1 or with images lacking alt texts. Only addresses and counts are stored, no visitor data.
- English and German, Joomla 5.4 and 6.x, MySQL/MariaDB and PostgreSQL.
