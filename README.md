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

## Releasing
1. Set `version` (and `status_version`) in `src/icms_version.php` and add the changes to `docs/changelog.txt`. Merge to the default branch.
2. On GitHub, create a new release with a new tag and publish it.
3. The `Build release zip` workflow (`.github/workflows/release-build.yml`) runs `php bin/build-release.php` and attaches `imblogging-<version>[-<status>].zip` to the release, for example `imblogging-2.0.0-RC.zip`.

The zip name comes from `src/icms_version.php`, not from the tag, so update the version before you publish the release. The zip contains `modules/imblogging/` with the module files and `docs/`.

To build the zip locally, run `php bin/build-release.php` (needs the PHP zip extension). The result is written to `dist/`. The module name is taken from the repository folder (override with `--name=<dirname>`); `--exclude=<path in src/>` leaves a file or folder out.
