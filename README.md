[![License](https://img.shields.io/github/license/ImpressCMS/impresscms-module-imblogging.svg?maxAge=2592000)](docs/license.txt)
[![GitHub release](https://img.shields.io/github/release/ImpressCMS/impresscms-module-imblogging.svg?maxAge=2592000)](https://github.com/ImpressCMS/impresscms-module-imblogging/releases)
[![This is ImpressCMS module](https://img.shields.io/badge/ImpressCMS-module-F3AC03.svg?maxAge=2592000)](https://impresscms.org)

# imBlogging
A simple blogging module for ImpressCMS 1 & 2 that works in conjunction with the imTagging module for categorizing your posts. You can set a future date for publishing to schedule when a post will be visible. And, beginning with version 1.2.0, you can set permissions on who can view posts and customize content for different groups of members.

## Repository structure
- `src/` — the module files (copy the contents of this folder to `modules/imblogging/`)
- `docs/` — documentation, changelog, license and installation notes

## How to install
Copy the contents of the `src/` folder to `modules/imblogging/` in your ImpressCMS installation. Then go to the 'Modules' tab in the administration panel and install the module.

## Building a release
Run `php bin/build-release.php` (requires the PHP zip extension). The script derives the module name from the repository folder (override with `--name=<dirname>`) and the version from `src/icms_version.php`, and writes `dist/<name>-<version>.zip`.
