# SEB Server quiz access rule for Moodle

This plugin (`quizaccess_sebserver`) connects Moodle quizzes to [SEB Server](https://github.com/SafeExamBrowser/seb-server),
the server application for managing and monitoring exams with [Safe Exam Browser](https://safeexambrowser.org) (SEB).
Teachers prepare the exam in the quiz settings. Students start SEB from the quiz page. Supervisors open the monitoring without a
separate login.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-facts-dark.svg"><img src="docs/images/table-facts-light.svg" width="100%" alt="Requirements. Moodle 4.2 to 5.3. PHP as required by the Moodle version, tested on 8.1 to 8.4. SEB Server 2.0 or later. HTTPS is required on Moodle for the automatic login in Safe Exam Browser. The plugin is maintained by ETH Zurich. The licence is GNU GPL v3 or later."></picture>

An exam with SEB Server exists twice: as a quiz in Moodle, and as an exam in SEB Server. The plugin keeps the two together, so that
teachers work in Moodle and do not set up the exam a second time.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="Figure 1. One exam on two servers, in three steps. 1, preparation: the teacher saves the quiz in Moodle and opens its page, and the exam is created in SEB Server from the template. 2, the exam is ready: SEB Server provides the configuration and keys for this exam, the start button appears in Moodle, and students start SEB. 3, the exam is running: the supervisor clicks on the quiz page, and the monitoring of SEB Server opens without a second login."></picture>

*Figure 1. One exam on two servers. Teachers, students and supervisors all begin on the quiz page.*

ETH Zurich develops and maintains the plugin.

## 1 Find your page

| Your role | Start here |
|---|---|
| Moodle administration | [Choose a branch](#2-choose-a-branch), [Installation](#3-installation), [First-time setup](#4-first-time-setup) |
| SEB Server administration | [Connect SEB Server](#42-connect-seb-server), [operations guide](docs/OPERATIONS.md) |
| Teaching | [Use in a quiz](#5-use-in-a-quiz) |
| Exam support | [Before an exam](docs/OPERATIONS.md#before-an-exam), [Troubleshooting](docs/OPERATIONS.md#troubleshooting) |
| Data protection and security | [Personal data](#7-personal-data), [service account](#service-account), [SECURITY.md](SECURITY.md) |
| Development | [Web services](docs/reference.md#web-services), [CONTRIBUTING.md](CONTRIBUTING.md) |

## 2 Choose a branch

| Branch | Content |
|---|---|
| [`main`](https://github.com/ethz-let/moodle-quizaccess_sebserver/tree/main) | Standard version |
| [`MOODLE_503_SEBVERSION_RESTRICTION`](https://github.com/ethz-let/moodle-quizaccess_sebserver/tree/MOODLE_503_SEBVERSION_RESTRICTION) | Standard version, and a restriction of the permitted Safe Exam Browser versions |

Select one and stay with it. [UPGRADING.md](UPGRADING.md) describes how to change between them.

## 3 Installation

1. Download the ZIP file of a [release](https://github.com/ethz-let/moodle-quizaccess_sebserver/releases).
2. In Moodle, open **Site administration > Plugins > Install plugins** and upload the file.

Or with Git, from the Moodle directory. From Moodle 5.1 on, the path starts with `public/`:

```bash
git clone -b main https://github.com/ethz-let/moodle-quizaccess_sebserver.git mod/quiz/accessrule/sebserver
php admin/cli/upgrade.php
```

Or with Composer, from Moodle 5.2 on. Moodle must already be installed and
[managed with Composer](https://moodledev.io/docs/5.3/guides/composer). Run the commands in the root directory of the
site, and then the Moodle upgrade:

```bash
composer config repositories.sebserver vcs https://github.com/ethz-let/moodle-quizaccess_sebserver
composer require ethz-let/moodle-quizaccess_sebserver
```

## 4 First-time setup

The plugin cannot be used until SEB Server is connected. Until then, the plugin settings show a notice.

### 4.1 Prepare Moodle

Open **Site administration > Plugins > Activity modules > Quiz > SEB Server** and select **Open the setup**. The page
shows what is missing. **Set up now** completes it:

- Web services and the REST protocol are enabled.
- The role **SEB-Server Webservice** is created with the [capabilities](docs/reference.md#service-account) that SEB Server needs.
- The account **SEB-Server Webservice** (`sebserver-webservice`) is created, gets this role, and is authorised for the web
  service of the same name. Its password is random and not shown, because SEB Server uses only the token.
- A token is created for this account. **Copy it. It is shown only once.**

The page then signs in to the web service with this token, as SEB Server does, and shows whether that works.

If an external system saves course backups, such as an exam portal, select **Create the access for the exam portal** too. It gets its
own account and token.

The same setup is available on the command line, for example for automated deployments:

```bash
sudo -u www-data php mod/quiz/accessrule/sebserver/cli/setup.php
```

With `--check` the script only reports the state. It exits with 1 if something is missing or does not work. Parts that already
exist are never replaced, so both ways can be repeated. The [operations guide](docs/OPERATIONS.md#manual-setup) describes the
manual setup.

### 4.2 Connect SEB Server

1. In SEB Server, create an **Assessment Tool Setup** of the type **Moodle with SEB Server Plugin**.
2. Enter the address of Moodle and the token as access token.
3. Activate the Assessment Tool Setup. SEB Server then registers the connection in Moodle.

### 4.3 Check the connection

The plugin settings now show the connection and the exam templates that SEB Server offers to teachers. **Test the
connection** on the setup page also checks whether Moodle can reach SEB Server and trusts its certificate. The
[pictures of the pages](docs/reference.md#pages-of-the-plugin) show what to expect.

## 5 Use in a quiz

### The teacher prepares the exam

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-teacher-dark.svg"><img src="docs/images/scene-teacher-light.svg" width="100%" alt="Three steps for the teacher. In the quiz settings, choose a template and a quit password and save. Open the quiz page once, and Moodle creates the exam in SEB Server. The configuration comes back and the start button is there."></picture>

1. In the quiz settings, open **SEB Server** and set **Enable SEB Server** to **Yes**.
2. Select an exam template, enter the quit password and save.
3. Open the quiz page once. Moodle now creates the exam in SEB Server and requests the configuration.
4. Teachers find the buttons for Safe Exam Browser and for the monitoring on the quiz page.

![Quiz settings with the SEB Server section: exam template, quit button, quit password](docs/screenshots/quiz-settings.png)

### The student starts the exam

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-student-dark.svg"><img src="docs/images/scene-student-light.svg" width="100%" alt="Three steps for the student. The student presses the start button on the quiz page. Safe Exam Browser opens and the student is logged in. The student writes the quiz, and SEB Server sees that the computer is connected."></picture>

Students see the buttons that start Safe Exam Browser or download the configuration. A downloaded configuration file can be opened
manually. [Pictures of all pages](docs/reference.md#pages-of-the-plugin) are in the reference.

### The supervisor opens the monitoring

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-supervisor-dark.svg"><img src="docs/images/scene-supervisor-light.svg" width="100%" alt="Three steps for the supervisor. Open the monitoring from the quiz page. SEB Server opens without a second login. The supervisor sees the students of this exam."></picture>

### Changes after saving

To change the template or the quit password later, disable SEB Server for the quiz, save, and enable it again.

## 6 Rights

Managers, course creators and editing teachers can enable and disable SEB Server for a quiz. Managers and editing teachers can open the
monitoring. These are the default settings; the [reference](docs/reference.md#capabilities) lists each capability.

### Service account

SEB Server uses an account of its own, which belongs to no person. The setup gives its role the five capabilities it needs, in the system
context. They are listed with their purpose in the [reference](docs/reference.md#service-account). Only this account needs the right to set or
delete the connection.

An external system that saves course backups, such as an exam portal, gets a second account with other rights. The setup page creates it
if you need it, and shows for both accounts whether rights are missing or not needed.

## 7 Personal data

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-data-dark.svg"><img src="docs/images/table-data-light.svg" width="100%" alt="Personal data. When the monitoring is opened, the user ID, username, name, email address, ID number and time zone of the teacher go to SEB Server, to log them in there. During an attempt, the user ID, username, email address and ID number of the student go to Safe Exam Browser and from there to SEB Server. When the quiz page with the start button is opened, a login key of the user that expires after 15 minutes is stored in Moodle."></picture>

The user data of an attempt is added to the response headers. Safe Exam Browser passes it on, so that SEB Server can show who is taking
the exam. In Moodle, the plugin stores no personal data other than the login keys. It implements the Moodle privacy API with this
information.

## 8 Known restrictions

- One Moodle site can be connected to one SEB Server at a time.
- The automatic login in Safe Exam Browser requires HTTPS on Moodle. The start link is valid for 15 minutes, and only for the network
  address that opened the quiz page.
- The automatic login does not work for administrators. This is intended. Test with a student account.
- The exam is created when the quiz page is opened for the first time after saving. If that fails, an error appears, and SEB Server has to
  be enabled in the quiz settings again. Open the page yourself before the students do.
- After you restore or duplicate a quiz, check the exam in SEB Server.

## 9 Verification

| Test | Extent |
|---|---|
| Unit tests | 13 test methods for the web services, the setup, the filter conditions and the privacy API |
| Browser tests | 3 scenarios for the quiz settings, a missing right and the setup page |
| Environments | 26 combinations of Moodle 4.5, 5.0, 5.1, 5.2 and 5.3, PHP 8.1 to 8.4, PostgreSQL and MariaDB |

These tests run without SEB Server and without Safe Exam Browser. Moodle 4.2 to 4.4 are supported, but not tested automatically. Carry
out a test exam with your own servers and exam computers, with the list [Before an exam](docs/OPERATIONS.md#before-an-exam).

## 10 Documentation and support

| Document | Content |
|---|---|
| [Operations guide](docs/OPERATIONS.md) | Manual setup, network, monitoring, troubleshooting |
| [Reference](docs/reference.md) | Functions for each role, capabilities, web services, pictures of the pages |
| [CHANGELOG.md](CHANGELOG.md) | Changes in each release |
| [UPGRADING.md](UPGRADING.md) | What administrators have to do when upgrading |
| [SUPPORT.md](SUPPORT.md) | Where to ask questions |
| [SECURITY.md](SECURITY.md) | How to report a vulnerability |
| [CONTRIBUTING.md](CONTRIBUTING.md) | How to contribute |

SEB Server has its own [documentation](https://seb-server.readthedocs.io).

## Credits

In alphabetical order: Andreas Hefti, ETH Zurich, Kristina Isacson, Luca Bösch, Nexterday.

## License

Copyright ETH Zurich. Author: [Nexterday](https://github.com/nexterday).

This program is free software under the [GNU General Public License](LICENSE), version 3 or later.
It is distributed without any warranty.

| Checks on `main` | Latest release |
|---|---|
| [![State of the checks on main](https://img.shields.io/github/actions/workflow/status/ethz-let/moodle-quizaccess_sebserver/moodle-plugin-ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/ethz-let/moodle-quizaccess_sebserver/actions/workflows/moodle-plugin-ci.yml?query=branch%3Amain) | [![Latest release](https://img.shields.io/github/v/release/ethz-let/moodle-quizaccess_sebserver?style=flat-square&label=&color=57534c)](https://github.com/ethz-let/moodle-quizaccess_sebserver/releases) |
