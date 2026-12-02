# Heading & Alt Guard

Keeps exactly one H1 per page and adds missing image alt texts, with a report in the backend.

Search engines and screen readers expect one main heading per page and a text alternative for every meaningful image. In real Joomla sites both go wrong all the time: a template puts the logo in an H1, a module adds another, editors paste images without alt text. Heading & Alt Guard fixes the output on the fly - and tells you which pages to fix at the source.

## Features

- **One H1 per page** - the first H1 with content stays, every further H1 becomes an H2. With *Keep the look* it gets the class `h1`, so Bootstrap-based templates show it exactly as before.
- **Missing alt texts** - taken from the image title, a readable file name (`observatory-at-night.jpg` → "Observatory at Night") or the page title. Camera names like `IMG_4711` and hash names are skipped.
- **Respects decorative images** - `aria-hidden="true"`, `role="presentation"` and empty `alt=""` stay untouched (unless you switch that on).
- **Safe** - scripts, styles, comments, `pre`, `code`, `textarea`, `template` and `noscript` are never changed; only HTML pages in the frontend are processed. Alt texts can be limited to the content area (component output), so header, menus and modules stay as they are.
- **Report** - lists pages without H1, with several H1 or with images lacking alt texts. A page disappears as soon as it is in order. Only addresses and counts are stored, no visitor data.

- Joomla 5.4 and 6.x, PHP 8.1 or newer, MySQL/MariaDB or PostgreSQL
- Languages: English, German
- License: GNU GPL v2 or later

## Installation

Download the package from https://ssk-extensions.de/extensions/heading-alt-guard and install it under *System → Install → Extensions*. The plugin is enabled after installation.
New versions are offered automatically under *System → Update → Extensions*.

## Development

- `php ../baukasten/pruefen.php .` – release checks (JED rules and our own rules)
- `php ../baukasten/bauen.php .` – builds `dist/pkg_headingaltguard-<version>.zip` plus the update server files

## License and liability

Copyright (C) 2026 SSK-Extensions (Schule für mittelalterlichen Schwertschaukampf UG). Released under the GNU General Public License version 2 or later, see [LICENSE.txt](LICENSE.txt).

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. Downloads from ssk-extensions.de are additionally subject to our [License Agreement and Disclaimer](https://ssk-extensions.de/en/license-and-liability) - see [DISCLAIMER.txt](DISCLAIMER.txt). Please back up your website before installing or updating. Security issues: https://ssk-extensions.de/en/security

Made by **SSK-Extensions** - https://ssk-extensions.de
