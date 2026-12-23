<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for the quizaccess_sebserver plugin.
 *
 * @package   quizaccess_sebserver
 * @author    Nexterday
 * @copyright 2024 ETH Zurich
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.LangFilesOrdering.IncorrectOrder

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'SEB Server';
$string['quizismanagedbysebserver'] = 'Die Prüfung wird von SEB Server verwaltet. Sie müssen den Safe Exam Browser starten, bevor Sie an der Prüfung teilnehmen.';
$string['managedbysebserver'] = 'Die Prüfung wird von SEB Server verwaltet. Das Ändern von Werten kann sich auf die Prüfungseinstellungen auswirken, bitte gehen Sie vorsichtig vor. Sie können die Verbindung zum SEB-Server über den Abschnitt SEB-Server unten deaktivieren';
$string['enablesebserver'] = 'SEB Server aktivieren';
$string['sebserver:managesebserver'] = 'SEB Server verwalten';
$string['connectionnotsetupyet'] = 'Die Verbindung wurde noch nicht konfiguriert.';
$string['notemplate'] = 'Keine Vorlage';
$string['sebserverexamtemplate'] = 'Exam Vorlage';
$string['sebserverexamtemplate_help'] = 'Wählen Sie passend zu Ihrem Prüfungsszenario eine von Ihrer Organisation bereitgestellte Exam Vorlage aus.';
$string['showquitbtn'] = 'SEB Beenden Button anzeigen';
$string['sebserverquitsecret'] = 'SEB Beenden/Entsperren Kennwort';
$string['sebserverquitsecret_help'] = 'Mit der Schaltfläche "Beenden" oder Strg+q (CMD-Q) kann der Benutzer SEB mit diesem Passwort beenden oder den Bildschirm entsperren. Für summative Prüfungen wird die Verwendung eines SEB Beenden-Passworts empfohlen.';
$string['modificationinstruction'] = 'Um die Einstellungen zu ändern, deaktivieren Sie zunächst SEB Server und speichern Sie die Einstellungen. Dadurch wird die SEB Server-Verbindung freigegeben. Aktivieren Sie dann SEB Server wieder, damit die Optionen wieder zur Verfügung stehen.';
$string['adminsonly'] = 'Nur für Website-Administratoren';
$string['resetseb'] = 'SEB Server Verbindung aufheben';
$string['resetseb_help'] = 'Website-Administratoren können die Verbindung zum SEB Server aufheben.';
$string['examnotrestrictedyet'] = 'Die Überprüfung des Browser Exam Keys ist nicht aktiviert! Damit der Test absolviert werden kann, muss im SEB Server die Überprüfung des Browser Exam Keys aktiviert werden.';
$string['launchsebserverconfig'] = 'Safe Exam Browser starten';
$string['downloadsebserverconfig'] = 'SEB Server Konfiguration herunterladen';
$string['sebseverconfignotfound'] = ' SEB Server Konfiguration ist nicht vorhanden';
$string['autologintosebserver'] = 'SEB Server Monitoring';
$string['templatemustbeselected'] = 'Sie müssen eine Exam Vorlage wählen';
$string['connectionid'] = 'Verbindungs ID';
$string['connectionname'] = 'Verbindungsname';
$string['connectionurl'] = 'Verbindungs-Endpoint';
$string['autologinurl'] = 'SEB Server Autologin';
$string['accesstoken'] = 'Token';
$string['templateid'] = 'ID';
$string['templatename'] = 'Name';
$string['templatedescription'] = 'Beschreibung';
$string['templates'] = 'Vorlagen';
$string['setting:sebserverconnectiondetails'] = 'Verbindungsangaben';
$string['setting:sebserversettings'] = 'Einstellungen';
$string['sebserver:canusesebserver'] = 'Kann SEB Server verwenden';
$string['sebserver:candeletesebserver'] = 'Kann SEB Server deaktivieren';
$string['sebserver:managesebserverconnection'] = 'Kann die SEB Server Verbindung verwalten';
$string['sebserver:sebserverautologinlink'] = 'Kann automatisch in SEB Server einloggen';
$string['selectemplate'] = 'Exam Vorlage auswählen';
$string['sebservertemplateid'] = 'SEB Server Vorlage';
$string['sebservertemplateid_help'] = 'Wählen Sie passend zu Ihrem Prüfungsszenario eine von Ihrer Organisation bereitgestellte Exam Vorlage aus.';
$string['manageddevicetemplate'] = 'Exam Konfiguration ID=';
$string['proceednextquiz'] = 'Gehe zu';
$string['hasconsecutivequiz'] = 'Anschliessender Test';
$string['setting:sebclientsrestrictiondetails'] = 'SEB Client Versionsbeschränkung';
$string['setting:sebclientrestrictionvalues'] = 'Liste der erlaubten Versionen';
$string['setting:noversionrestriction'] = 'Leer (Keine Versionsbeschränkung)';
$string['setting:versioninghelpinfo'] = 'Hier die erlaubte(n) SEB-Version(en) festlegen.<br />Eine Versionsbeschränkung hat folgendes Format:
<b>OS.Major.Minor.[Patch].[min/max/eq/ne]</b><br >
Bitte pro Zeile eine Version eingeben, z.B. Win.3.9.min um alle SEB für Windows Versionen ab 3.9 oder neuer zu erlauben.
<ul>
<li><b>OS</b>: Win , macOS oder iOS</li>
<li><b>Major / Minor / Patch</b>: numerische Versionsbestandteile (z.B. 3.9.1)</li>
<li><b>min oder max oder eq oder ne</b>: fügt der Regel eine "Operator"-Semantik hinzu</li></ul>';
$string['invalidversiontitle'] = 'Falsche SEB Version';
$string['invalidversionmsg'] = 'Die installierte Version des Safe Exam Browsers erfüllt nicht die festgelegten Anforderungen. Bitte installieren Sie die erforderliche Version und starten Sie den Safe Exam Browser erneut.';
$string['currentversion'] = 'Installierte SEB Client Version';
$string['requiredversions'] = 'Erforderliche SEB Client Version(en)';
$string['howtofixversionerror'] = '<b>Um dies zu beheben:</b><ol><li>Klicken Sie den untenstehenden Button "Safe Exam Browser beenden".</li>
<li>Klicken Sie den Button "Safe Exam Browser downloaden".</li>
<li><b>Installieren</b> Sie die für Ihr Betriebssystem erforderliche Version des Safe Exam Browsers.</li>
<li><b>Starten Sie Ihren Computer neu</b> und navigieren Sie zur Prüfung.</li></ol>';
$string['checkingversion'] = 'Überprüfe SEB Client Version..';
$string['allowedsebversions'] = 'Erlaubte SEB Client Version(en)';
$string['exitshortcut'] = 'Um SEB unter Windows zu beenden, verwenden Sie die Tastenkombination Ctrl+Q, um SEB auf einem Mac zu beenden, verwenden Sie Cmd-Q. Starten Sie anschliessend Ihren Computer neu und navigieren Sie erneut zur Prüfung.';
$string['invalidconditions'] = 'Die Filterbedingungen werden nicht unterstützt.';
$string['privacy:metadata:core_userkey'] = 'Ein kurzlebiger Login-Schlüssel, mit dem die Prüfung im Safe Exam Browser geöffnet wird.';
$string['privacy:metadata:sebclient'] = 'Auf den Seiten eines Prüfungsversuchs wird die Identität der Person in Antwort-Headern an ihren eigenen Browser gesendet, damit Safe Exam Browser sie an die Aufsicht im SEB Server weitergeben kann.';
$string['privacy:metadata:sebserver'] = 'Wenn Lehrende aus einem Test die Aufsicht im SEB Server öffnen, wird ihre Identität zur Anmeldung an den SEB Server gesendet.';
$string['privacy:metadata:user:email'] = 'E-Mail-Adresse';
$string['privacy:metadata:user:firstname'] = 'Vorname';
$string['privacy:metadata:user:fullname'] = 'Vollständiger Name';
$string['privacy:metadata:user:id'] = 'Nutzer-ID';
$string['privacy:metadata:user:idnumber'] = 'ID-Nummer';
$string['privacy:metadata:user:lastname'] = 'Nachname';
$string['privacy:metadata:user:timezone'] = 'Zeitzone und Ortszeit';
$string['privacy:metadata:user:username'] = 'Anmeldename';
$string['setting:verifytls'] = 'TLS-Zertifikat des SEB Servers prüfen';
$string['setting:verifytls_desc'] = 'Empfohlen. Nur ausschalten, solange der SEB Server ein Zertifikat verwendet, dem dieser Server nicht vertraut.';
$string['setup:back'] = 'Zurück zu den SEB Server-Einstellungen';
$string['setup:capabilities'] = 'Rechte der Rolle, für die ganze Website';
$string['setup:complete'] = 'Vollständig';
$string['setup:done'] = 'Moodle ist vorbereitet. Der SEB Server muss noch verbunden werden.';
$string['setup:intro'] = 'Der SEB Server verbindet sich über Webservices mit Moodle. Die Einrichtung nimmt diese Änderungen vor:<ul><li>Webservices und das REST-Protokoll werden für die Website aktiviert.</li><li>Die Rolle „SEB-Server Webservice“ wird angelegt, mit den Rechten, die der SEB Server braucht.</li><li>Das Nutzerkonto „SEB-Server Webservice“ wird angelegt, erhält diese Rolle und wird für den gleichnamigen Webservice autorisiert. Sein Passwort ist zufällig und wird nicht angezeigt, weil der SEB Server nur das Token verwendet.</li><li>Für dieses Konto wird ein Token erstellt.</li></ul>Bereits vorhandene Teile bleiben unverändert.';
$string['setup:link'] = 'Einrichtung öffnen';
$string['setup:linkdesc'] = 'Zeigt den Stand des Webservice-Zugangs, legt Fehlendes an und testet die Verbindung.';
$string['setup:missing'] = 'Fehlt';
$string['setup:next'] = 'Das müssen Sie jetzt tun';
$string['setup:nohttps'] = 'Diese Website verwendet kein HTTPS. Token und Prüfungsdaten würden unverschlüsselt übertragen, und die automatische Anmeldung im Safe Exam Browser funktioniert nicht.';
$string['setup:noservice'] = 'Der Webservice des Plugins fehlt. Schliessen Sie zuerst die Installation des Plugins ab.';
$string['setup:roledescription'] = 'Für das Konto, mit dem sich der SEB Server mit Moodle verbindet. Nicht an Personen vergeben.';
$string['setup:run'] = 'Jetzt einrichten';
$string['setup:status'] = 'Status';
$string['setup:step_rest'] = 'REST-Protokoll ist aktiviert';
$string['setup:step_role'] = 'Rolle mit allen nötigen Rechten';
$string['setup:step_service'] = 'Webservice ist aktiviert, mit Hoch- und Herunterladen von Dateien';
$string['setup:step_token'] = 'Token für das Dienstkonto';
$string['setup:step_user'] = 'Dienstkonto';
$string['setup:step_webservices'] = 'Webservices sind aktiviert';
$string['setup:title'] = 'SEB Server-Einrichtung';
$string['setup:tokenkept'] = 'Das Dienstkonto hat bereits ein Token, das nicht erneut angezeigt wird. Ist es verloren, löschen Sie es unter <a href="{$a}">Tokens verwalten</a> und führen Sie die Einrichtung erneut aus.';
$string['setup:username'] = 'Anmeldename des Dienstkontos';
$string['setup:usernametaken'] = 'Der Anmeldename „{$a}“ existiert bereits. Wählen Sie einen anderen für das Dienstkonto.';
$string['setup:check'] = 'Verbindung testen';
$string['setup:check_moodle'] = 'Moodle beantwortet Anfragen des Dienstkontos';
$string['setup:check_sebserver'] = 'Der SEB Server ist erreichbar und hat ein gültiges Zertifikat';
$string['setup:checknotoken'] = 'Es gibt noch kein Token.';
$string['setup:checkok'] = 'Angemeldet als {$a->user}, {$a->count} Funktionen verfügbar';
$string['setup:checktitle'] = 'Verbindungstest';
$string['setup:connected'] = 'Der SEB Server ist verbunden. Die Plugin-Einstellungen zeigen die Details.';
$string['setup:failed'] = 'Fehlgeschlagen';
$string['setup:next_token'] = '<strong>Kopieren Sie das Token.</strong> Es wird nur dieses eine Mal angezeigt.';
$string['setup:next_create'] = '<strong>Erstellen Sie im SEB Server ein Assessment Tool Setup</strong> vom Typ „Moodle with SEB Server Plugin“. Geben Sie das Token als Access Token ein und diese Adresse von Moodle:';
$string['setup:next_activate'] = '<strong>Aktivieren Sie das Assessment Tool Setup.</strong> Der SEB Server registriert dann die Verbindung in Moodle, und sie erscheint in den Plugin-Einstellungen.';
$string['setup:next_quiz'] = '<strong>Testen Sie es mit einem Test.</strong> Lehrende können den SEB Server nun in den Testeinstellungen aktivieren.';
$string['setup:required'] = '<strong>Der SEB Server ist noch nicht verbunden.</strong> Das Plugin kann erst nach der Einrichtung verwendet werden.';
$string['setup:works'] = 'Funktioniert';
$string['fixversionconfirm'] = 'Damit wird die gespeicherte Version des SEB Server-Plugins auf {$a} gesetzt, damit Moodle diesen Branch installieren kann. Fahren Sie nur fort, wenn Sie den Branch gewechselt haben.';
