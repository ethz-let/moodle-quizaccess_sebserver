# Upgrading

## To 2.3.0

Exams, SEB Server and an exam portal continue to work after the upgrade without any change. Three steps are recommended:

1. **Exam portal:** if an external system creates or downloads course backups with the token of SEB Server, open the setup page
   and create the access for the exam portal. Enter the new token in that system, and test one backup and one download. The
   system then sees only the backups that it created itself. Download older ones before you change the token.
2. **Backup rights:** select **Remove the backup rights from SEB Server** on the setup page, also if you do not use a portal.
3. **IP addresses:** enter the address of SEB Server on the setup page if it is fixed.

The setup page shows for every account whether it has more or fewer rights than it needs. The role that the setup created is
adjusted automatically. Roles that were created by hand are not changed.

If SEB Server moves to another address later, approve the new address on the setup page. A change from `http` to `https` on the
same server needs no approval.

Moodle no longer follows redirects of SEB Server. If a proxy in front of SEB Server redirects requests, for example from `http` to
`https`, enter the final address in the configuration of SEB Server.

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
