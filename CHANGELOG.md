# Changelog

Releases before 2.2.0 are listed under
[GitHub releases](https://github.com/ethz-let/moodle-quizaccess_sebserver/releases).

## Unreleased

### Changed

- `composer.json` is rewritten. It now requires `moodle/composer-installer`, which places the plugin in the Moodle
  directory. The README describes the installation with Composer.

## 2.2.0-sebversion (2026-12-23)

Read [UPGRADING.md](UPGRADING.md) before you install this release.

### Added

- Support for Moodle 5.3.
- Setup page and command-line script that prepare the web service access (role, service account and token) and test the
  connection in both directions. A notice after the installation leads to them.
- Setting **Check the TLS certificate of SEB Server**. It is on for new installations.
- Description of the transmitted personal data for the Moodle privacy API.
- Operations guide, screenshots, and automated tests of the web services.

### Changed

- `quizaccess_sebserver_set_exam_data` and the upload of the configuration require `mod/quiz:manage` in the quiz. The list
  of backups requires `moodle/backup:downloadfile`.
- `quizaccess_sebserver_get_exams` accepts only conditions that compare the documented fields with plain values.
- The plugin settings show only the last four characters of the connection token.

### Fixed

- `quizaccess_sebserver_get_exams` failed on Moodle 5.3, and on PHP 8 when no course was given.
- A failed course backup deleted the destination of the automated backups in the site settings.
- The backup of a single quiz caused PHP warnings.
- Configurations that were received at the same time could be mixed up.
- Uploaded configuration files were not stored correctly.
- Browser exam keys could not be set when SEB Server sent no config keys.
- White backgrounds in the dark mode of Moodle 5.3.
- Version rules without a patch number, such as `Win.3.9.min`, caused PHP warnings. `macOS.3.4.eq` now accepts and
  `macOS.3.4.ne` refuses a client that reports version 3.4.
