# Contributing

Bug reports, proposals and pull requests are welcome. For larger changes, please open an issue first, so that the approach
can be agreed before you write the code.

## Development

Place the repository in `mod/quiz/accessrule/sebserver` of a Moodle development site. From Moodle 5.1 on, the path starts
with `public/`. The checks are those of [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/):

```bash
moodle-plugin-ci phplint
moodle-plugin-ci codechecker --max-warnings 0
moodle-plugin-ci phpdoc --max-warnings 0
moodle-plugin-ci validate
moodle-plugin-ci savepoints
moodle-plugin-ci mustache
moodle-plugin-ci grunt --max-lint-warnings 0
moodle-plugin-ci phpunit
moodle-plugin-ci behat
```

## Pull requests

- Create the pull request against `main`. Changes to the version restriction go to
  `MOODLE_503_SEBVERSION_RESTRICTION`.
- Limit a pull request to one subject, and explain the reason for the change.
- Follow the [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle).
- Add a test for every corrected error and every new function.
- Put user-facing text into the language files, in English and German.
- Commit the files in `amd/build` when you change `amd/src`.
- Describe the change in `CHANGELOG.md`, and in `UPGRADING.md` if administrators have to act.
- The web services are used by SEB Server. Changes to their parameters or results have to be compatible.

By contributing, you agree that your contribution is published under the GNU General Public License, version 3 or later.

## Releases

1. Update `version.php` and `CHANGELOG.md` in a pull request.
2. After the merge, the release workflow creates the tag and the GitHub release with the installable ZIP file.
