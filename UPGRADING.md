# Upgrading

## To 2.2.0-sebversion

### Capabilities of the service account

Two requests now check capabilities that the documentation already listed as required:

| Request | Capability |
|---|---|
| Set the exam data, upload the configuration | `mod/quiz:manage` |
| List the backups of a course | `moodle/backup:downloadfile` |

Check the role of your service account before the next exam. The [README](README.md#service-account) contains the
complete list. An existing service account is not changed by the upgrade.

### TLS certificate of SEB Server

Earlier releases did not check the certificate of SEB Server. New installations check it. On sites that already have a
connection, the check stays off after the upgrade, so that exams continue to work. We recommend that you turn it on:

1. Open the setup page and select **Test the connection**. The second line shows whether Moodle trusts the certificate of
   SEB Server. The test needs the account of the automatic setup.
2. Turn on **Check the TLS certificate of SEB Server** in the plugin settings.
3. Save a test quiz with SEB Server enabled, and check that the exam appears in SEB Server.

### Conditions of `quizaccess_sebserver_get_exams`

The requests of SEB Server are not affected. Own scripts can compare `startdate`, `enddate`, `timecreated`,
`timemodified`, `shortname`, `fullname`, `idnumber` and `m.name` with numbers and strings, and connect the comparisons with
`AND`, `OR` and parentheses. Subqueries and SQL functions are refused.

## Between the branches

The version numbers on `main` are higher than those on `MOODLE_503_SEBVERSION_RESTRICTION`, and Moodle refuses to install
a lower version. To change from `main` to the restriction branch:

1. Create a backup of the database, and make sure that no exam is running.
2. Replace the plugin files.
3. As a site administrator, open `/mod/quiz/accessrule/sebserver/fixversionnumber.php` and confirm. It sets the stored
   version number.
4. Run the Moodle upgrade.

In the other direction, replace the files and run the Moodle upgrade.
