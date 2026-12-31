# SEB Server quiz access rule: reference

Functions, capabilities, web services and pages of the plugin. The [README](../README.md) describes the installation, the
first-time setup and the use in a quiz.

## Features

| For | Feature |
|---|---|
| Teachers | Enable SEB Server for a quiz and select an exam template that was prepared in SEB Server |
| Teachers | Open the SEB Server monitoring of the quiz with automatic login |
| Students | Start Safe Exam Browser from the quiz page, with automatic login and the correct configuration |
| Students | Download the configuration file and open it manually |
| Administrators | Prepare the web service access in one step, on a page or on the command line |
| Administrators | See the state of the connection and the available exam templates |
| Administrators | See whether each account has the rights it needs, and no others |
| SEB Server | Read courses and quizzes, set the browser exam keys |
| Exam portal | Create, list and download course and quiz backups |

![Quiz settings with the SEB Server section: exam template, quit button, quit password](screenshots/quiz-settings.png)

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
| `core_webservice_get_site_info`, `core_user_get_users_by_field` | Moodle functions that SEB Server uses |

The service **SEB-Server Backup Webservice** is for the exam portal:

| Function | Purpose |
|---|---|
| `quizaccess_sebserver_backup_course` | Create a backup of a course or quiz |
| `core_webservice_get_site_info` | Test the connection |

After an upgrade from a release before 2.3.0, the service of SEB Server also contains `quizaccess_sebserver_backup_course` until an
administrator removes the backup rights on the setup page.

## Pages of the plugin

Setup page before the setup, with the state of each part:

![Setup page before the setup, with the state of each part](screenshots/setup.png)

Setup page after the setup, with the remaining steps and the result of the connection test:

![Setup page after the setup, with the remaining steps and the result of the connection test](screenshots/setup-complete.png)

Plugin settings with the connection and the exam templates:

![Plugin settings with the connection and the exam templates](screenshots/settings.png)

Quiz page for teachers, with the button for the SEB Server monitoring:

![Quiz page for teachers, with the button for the SEB Server monitoring](screenshots/teacher-view.png)

Quiz page for students:

![Quiz page for students](screenshots/student-view.png)
