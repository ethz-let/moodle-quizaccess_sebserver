# Changelog

Releases before 2.2.0 are listed under
[GitHub releases](https://github.com/ethz-let/moodle-quizaccess_sebserver/releases).

## 2.3.0-sebversion (unreleased)

Read [UPGRADING.md](UPGRADING.md) before you install this release.

### Added

- A separate account and token for an exam portal that creates and downloads course backups. The setup page and
  `cli/setup.php --account=backup` create it. The setting **Course categories for backups** limits it to exam courses.
- The setup page and `cli/setup.php --check` compare the rights of each account with the rights it needs, and name those that
  are missing or not needed. This includes accounts that were created by hand.
- The setup can limit a token to IP addresses.
- If SEB Server registers another address, Moodle keeps the known one until an administrator approves the change. The
  administrators receive an email.
- Changes that SEB Server makes to the connection and to quizzes, and the use of backups, appear in the Moodle log.
- Errors of SEB Server are explained: what happened, the likely reason, and what to do. The original message is kept for
  support. Students see a short text that tells them whom to ask.

### Changed

- The role of SEB Server has 5 instead of 16 capabilities.
- SEB Server can look up only the participants of courses that contain a quiz with SEB Server.
- Requests of SEB Server that would remove the protection of a quiz are refused while students are working on it, and for
  quizzes that SEB Server does not manage.
- Links for the download of backups contain a temporary key instead of the token.
- The rights to enable and to disable SEB Server for a quiz are also checked when the quiz settings are saved.
- Moodle does not follow redirects of SEB Server.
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
