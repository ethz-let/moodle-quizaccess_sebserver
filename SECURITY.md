# Security policy

## Supported versions

The latest release of `main` and of `MOODLE_503_SEBVERSION_RESTRICTION` receive security fixes.

## Reporting a vulnerability

Please do not report vulnerabilities in public issues. Use one of these ways:

- [Private vulnerability report](https://github.com/ethz-let/moodle-quizaccess_sebserver/security/advisories/new) on GitHub
- Email to moodle@id.ethz.ch

Include the versions of the plugin, Moodle and SEB Server, the steps to reproduce the problem, and its effect. Remove
tokens, passwords and personal data. We confirm the report, inform you about the result of our analysis, and publish an
advisory together with the fix.

Vulnerabilities in [SEB Server](https://github.com/SafeExamBrowser/seb-server/security) or
[Moodle](https://moodledev.io/general/development/process/security) are handled by those projects.

## Recommendations for operation

- Use HTTPS for Moodle and SEB Server, and keep the check of the TLS certificate turned on.
- Use a separate service account for SEB Server, and another one for an exam portal, each with only the
  [required capabilities](README.md#service-account).
- Restrict the token to the IP address of SEB Server if it is fixed.
- Create a new token when a person with access to it leaves the team.
- Look at **Rights of the account** on the setup page after each change of roles.
- If you suspect that a token is known to others, [replace it](docs/OPERATIONS.md#replace-the-token) and check the events of
  the plugin in the Moodle log.
