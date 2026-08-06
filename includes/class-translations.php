<?php
/**
 * German translations for the base plugin (supports both informal de_DE and formal de_DE_formal).
 *
 * @package NnaxAdmin
 */
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Translations {
	public static function init(): void {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		if ( 0 !== strpos( (string) $locale, 'de_' ) && 'de' !== $locale ) {
			return;
		}

		add_filter( 'gettext_nnax-admin', array( __CLASS__, 'translate' ), 10, 3 );
		add_filter( 'ngettext_nnax-admin', array( __CLASS__, 'translate_plural' ), 10, 5 );
	}

	public static function translate( string $translation, string $text, string $domain ): string {
		$locale       = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$is_formal    = 'de_DE_formal' === $locale;
		$translations = self::map( $is_formal );
		return $translations[ $text ] ?? $translation;
	}

	public static function translate_plural( string $translation, string $single, string $plural, int $number, string $domain ): string {
		$locale       = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$is_formal    = 'de_DE_formal' === $locale;
		$translations = self::map( $is_formal );
		if ( isset( $translations[ $single ], $translations[ $plural ] ) ) {
			return 1 === $number ? $translations[ $single ] : $translations[ $plural ];
		}

		return $translation;
	}

	private static function map( bool $is_formal = false ): array {
		$idx = $is_formal ? 1 : 0;
		$raw = array(
			'%d Update' => array( '%d Aktualisierung', '%d Aktualisierung' ),
			'%d Updates' => array( '%d Aktualisierungen', '%d Aktualisierungen' ),
			'(expand and collapse)' => array( '(auf- und zuklappen)', '(auf- und zuklappen)' ),
			'Accent color' => array( 'Akzentfarbe', 'Akzentfarbe' ),
			'Actions' => array( 'Aktionen', 'Aktionen' ),
			'Active' => array( 'Aktiv', 'Aktiv' ),
			'Active menu item - background' => array( 'Aktiver Menüpunkt – Hintergrund', 'Aktiver Menüpunkt – Hintergrund' ),
			'Active menu item - text' => array( 'Aktiver Menüpunkt – Text', 'Aktiver Menüpunkt – Text' ),
			'Active sessions (log out of all other sessions)' => array( 'Aktive Sitzungen (von allen anderen Sitzungen abmelden)', 'Aktive Sitzungen (von allen anderen Sitzungen abmelden)' ),
			'Activity' => array( 'Aktivität', 'Aktivität' ),
			'Add custom color scheme' => array( 'Benutzerdefiniertes Farbschema hinzufügen', 'Benutzerdefiniertes Farbschema hinzufügen' ),
			'Adjust logo width' => array( 'Logo-Breite anpassen', 'Logo-Breite anpassen' ),
			'Admin footer text' => array( 'Admin-Footer-Text', 'Admin-Footer-Text' ),
			'All other sessions were logged out.' => array( 'Alle anderen Sitzungen wurden abgemeldet.', 'Alle anderen Sitzungen wurden abgemeldet.' ),
			'Allowed roles' => array( 'Erlaubte Rollen', 'Erlaubte Rollen' ),
			'An individual user rule takes precedence over the user role rule.' => array( 'Eine Regel für einen einzelnen Benutzer hat Vorrang vor der Benutzerrollen-Regel.', 'Eine Regel für einen einzelnen Benutzer hat Vorrang vor der Benutzerrollen-Regel.' ),
			'An invalid sender email address was provided.' => array( 'Es wurde eine ungültige Absender-E-Mail-Adresse angegeben.', 'Es wurde eine ungültige Absender-E-Mail-Adresse angegeben.' ),
			'At a glance' => array( 'Auf einen Blick', 'Auf einen Blick' ),
			'At least one recipient email address is required.' => array( 'Mindestens eine Empfänger-E-Mail-Adresse ist erforderlich.', 'Mindestens eine Empfänger-E-Mail-Adresse ist erforderlich.' ),
			'Cancel' => array( 'Abbrechen', 'Abbrechen' ),
			'Cancel password change' => array( 'Passwortänderung abbrechen', 'Passwortänderung abbrechen' ),
			'Changes and critical actions are disabled for your role.' => array( 'Änderungen und wichtige Aktionen sind für deine Rolle deaktiviert.', 'Änderungen und wichtige Aktionen sind für Ihre Rolle deaktiviert.' ),
			'Choose file' => array( 'Datei auswählen', 'Datei auswählen' ),
			'Choose image' => array( 'Bild auswählen', 'Bild auswählen' ),
			'Color scheme' => array( 'Farbschema', 'Farbschema' ),
			'Color scheme selection' => array( 'Auswahl des Farbschemas', 'Auswahl des Farbschemas' ),
			'Color scheme selection is not available.' => array( 'Die Auswahl des Farbschemas ist nicht verfügbar.', 'Die Auswahl des Farbschemas ist nicht verfügbar.' ),
			'Color scheme settings' => array( 'Farbschema-Einstellungen', 'Farbschema-Einstellungen' ),
			'Colors' => array( 'Farben', 'Farben' ),
			'Configuring profile pages for user roles' => array( 'Profilseiten für Benutzerrollen konfigurieren', 'Profilseiten für Benutzerrollen konfigurieren' ),
			'Connection to the SMTP server failed.' => array( 'Verbindung zum SMTP-Server fehlgeschlagen.', 'Verbindung zum SMTP-Server fehlgeschlagen.' ),
			'Core updates' => array( 'WordPress-Core-Updates', 'WordPress-Core-Updates' ),
			'Custom' => array( 'Benutzerdefiniert', 'Benutzerdefiniert' ),
			'Custom color schemes' => array( 'Benutzerdefinierte Farbschemata', 'Benutzerdefinierte Farbschemata' ),
			'Customize the email template here' => array( 'Passe hier die E-Mail-Vorlage an.', 'Passen Sie hier die E-Mail-Vorlage an.' ),
			'Customize the email template here.' => array( 'Passe hier die E-Mail-Vorlage an.', 'Passen Sie hier die E-Mail-Vorlage an.' ),
			'Customize the logo and admin design.' => array( 'Passe das Logo und das Admin-Design an.', 'Passen Sie das Logo und das Admin-Design an.' ),
			'Customize the sidebar, toolbar, and footer bar.' => array( 'Seitenleiste, Toolbar und Footer-Leiste anpassen.', 'Seitenleiste, Toolbar und Footer-Leiste anpassen.' ),
			'Dashboard' => array( 'Dashboard', 'Dashboard' ),
			'Dashboard widgets (whitelist by role)' => array( 'Dashboard-Widgets (Positivliste nach Rolle)', 'Dashboard-Widgets (Positivliste nach Rolle)' ),
			'Default' => array( 'Standard', 'Standard' ),
			'Default / legacy rule' => array( 'Standard- / Legacy-Regel', 'Standard- / Legacy-Regel' ),
			'Define which dashboard widgets are visible for each role. If none are selected, all widgets are shown.' => array( 'Lege fest, welche Dashboard-Widgets für jede Rolle sichtbar sind. Wenn keine ausgewählt sind, werden alle Widgets angezeigt.', 'Legen Sie fest, welche Dashboard-Widgets für jede Rolle sichtbar sind. Wenn keine ausgewählt sind, werden alle Widgets angezeigt.' ),
			'Delete' => array( 'Löschen', 'Löschen' ),
			'Deleted color schemes' => array( 'Gelöschte Farbschemata', 'Gelöschte Farbschemata' ),
			'Drag the menu items into the desired order.' => array( 'Ziehe die Menüpunkte in die gewünschte Reihenfolge.', 'Ziehen Sie die Menüpunkte in die gewünschte Reihenfolge.' ),
			'Email' => array( 'E-Mail', 'E-Mail' ),
			'Email Branding' => array( 'E-Mail-Branding', 'E-Mail-Branding' ),
			'Email address' => array( 'E-Mail-Adresse', 'E-Mail-Adresse' ),
			'Email branding' => array( 'E-Mail-Branding', 'E-Mail-Branding' ),
			'Enable custom profile page' => array( 'Benutzerdefinierte Profilseite aktivieren', 'Benutzerdefinierte Profilseite aktivieren' ),
			'Enable email branding' => array( 'E-Mail-Branding aktivieren', 'E-Mail-Branding aktivieren' ),
			'Error' => array( 'Fehler', 'Fehler' ),
			'Fallback logo (if theme has no logo)' => array( 'Fallback-Logo (falls Theme kein Logo hat)', 'Fallback-Logo (falls Theme kein Logo hat)' ),
			'First & Last name' => array( 'Vor- und Nachname', 'Vor- und Nachname' ),
			'First name' => array( 'Vorname', 'Vorname' ),
			'Fonts' => array( 'Schriftarten', 'Schriftarten' ),
			'Footer HTML' => array( 'Footer-HTML', 'Footer-HTML' ),
			'Generate new password' => array( 'Neues Passwort generieren', 'Neues Passwort generieren' ),
			'HTML Template' => array( 'HTML-Vorlage', 'HTML-Vorlage' ),
			'HTML template' => array( 'HTML-Vorlage', 'HTML-Vorlage' ),
			'Hide Menu Item' => array( 'Menüpunkt ausblenden', 'Menüpunkt ausblenden' ),
			'Hide menu items' => array( 'Menüpunkte ausblenden', 'Menüpunkte ausblenden' ),
			'Hide menu items and customize the menu order.' => array( 'Menüpunkte ausblenden und die Menü-Reihenfolge anpassen.', 'Menüpunkte ausblenden und die Menü-Reihenfolge anpassen.' ),
			'Hide nnax Admin?' => array( 'nnax Admin ausblenden?', 'nnax Admin ausblenden?' ),
			'Hide the various updates' => array( 'Die verschiedenen Updates ausblenden', 'Die verschiedenen Updates ausblenden' ),
			'Icon - active' => array( 'Icon – aktiv', 'Icon – aktiv' ),
			'Icon - normal' => array( 'Icon – normal', 'Icon – normal' ),
			'If you hide the nnax Admin menu item, the settings pages will no longer be visible in the sidebar. You can still access the settings anytime via the "Settings" link in the plugin overview page.' => array( 'Wenn du den nnax-Admin-Menüpunkt ausblendest, sind die Einstellungsseiten nicht mehr in der Seitenleiste sichtbar. Du kannst jederzeit über den Link „Einstellungen“ auf der Plugin-Übersichtsseite auf die Einstellungen zugreifen.', 'Wenn Sie den nnax-Admin-Menüpunkt ausblenden, sind die Einstellungsseiten nicht mehr in der Seitenleiste sichtbar. Sie können jederzeit über den Link „Einstellungen“ auf der Plugin-Übersichtsseite auf die Einstellungen zugreifen.' ),
			'Import completed.' => array( 'Import abgeschlossen.', 'Import abgeschlossen.' ),
			'Import successful - %d items were applied.' => array( 'Import erfolgreich – %d Elemente wurden übernommen.', 'Import erfolgreich – %d Elemente wurden übernommen.' ),
			'Individual plugins' => array( 'Einzelne Plugins', 'Einzelne Plugins' ),
			'Individual themes' => array( 'Einzelne Themes', 'Einzelne Themes' ),
			'Individual user rule' => array( 'Einzelbenutzer-Regel', 'Einzelbenutzer-Regel' ),
			'Last name' => array( 'Nachname', 'Nachname' ),
			'Leave empty if the password should stay unchanged.' => array( 'Leer lassen, wenn das Passwort unverändert bleiben soll.', 'Leer lassen, wenn das Passwort unverändert bleiben soll.' ),
			'Light' => array( 'Hell', 'Hell' ),
			'Live preview' => array( 'Live-Vorschau', 'Live-Vorschau' ),
			'Log out everywhere' => array( 'Überall abmelden', 'Überall abmelden' ),
			'Logo' => array( 'Logo', 'Logo' ),
			'Logo & Design' => array( 'Logo & Design', 'Logo & Design' ),
			'Logo and Design' => array( 'Logo und Design', 'Logo und Design' ),
			'Logs you out on all other devices/browsers. This session stays active.' => array( 'Meldet dich auf allen anderen Geräten und in allen anderen Browsern ab. Diese Sitzung bleibt aktiv.', 'Meldet Sie auf allen anderen Geräten und in allen anderen Browsern ab. Diese Sitzung bleibt aktiv.' ),
			'Mailer error: the email could not be sent.' => array( 'E-Mail-Fehler: Die E-Mail konnte nicht gesendet werden.', 'E-Mail-Fehler: Die E-Mail konnte nicht gesendet werden.' ),
			'Menu Editor' => array( 'Menü-Editor', 'Menü-Editor' ),
			'Menu customization' => array( 'Menü-Anpassung', 'Menü-Anpassung' ),
			'My profile' => array( 'Mein Profil', 'Mein Profil' ),
			'Name' => array( 'Name', 'Name' ),
			'New password' => array( 'Neues Passwort', 'Neues Passwort' ),
			'No access.' => array( 'Kein Zugriff.', 'Kein Zugriff.' ),
			'No deleted color schemes.' => array( 'Keine gelöschten Farbschemata.', 'Keine gelöschten Farbschemata.' ),
			'No file selected' => array( 'Keine Datei ausgewählt', 'Keine Datei ausgewählt' ),
			'Notice' => array( 'Hinweis', 'Hinweis' ),
			'Opening the SMTP connection failed.' => array( 'Öffnen der SMTP-Verbindung fehlgeschlagen.', 'Öffnen der SMTP-Verbindung fehlgeschlagen.' ),
			'Order (sort via drag and drop)' => array( 'Reihenfolge (per Drag-and-drop sortieren)', 'Reihenfolge (per Drag-and-drop sortieren)' ),
			'Page Slug' => array( 'Seiten-Slug', 'Seiten-Slug' ),
			'Password generator & change' => array( 'Passwortgenerator und Passwortänderung', 'Passwortgenerator und Passwortänderung' ),
			'Pending' => array( 'Ausstehend', 'Ausstehend' ),
			'Please check the email settings. An SMTP plugin is required for local server environments.' => array( 'Bitte überprüfe die E-Mail-Einstellungen. Für lokale Serverumgebungen ist ein SMTP-Plugin erforderlich.', 'Bitte überprüfen Sie die E-Mail-Einstellungen. Für lokale Serverumgebungen ist ein SMTP-Plugin erforderlich.' ),
			'Please enter a valid email address for the test email.' => array( 'Bitte gib eine gültige E-Mail-Adresse für die Test-E-Mail ein.', 'Bitte geben Sie eine gültige E-Mail-Adresse für die Test-E-Mail ein.' ),
			'Please enter a valid email address.' => array( 'Bitte gib eine gültige E-Mail-Adresse ein.', 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' ),
			'Plugin updates' => array( 'Plugin-Updates', 'Plugin-Updates' ),
			'Primary color' => array( 'Primärfarbe', 'Primärfarbe' ),
			'Profile fields' => array( 'Profilfelder', 'Profilfelder' ),
			'Profile saved.' => array( 'Profil gespeichert.', 'Profil gespeichert.' ),
			'Profile saved. Password was changed.' => array( 'Profil gespeichert. Das Passwort wurde geändert.', 'Profil gespeichert. Das Passwort wurde geändert.' ),
			'Quick draft' => array( 'Schnellentwurf', 'Schnellentwurf' ),
			'Read-only access enabled' => array( 'Nur-Lese-Zugriff aktiviert', 'Nur-Lese-Zugriff aktiviert' ),
			'Read-only access: changing the menu order requires edit rights for this area.' => array( 'Nur-Lese-Zugriff: Zum Ändern der Menü-Reihenfolge werden Bearbeitungsrechte für diesen Bereich benötigt.', 'Nur-Lese-Zugriff: Zum Ändern der Menü-Reihenfolge werden Bearbeitungsrechte für diesen Bereich benötigt.' ),
			'Read-only access: editing menu visibility requires edit rights for this area.' => array( 'Nur-Lese-Zugriff: Zum Bearbeiten der Menü-Sichtbarkeit werden Bearbeitungsrechte für diesen Bereich benötigt.', 'Nur-Lese-Zugriff: Zum Bearbeiten der Menü-Sichtbarkeit werden Bearbeitungsrechte für diesen Bereich benötigt.' ),
			'Remove admin footer completely' => array( 'Admin-Footer vollständig entfernen', 'Admin-Footer vollständig entfernen' ),
			'Remove permanently' => array( 'Dauerhaft entfernen', 'Dauerhaft entfernen' ),
			'Rename, set a default, enable/disable, or delete.' => array( 'Benenne um, lege einen Standard fest, aktiviere/deaktiviere oder lösche.', 'Benennen Sie um, legen Sie einen Standard fest, aktivieren/deaktivieren Sie oder löschen Sie.' ),
			'Required plugin file is missing: %s' => array( 'Die erforderliche Plugin-Datei fehlt: %s', 'Die erforderliche Plugin-Datei fehlt: %s' ),
			'Reset' => array( 'Zurücksetzen', 'Zurücksetzen' ),
			'Reset complete.' => array( 'Zurücksetzen abgeschlossen.', 'Zurücksetzen abgeschlossen.' ),
			'Reset order' => array( 'Reihenfolge zurücksetzen', 'Reihenfolge zurücksetzen' ),
			'Reset to default' => array( 'Auf Standard zurücksetzen', 'Auf Standard zurücksetzen' ),
			'Restore' => array( 'Wiederherstellen', 'Wiederherstellen' ),
			'Role rule' => array( 'Rollenregel', 'Rollenregel' ),
			'Rule scope' => array( 'Regel-Geltungsbereich', 'Regel-Geltungsbereich' ),
			'SMTP connection failed. Please check the SMTP settings.' => array( 'SMTP-Verbindung fehlgeschlagen. Bitte überprüfe die SMTP-Einstellungen.', 'SMTP-Verbindung fehlgeschlagen. Bitte überprüfen Sie die SMTP-Einstellungen.' ),
			'SMTP error: authentication failed. Check the username or password.' => array( 'SMTP-Fehler: Authentifizierung fehlgeschlagen. Überprüfe den Benutzernamen oder das Passwort.', 'SMTP-Fehler: Authentifizierung fehlgeschlagen. Überprüfen Sie den Benutzernamen oder das Passwort.' ),
			'SMTP error: connection to the SMTP server is not possible.' => array( 'SMTP-Fehler: Verbindung zum SMTP-Server nicht möglich.', 'SMTP-Fehler: Verbindung zum SMTP-Server nicht möglich.' ),
			'Save' => array( 'Speichern', 'Speichern' ),
			'Save settings' => array( 'Einstellungen speichern', 'Einstellungen speichern' ),
			'Saved.' => array( 'Gespeichert.', 'Gespeichert.' ),
			'Scheme' => array( 'Farbschema', 'Farbschema' ),
			'Select a role or individual user. Individual user rules take precedence over role rules.' => array( 'Wähle eine Rolle oder einen einzelnen Benutzer aus. Regeln für einzelne Benutzer haben Vorrang vor Rollenregeln.', 'Wählen Sie eine Rolle oder einen einzelnen Benutzer aus. Regeln für einzelne Benutzer haben Vorrang vor Rollenregeln.' ),
			'Select a user' => array( 'Benutzer auswählen', 'Benutzer auswählen' ),
			'Select plugins' => array( 'Plugins auswählen', 'Plugins auswählen' ),
			'Select the roles that should have their own profile page.' => array( 'Wähle die Rollen aus, die eine eigene Profilseite erhalten sollen.', 'Wählen Sie die Rollen aus, die eine eigene Profilseite erhalten sollen.' ),
			'Select themes' => array( 'Themes auswählen', 'Themes auswählen' ),
			'Send test email' => array( 'Test-E-Mail senden', 'Test-E-Mail senden' ),
			'Sender email' => array( 'Absender-E-Mail', 'Absender-E-Mail' ),
			'Sender name' => array( 'Absendername', 'Absendername' ),
			'Sessions' => array( 'Sitzungen', 'Sitzungen' ),
			'Settings' => array( 'Einstellungen', 'Einstellungen' ),
			'Show' => array( 'Anzeigen', 'Anzeigen' ),
			'Show all again' => array( 'Alle wieder anzeigen', 'Alle wieder anzeigen' ),
			'Show password' => array( 'Passwort anzeigen', 'Passwort anzeigen' ),
			'Sidebar background' => array( 'Hintergrund der Seitenleiste', 'Hintergrund der Seitenleiste' ),
			'Sidebar brand logo' => array( 'Markenlogo der Seitenleiste', 'Markenlogo der Seitenleiste' ),
			'Sidebar text color' => array( 'Textfarbe der Seitenleiste', 'Textfarbe der Seitenleiste' ),
			'Sidebar, Toolbar and Footer' => array( 'Seitenleiste, Toolbar und Footer', 'Seitenleiste, Toolbar und Footer' ),
			'Site health status' => array( 'Website-Zustand', 'Website-Zustand' ),
			'Success' => array( 'Erfolg', 'Erfolg' ),
			'Template was reset to default.' => array( 'Vorlage wurde auf Standard zurückgesetzt.', 'Vorlage wurde auf Standard zurückgesetzt.' ),
			'Template was saved.' => array( 'Vorlage wurde gespeichert.', 'Vorlage wurde gespeichert.' ),
			'Test email was sent to %s.' => array( 'Test-E-Mail wurde an %s gesendet.', 'Test-E-Mail wurde an %s gesendet.' ),
			'The PHP mail function is not available on this server. An SMTP plugin is required.' => array( 'Die PHP-Mail-Funktion ist auf diesem Server nicht verfügbar. Ein SMTP-Plugin wird benötigt.', 'Die PHP-Mail-Funktion ist auf diesem Server nicht verfügbar. Ein SMTP-Plugin wird benötigt.' ),
			'The custom profile page provides a simplified interface displaying only key fields, hiding unnecessary fields (like biography, website, social handles, etc.):' => array( 'Die benutzerdefinierte Profilseite bietet eine vereinfachte Oberfläche und zeigt nur wichtige Felder an. Unnötige Felder wie Biografie, Website und soziale Profile werden ausgeblendet:', 'Die benutzerdefinierte Profilseite bietet eine vereinfachte Oberfläche und zeigt nur wichtige Felder an. Unnötige Felder wie Biografie, Website und soziale Profile werden ausgeblendet:' ),
			'The email could not be prepared internally. Please check the sender address and email settings.' => array( 'Die E-Mail konnte intern nicht vorbereitet werden. Bitte überprüfe die Absenderadresse und die E-Mail-Einstellungen.', 'Die E-Mail konnte intern nicht vorbereitet werden. Bitte überprüfen Sie die Absenderadresse und die E-Mail-Einstellungen.' ),
			'The email message is empty.' => array( 'Die E-Mail-Nachricht ist leer.', 'Die E-Mail-Nachricht ist leer.' ),
			'The password should have at least 8 characters.' => array( 'Das Passwort muss mindestens 8 Zeichen enthalten.', 'Das Passwort muss mindestens 8 Zeichen enthalten.' ),
			'The passwords do not match.' => array( 'Die Passwörter stimmen nicht überein.', 'Die Passwörter stimmen nicht überein.' ),
			'The recipient list is empty.' => array( 'Die Empfängerliste ist leer.', 'Die Empfängerliste ist leer.' ),
			'The sender email address "%s" is invalid. Please enter a valid sender address or leave the field empty.' => array( 'Die Absender-E-Mail-Adresse „%s“ ist ungültig. Bitte gib eine gültige Absenderadresse ein oder lasse das Feld leer.', 'Die Absender-E-Mail-Adresse „%s“ ist ungültig. Bitte geben Sie eine gültige Absenderadresse ein oder lassen Sie das Feld leer.' ),
			'The specified sender address was rejected by the server.' => array( 'Die angegebene Absenderadresse wurde vom Server abgelehnt.', 'Die angegebene Absenderadresse wurde vom Server abgelehnt.' ),
			'The test email could not be sent.' => array( 'Die Test-E-Mail konnte nicht gesendet werden.', 'Die Test-E-Mail konnte nicht gesendet werden.' ),
			'Theme updates' => array( 'Theme-Updates', 'Theme-Updates' ),
			'There is no connection to the SMTP server.' => array( 'Es besteht keine Verbindung zum SMTP-Server.', 'Es besteht keine Verbindung zum SMTP-Server.' ),
			'This email address is already in use.' => array( 'Diese E-Mail-Adresse wird bereits verwendet.', 'Diese E-Mail-Adresse wird bereits verwendet.' ),
			'This is a test email with your branding.' => array( 'Dies ist eine Test-E-Mail mit deinem Branding.', 'Dies ist eine Test-E-Mail mit Ihrem Branding.' ),
			'This is sample content for the email preview.' => array( 'Dies ist ein Beispieltext für die E-Mail-Vorschau.', 'Dies ist ein Beispieltext für die E-Mail-Vorschau.' ),
			'This is the email footer.' => array( 'Dies ist dein E-Mail-Footer.', 'Dies ist Ihr E-Mail-Footer.' ),
			'This is your email footer.' => array( 'Dies ist dein E-Mail-Footer.', 'Dies ist Ihr E-Mail-Footer.' ),
			'Toolbar & Footer' => array( 'Toolbar & Footer', 'Toolbar & Footer' ),
			'Toolbar: remove WordPress logo' => array( 'Toolbar: WordPress-Logo entfernen', 'Toolbar: WordPress-Logo entfernen' ),
			'Translation updates' => array( 'Übersetzungs-Updates', 'Übersetzungs-Updates' ),
			'Type' => array( 'Typ', 'Typ' ),
			'Update Manager' => array( 'Update-Manager', 'Update-Manager' ),
			'Use image' => array( 'Bild verwenden', 'Bild verwenden' ),
			'Use this section to create new custom color schemes. Manage all schemes in the table above.' => array( 'Erstelle hier neue benutzerdefinierte Farbschemata. Verwalte alle Farbschemata in der Tabelle oben.', 'Erstellen Sie hier neue benutzerdefinierte Farbschemata. Verwalten Sie alle Farbschemata in der Tabelle oben.' ),
			'User Profile' => array( 'Benutzerprofil', 'Benutzerprofil' ),
			'User profile' => array( 'Benutzerprofil', 'Benutzerprofil' ),
			'User role' => array( 'Benutzerrolle', 'Benutzerrolle' ),
			'User rule' => array( 'Benutzerregel', 'Benutzerregel' ),
			'Username' => array( 'Benutzername', 'Benutzername' ),
			'Username (read-only)' => array( 'Benutzername (nur lesbar)', 'Benutzername (nur lesbar)' ),
			'Users keep their scheme; deleted schemes fall back to default.' => array( 'Benutzer behalten ihr Farbschema; gelöschte Farbschemata fallen auf den Standard zurück.', 'Benutzer behalten ihr Farbschema; gelöschte Farbschemata fallen auf den Standard zurück.' ),
			'Warning' => array( 'Warnung', 'Warnung' ),
			'WordPress' => array( 'WordPress', 'WordPress' ),
			'WordPress events and news' => array( 'WordPress-Veranstaltungen und -Neuigkeiten', 'WordPress-Veranstaltungen und -Neuigkeiten' ),
			'nnax Admin' => array( 'nnax Admin', 'nnax Admin' ),
			'nnax Admin stores configuration settings locally in the WordPress database to customize the admin area. No personal data is collected, stored, or processed by the plugin.' => array( 'nnax Admin speichert Konfigurationseinstellungen lokal in der WordPress-Datenbank, um den Administrationsbereich anzupassen. Das Plugin erfasst, speichert oder verarbeitet keine personenbezogenen Daten.', 'nnax Admin speichert Konfigurationseinstellungen lokal in der WordPress-Datenbank, um den Administrationsbereich anzupassen. Das Plugin erfasst, speichert oder verarbeitet keine personenbezogenen Daten.' ),
			'nnax Admin test email' => array( 'nnax Admin Test-E-Mail', 'nnax Admin Test-E-Mail' ),
			'recipient@example.com' => array( 'empfaenger@beispiel.de', 'empfaenger@beispiel.de' ),
		);

		$map = array();
		foreach ( $raw as $key => $values ) {
			$map[ $key ] = $values[ $idx ];
		}
		return $map;
	}
}
