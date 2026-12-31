# Operations guide

For administrators of Moodle and SEB Server. The [README](../README.md) describes the installation and the first-time setup.

- [How the systems work together](#how-the-systems-work-together)
- [Network](#network)
- [Manual setup](#manual-setup)
- [Settings](#settings)
- [Before an exam](#before-an-exam)
- [Replace the token](#replace-the-token)
- [Backup, restore and uninstall](#backup-restore-and-uninstall)
- [Troubleshooting](#troubleshooting)

## How the systems work together

```mermaid
sequenceDiagram
    participant T as Teacher
    participant M as Moodle
    participant S as SEB Server
    participant B as Safe Exam Browser
    S->>M: Register connection and exam templates
    T->>M: Enable SEB Server in the quiz settings, open the quiz page
    M->>S: Create exam from template
    M->>S: Request the configuration
    S->>M: Set the browser exam keys
    Note over M,B: Exam
    M->>B: Start link with login key and configuration
    B->>S: Connect with the configuration
    B->>M: Open the quiz and attempt it
    T->>S: Open the monitoring from Moodle
```

SEB Server remains the place where exams are configured and monitored. Moodle stores the connection, the exam data of each
quiz, and the configuration file for the students.

## Network

| From | To | Purpose |
|---|---|---|
| SEB Server | Moodle, HTTPS | Web services (`/webservice/rest/server.php`) and files (`/mod/quiz/accessrule/sebserver/`) |
| Exam portal, if used | Moodle, HTTPS | Web services and files, the same addresses |
| Moodle | SEB Server, HTTPS | Create and delete exams, request the configuration, log in to the monitoring |
| Teacher's browser | SEB Server, HTTPS | Monitoring |
| Safe Exam Browser | Moodle and SEB Server, HTTPS | Exam, and connection to the monitoring |

Moodle contacts SEB Server when the quiz page is opened for the first time after SEB Server was enabled, and when SEB Server is
disabled for a quiz or the quiz is deleted. The request times out after 30 seconds, and the request for the
configuration after 60 seconds. The timeout of the web server has to be longer.

## Manual setup

The setup page and `cli/setup.php` do all of this. Use the manual way only if your organisation requires it.

1. **Site administration > General > Advanced features**: turn on **Enable web services**.
2. **Server > Web services > Manage protocols**: enable **REST protocol**.
3. **Users > Permissions > Define roles**: create a role for the system context with the
   [required capabilities](reference.md#service-account).
4. **Users > Accounts > Add a new user**: create an account with the authentication method **Manual
   accounts** and a random password. Accounts with **Web services authentication** work only if that method is enabled.
5. **Users > Permissions > Assign system roles**: assign the role to the account.
6. **Server > Web services > External services**: check that **SEB-Server Webservice** is enabled, and that **Can upload
   files** is on. If the service is limited to authorised users, add the account.
7. **Server > Web services > Manage tokens**: create a token for the account and this service. Enter the IP address of SEB
   Server if it is fixed.

For an exam portal, repeat steps 3 to 7 with a second role and account and the service **SEB-Server Backup Webservice**. It
needs **Can download files** instead. The setup page then shows under **Rights of the account** whether something is missing.

## Settings

| Setting | Default | Meaning |
|---|---|---|
| Connection details | | Set by SEB Server. Only the last four characters of the token are shown |
| Check the TLS certificate of SEB Server | On | Refuses a connection to a server whose certificate is not valid. Off on sites that were connected before release 2.2.0 |
| Course categories for backups | All | The exam portal can use only courses in these categories and their subcategories |

## Before an exam

- The quiz page shows the button **Start Safe Exam Browser** to a test student.
- The exam appears in SEB Server with the correct template.
- A test attempt in Safe Exam Browser appears in the monitoring.
- **Test the connection** on the setup page shows that both directions work. `cli/setup.php --check` does the same on the
  command line. Both need the account that the automatic setup created.
- No update of Moodle, the plugin or SEB Server is planned for the time of the exam.

## Replace the token

1. Delete the token of the service account under **Server > Web services > Manage tokens**.
2. Open the setup page, or run `cli/setup.php`. It creates a new token.
3. Enter the new token in the Assessment Tool Setup in SEB Server.

For the exam portal, use `cli/setup.php --account=backup` and enter the token there.

SEB Server cannot reach Moodle between the first and the last step. Do not replace the token during an exam.

## Backup, restore and uninstall

Quiz backups contain the SEB Server settings of the quiz. Check the exam in SEB Server after you restore or duplicate a
quiz.

Deactivate the Assessment Tool Setup in SEB Server before you uninstall the plugin. Uninstalling removes the settings and
the exam data of all quizzes in Moodle. The accounts and roles of the setup remain. Delete them manually.

## Troubleshooting

| Observation | Cause and solution |
|---|---|
| Plugin settings: "The connection is not setup yet" | SEB Server has not registered the connection. Activate the Assessment Tool Setup there, with the type **Moodle with SEB Server Plugin** |
| SEB Server: "Failed to apply full LMS integration" | The service account lacks `quizaccess/sebserver:managesebserverconnection` or another capability. Open the setup page, which shows missing capabilities |
| SEB Server reports missing API functions | The token belongs to another service. Create it for **SEB-Server Webservice** |
| SEB Server reports that another server is connected | A Moodle site accepts one connection. Deactivate the setup in the other SEB Server first |
| The connection test fails, but SEB Server works | Moodle cannot reach its own public address, for example because of the firewall. The test is then not possible from the server |
| Opening the quiz page or saving a quiz fails with a certificate error | SEB Server uses a certificate that the Moodle server does not trust. Install the certificate of the issuing authority on the Moodle server |
| Opening the quiz page or saving a quiz fails with a timeout | Moodle cannot reach SEB Server. Check the [network](#network) from the Moodle server |
| Quiz page: the exam is not available yet | SEB Server has not set the browser exam keys. This happens when the exam starts there |
| Safe Exam Browser: the login key has expired | The start link is valid for 15 minutes. Reload the quiz page and start again |
| Safe Exam Browser: the IP address does not match | The start link is valid only for the address that opened the quiz page. Check proxies and VPN connections |
| Automatic login does not work for administrators | This is intended. Test with a student account |
| Setup page: "SEB Server has a new address" | SEB Server registered another address. Approve it only if it has really moved. Otherwise reject it and [replace the token](#replace-the-token) |
| `attemptsrunning` in the log of SEB Server | The exam data cannot be deleted while students are working on the quiz. Try again after the exam |
| `backupnotinscope` in the exam portal | The course is not in one of the allowed [categories](#settings) |
| `invalidconditions` in own scripts | See [UPGRADING.md](../UPGRADING.md) |

If a request to SEB Server fails, Moodle shows the likely reason and what to do. Send the part after **Details for support** and the
time of the error to the administrator of SEB Server. Messages that Moodle does not know are shown as unknown, with the original text.

The Moodle log contains the events **Connection to SEB Server changed**, **Quiz changed by SEB Server** and **Backup used through the
web service**.

For more details, turn on the developer messages under **Site administration > Development > Debugging** on a test system,
and check the web server log of Moodle and the log of SEB Server.
