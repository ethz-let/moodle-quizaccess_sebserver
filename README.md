# SEB Server quiz access rule for Moodle

[![Moodle plugin CI](https://github.com/ethz-let/moodle-quizaccess_sebserver/actions/workflows/moodle-plugin-ci.yml/badge.svg?branch=MOODLE_503_SEBVERSION_RESTRICTION)](https://github.com/ethz-let/moodle-quizaccess_sebserver/actions/workflows/moodle-plugin-ci.yml?query=branch%3AMOODLE_503_SEBVERSION_RESTRICTION)
![Moodle 4.2 to 5.3](https://img.shields.io/badge/Moodle-4.2%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/License-GPL%20v3%20or%20later-blue)](LICENSE)

This plugin (`quizaccess_sebserver`) connects Moodle quizzes to [SEB Server](https://github.com/SafeExamBrowser/seb-server),
the server application for managing and monitoring exams with [Safe Exam Browser](https://safeexambrowser.org) (SEB).
Teachers prepare a SEB Server exam in the quiz settings, students start Safe Exam Browser from the quiz page, and
supervisors open the monitoring without a separate login. ETH Zurich develops and maintains the plugin.

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [First-time setup](#first-time-setup)
- [Use in a quiz](#use-in-a-quiz)
- [Capabilities](#capabilities)
- [Web services](#web-services)
- [Data protection](#data-protection)
- [Documentation and support](#documentation-and-support)

## Features

| For | Feature |
|---|---|
| Teachers | Enable SEB Server for a quiz and select an exam template that was prepared in SEB Server |
| Teachers | Open the SEB Server monitoring of the quiz with automatic login |
| Students | Start Safe Exam Browser from the quiz page, with automatic login and the correct configuration |
| Students | Download the configuration file and open it manually |
| Administrators | Prepare the web service access in one step, on a page or on the command line |
| Administrators | See the state of the connection and the available exam templates |
| Administrators | Define which Safe Exam Browser versions may be used |
| Administrators | See whether each account has the rights it needs, and no others |
| SEB Server | Read courses and quizzes, set the browser exam keys |
| Exam portal | Create, list and download course and quiz backups |

![Quiz settings with the SEB Server section: exam template, quit button, quit password](docs/screenshots/quiz-settings.png)

## Requirements

| Component | Version |
|---|---|
| Moodle | 4.2 to 5.3. Tested automatically on 4.5, 5.0, 5.1, 5.2 and 5.3 with PostgreSQL and MariaDB |
| PHP | As required by the Moodle version. Tested on 8.1 to 8.4 |
| SEB Server | 2.0 or later |
| HTTPS | Required on Moodle for the automatic login in Safe Exam Browser |

One Moodle site can be connected to one SEB Server at a time.

### Branches

| Branch | Content |
|---|---|
| [`main`](https://github.com/ethz-let/moodle-quizaccess_sebserver/tree/main) | Standard version |
| [`MOODLE_503_SEBVERSION_RESTRICTION`](https://github.com/ethz-let/moodle-quizaccess_sebserver/tree/MOODLE_503_SEBVERSION_RESTRICTION) | Standard version, and a restriction of the permitted Safe Exam Browser versions |

Select one and stay with it. [UPGRADING.md](UPGRADING.md) describes how to change between them.

## Installation

1. Download the ZIP file of a [release](https://github.com/ethz-let/moodle-quizaccess_sebserver/releases).
2. In Moodle, open **Site administration > Plugins > Install plugins** and upload the file.

Or with Git, from the Moodle directory. From Moodle 5.1 on, the path starts with `public/`:

```bash
git clone -b MOODLE_503_SEBVERSION_RESTRICTION https://github.com/ethz-let/moodle-quizaccess_sebserver.git mod/quiz/accessrule/sebserver
php admin/cli/upgrade.php
```

Or with Composer, from Moodle 5.2 on. Moodle must already be installed and
[managed with Composer](https://moodledev.io/docs/5.3/guides/composer). Run the commands in the root directory of the
site, and then the Moodle upgrade:

```bash
composer config repositories.sebserver vcs https://github.com/ethz-let/moodle-quizaccess_sebserver
composer require ethz-let/moodle-quizaccess_sebserver:dev-MOODLE_503_SEBVERSION_RESTRICTION
```

## First-time setup

### 1. Prepare Moodle

Open **Site administration > Plugins > Activity modules > Quiz > SEB Server** and select **Open the setup**. The page
shows what is missing. **Set up now** completes it:

- Web services and the REST protocol are enabled.
- The role **SEB-Server Webservice** is created with the [capabilities](#service-account) that SEB Server needs.
- The account **SEB-Server Webservice** (`sebserver-webservice`) is created, gets this role, and is authorised for the web
  service of the same name. Its password is random and not shown, because SEB Server uses only the token.
- A token is created for this account. **Copy it. It is shown only once.**

The page then signs in to the web service with this token, as SEB Server does, and shows whether that works.

If an external system saves course backups, such as an exam portal, select **Create the access for the exam portal** too. It gets its
own account and token.

![Setup page before the setup, with the state of each part](docs/screenshots/setup.png)

The same setup is available on the command line, for example for automated deployments:

```bash
sudo -u www-data php mod/quiz/accessrule/sebserver/cli/setup.php
```

With `--check` the script only reports the state, and exits with 1 if something is missing or does not work. Parts that already exist are
never replaced, so both ways can be repeated. The [operations guide](docs/OPERATIONS.md#manual-setup) describes the
manual setup.

### 2. Connect SEB Server

The plugin cannot be used until SEB Server is connected. Until then, the plugin settings show a notice.

1. In SEB Server, create an **Assessment Tool Setup** of the type **Moodle with SEB Server Plugin**.
2. Enter the address of Moodle and the token as access token.
3. Activate the Assessment Tool Setup. SEB Server then registers the connection in Moodle.

![Setup page after the setup, with the remaining steps and the result of the connection test](docs/screenshots/setup-complete.png)

### 3. Check the connection

The plugin settings now show the connection and the exam templates that SEB Server offers to teachers. **Test the
connection** on the setup page also checks whether Moodle can reach SEB Server and trusts its certificate.

![Plugin settings with the connection and the exam templates](docs/screenshots/settings.png)

## Use in a quiz

1. In the quiz settings, open **SEB Server** and set **Enable SEB Server** to **Yes**.
2. Select an exam template, enter the quit password and save. Moodle creates the exam in SEB Server.
3. Teachers find the buttons for Safe Exam Browser and for the monitoring on the quiz page.

![Quiz page for teachers, with the button for the SEB Server monitoring](docs/screenshots/teacher-view.png)

Students see the buttons that start Safe Exam Browser or download the configuration.

![Quiz page for students](docs/screenshots/student-view.png)

To change the template or the quit password later, disable SEB Server for the quiz, save, and enable it again.

### Restrict the Safe Exam Browser versions

Enter one rule per line in the plugin settings, in the format `OS.Major.Minor.Patch.Operator`. The operating systems are
`Win`, `macOS` and `iOS`:

| Rule | Meaning |
|---|---|
| `Win.3.7.0.min` | Windows: 3.7.0 or later |
| `Win.3.7.0.682.min` | Windows: 3.7.0 build 682 or later |
| `Win.3.8.0.ne` | Windows: every version except 3.8.0 |
| `macOS.3.4.min` | macOS: 3.4 or later |
| `iOS.3.4.1.eq` | iOS: exactly 3.4.1 |

The patch number can be omitted. Omit it if the first release of a version has none: Safe Exam Browser 3.4 for macOS
reports `3.4`, which `macOS.3.4.min` accepts and `macOS.3.4.0.min` refuses.

A client is accepted if one rule for its operating system applies. If there are rules, systems without a rule are
refused. Without any rules, every version is accepted.

![Message in Safe Exam Browser when the version is not permitted](docs/screenshots/version-check.png)

## Capabilities

| Capability | Allows | Default roles |
|---|---|---|
| `quizaccess/sebserver:canusesebserver` | Enable SEB Server for a quiz | Manager, course creator, editing teacher |
| `quizaccess/sebserver:candeletesebserver` | Disable SEB Server for a quiz | Manager, course creator, editing teacher |
| `quizaccess/sebserver:sebserverautologinlink` | Open the SEB Server monitoring | Manager, editing teacher |
| `quizaccess/sebserver:managesebserverconnection` | Set and delete the connection | None. Only the service account needs it |

### Service account

The setup gives these capabilities to the role of the account of SEB Server, in the system context:

| Capability | Purpose |
|---|---|
| `webservice/rest:use` | Use the REST protocol |
| `quizaccess/sebserver:managesebserverconnection` | Set and delete the connection |
| `moodle/course:view` | Read courses without enrolment |
| `moodle/course:viewhiddencourses` | Include hidden courses |
| `mod/quiz:manage` | Set exam data, browser exam keys and configuration |

An exam portal that creates and downloads backups has an account of its own:

| Capability | Purpose |
|---|---|
| `webservice/rest:use` | Use the REST protocol |
| `moodle/backup:backupcourse` | Create backups |
| `moodle/backup:downloadfile` | List and download backups |
| `moodle/backup:userinfo` | Include the attempts of students |

## Web services

The service **SEB-Server Webservice** contains the functions below. Their parameters are documented in Moodle under
**Site administration > Server > Web services > API documentation**.

| Function | Purpose |
|---|---|
| `quizaccess_sebserver_connection` | Set the connection to SEB Server |
| `quizaccess_sebserver_connection_delete` | Delete the connection |
| `quizaccess_sebserver_get_exams` | List courses and their quizzes |
| `quizaccess_sebserver_set_exam_data` | Set or delete the exam data of a quiz |
| `quizaccess_sebserver_get_restriction` | Read the browser exam keys of a quiz |
| `quizaccess_sebserver_set_restriction` | Set the browser exam keys of a quiz |
| `quizaccess_sebserver_validate_sebversion` | Check the version of Safe Exam Browser |
| `core_webservice_get_site_info`, `core_user_get_users_by_field` | Moodle functions that SEB Server uses |

The service **SEB-Server Backup Webservice** is for the exam portal:

| Function | Purpose |
|---|---|
| `quizaccess_sebserver_backup_course` | Create a backup of a course or quiz |
| `core_webservice_get_site_info` | Test the connection |

After an upgrade from a release before 2.3.0, the service of SEB Server also contains `quizaccess_sebserver_backup_course` until an
administrator removes the backup rights on the setup page.

## Data protection

- When a teacher opens the monitoring, their user ID, username, name, email address, ID number and time zone are sent to
  SEB Server to log them in there.
- During an attempt, the user ID, username, email address and ID number of the student are added to the response headers.
  Safe Exam Browser passes them on, so that SEB Server can show who is taking the exam.
- In Moodle, the plugin stores login keys that expire after 15 minutes. It stores no other personal data.

The plugin implements the Moodle privacy API with this information.

## Documentation and support

| Document | Content |
|---|---|
| [Operations guide](docs/OPERATIONS.md) | Manual setup, network, monitoring, troubleshooting |
| [CHANGELOG.md](CHANGELOG.md) | Changes in each release |
| [UPGRADING.md](UPGRADING.md) | What administrators have to do when upgrading |
| [SUPPORT.md](SUPPORT.md) | Where to ask questions |
| [SECURITY.md](SECURITY.md) | How to report a vulnerability |
| [CONTRIBUTING.md](CONTRIBUTING.md) | How to contribute |

SEB Server has its own [documentation](https://seb-server.readthedocs.io).

## Credits

In alphabetical order: Andreas Hefti, ETH Zurich, Kristina Isacson, Luca Bösch, Nexterday.

## License

Copyright ETH Zurich. This program is free software under the [GNU General Public License](LICENSE), version 3 or later.
It is distributed without any warranty.
