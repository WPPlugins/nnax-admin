<?php
/**
 * German translations for the base plugin.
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
		$translations = self::map();
		return $translations[ $text ] ?? $translation;
	}

	public static function translate_plural( string $translation, string $single, string $plural, int $number, string $domain ): string {
		$translations = self::map();
		if ( isset( $translations[ $single ], $translations[ $plural ] ) ) {
			return 1 === $number ? $translations[ $single ] : $translations[ $plural ];
		}

		return $translation;
	}

	private static function map(): array {
		return array(
			'Required plugin file is missing: %s' => 'Die erforderliche Plugin-Datei fehlt: %s',
			'Default' => 'Standard',
			'Light' => 'Hell',
			'Import successful - %d items were applied.' => 'Import erfolgreich – %d Elemente wurden übernommen.',
			'Import completed.' => 'Import abgeschlossen.',
			'Success' => 'Erfolg',
			'Notice' => 'Hinweis',
			'Warning' => 'Warnung',
			'Error' => 'Fehler',
			'No access.' => 'Kein Zugriff.',
			'nnax Admin stores configuration settings locally in the WordPress database to customize the admin area. No personal data is collected, stored, or processed by the plugin.' => 'nnax Admin speichert Konfigurationseinstellungen lokal in der WordPress-Datenbank, um den Administrationsbereich anzupassen. Das Plugin erfasst, speichert oder verarbeitet keine personenbezogenen Daten.',
			'Saved.' => 'Gespeichert.',
			'Reset complete.' => 'Zurücksetzen abgeschlossen.',
			'nnax Admin' => 'nnax Admin',
			'%d Update' => '%d Aktualisierung',
			'%d Updates' => '%d Aktualisierungen',
			'My profile' => 'Mein Profil',
			'Please enter a valid email address.' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
			'This email address is already in use.' => 'Diese E-Mail-Adresse wird bereits verwendet.',
			'The passwords do not match.' => 'Die Passwörter stimmen nicht überein.',
			'The password should have at least 8 characters.' => 'Das Passwort muss mindestens 8 Zeichen enthalten.',
			'Profile saved.' => 'Profil gespeichert.',
			'Profile saved. Password was changed.' => 'Profil gespeichert. Das Passwort wurde geändert.',
			'All other sessions were logged out.' => 'Alle anderen Sitzungen wurden abgemeldet.',
			'Color scheme' => 'Farbschema',
			'Color scheme selection is not available.' => 'Die Auswahl des Farbschemas ist nicht verfügbar.',
			'Username' => 'Benutzername',
			'First name' => 'Vorname',
			'Last name' => 'Nachname',
			'Email' => 'E-Mail',
			'New password' => 'Neues Passwort',
			'Generate new password' => 'Neues Passwort generieren',
			'Show password' => 'Passwort anzeigen',
			'Show' => 'Anzeigen',
			'Cancel password change' => 'Passwortänderung abbrechen',
			'Leave empty if the password should stay unchanged.' => 'Leer lassen, wenn das Passwort unverändert bleiben soll.',
			'Save' => 'Speichern',
			'Sessions' => 'Sitzungen',
			'Logs you out on all other devices/browsers. This session stays active.' => 'Meldet dich auf allen anderen Geräten und in allen anderen Browsern ab. Diese Sitzung bleibt aktiv.',
			'Log out everywhere' => 'Überall abmelden',
			'Choose image' => 'Bild auswählen',
			'Use image' => 'Bild verwenden',
			'Choose file' => 'Datei auswählen',
			'No file selected' => 'Keine Datei ausgewählt',
			'Logo' => 'Logo',
			'This is the email footer.' => 'Dies ist der E-Mail-Footer.',
			'This is sample content for the email preview.' => 'Dies ist ein Beispieltext für die E-Mail-Vorschau.',
			'Name' => 'Name',
			'Pending' => 'Ausstehend',
			'Logo & Design' => 'Logo & Design',
			'Toolbar & Footer' => 'Toolbar & Footer',
			'Menu Editor' => 'Menü-Editor',
			'Update Manager' => 'Update-Manager',
			'User Profile' => 'Benutzerprofil',
			'Settings' => 'Einstellungen',
			'Read-only access enabled' => 'Nur-Lese-Zugriff aktiviert',
			'Changes and critical actions are disabled for your role.' => 'Änderungen und wichtige Aktionen sind für deine Rolle deaktiviert.',
			'Logo and Design' => 'Logo und Design',
			'Customize the logo and admin design.' => 'Logo und Admin-Design anpassen.',
			'Primary color' => 'Primärfarbe',
			'Accent color' => 'Akzentfarbe',
			'Icon - normal' => 'Icon – normal',
			'Icon - active' => 'Icon – aktiv',
			'Sidebar brand logo' => 'Markenlogo der Seitenleiste',
			'Sidebar background' => 'Hintergrund der Seitenleiste',
			'Sidebar text color' => 'Textfarbe der Seitenleiste',
			'Active menu item - background' => 'Aktiver Menüpunkt – Hintergrund',
			'Active menu item - text' => 'Aktiver Menüpunkt – Text',
			'Fonts' => 'Schriftarten',
			'Color scheme settings' => 'Farbschema-Einstellungen',
			'Rename, set a default, enable/disable, or delete.' => 'Umbenennen, als Standard festlegen, aktivieren/deaktivieren oder löschen.',
			'Users keep their scheme; deleted schemes fall back to default.' => 'Benutzer behalten ihr Farbschema; gelöschte Farbschemata fallen auf den Standard zurück.',
			'Scheme' => 'Farbschema',
			'Type' => 'Typ',
			'Colors' => 'Farben',
			'Active' => 'Aktiv',
			'Delete' => 'Löschen',
			'Custom' => 'Benutzerdefiniert',
			'WordPress' => 'WordPress',
			'Deleted color schemes' => 'Gelöschte Farbschemata',
			'No deleted color schemes.' => 'Keine gelöschten Farbschemata.',
			'Actions' => 'Aktionen',
			'Restore' => 'Wiederherstellen',
			'Remove permanently' => 'Dauerhaft entfernen',
			'Custom color schemes' => 'Benutzerdefinierte Farbschemata',
			'Use this section to create new custom color schemes. Manage all schemes in the table above.' => 'Erstelle hier neue benutzerdefinierte Farbschemata. Verwalte alle Farbschemata in der Tabelle oben.',
			'Add custom color scheme' => 'Benutzerdefiniertes Farbschema hinzufügen',
			'Save settings' => 'Einstellungen speichern',
			'Reset' => 'Zurücksetzen',
			'Menu customization' => 'Menü-Anpassung',
			'Hide menu items and customize the menu order.' => 'Menüpunkte ausblenden und die Menü-Reihenfolge anpassen.',
			'Hide menu items' => 'Menüpunkte ausblenden',
			'Show all again' => 'Alle wieder anzeigen',
			'Read-only access: editing menu visibility requires edit rights for this area.' => 'Nur-Lese-Zugriff: Zum Bearbeiten der Menü-Sichtbarkeit werden Bearbeitungsrechte für diesen Bereich benötigt.',
			'Order (sort via drag and drop)' => 'Reihenfolge (per Drag-and-drop sortieren)',
			'Drag the menu items into the desired order.' => 'Ziehe die Menüpunkte in die gewünschte Reihenfolge.',
			'Reset order' => 'Reihenfolge zurücksetzen',
			'Read-only access: changing the menu order requires edit rights for this area.' => 'Nur-Lese-Zugriff: Zum Ändern der Menü-Reihenfolge werden Bearbeitungsrechte für diesen Bereich benötigt.',
			'Hide nnax Admin?' => 'nnax Admin ausblenden?',
			'If you hide the nnax Admin menu item, the settings pages will no longer be visible in the sidebar. You can still access the settings anytime via the "Settings" link in the plugin overview page.' => 'Wenn du den nnax-Admin-Menüpunkt ausblendest, sind die Einstellungsseiten nicht mehr in der Seitenleiste sichtbar. Du kannst jederzeit über den Link „Einstellungen“ auf der Plugin-Übersichtsseite auf die Einstellungen zugreifen.',
			'Cancel' => 'Abbrechen',
			'Hide Menu Item' => 'Menüpunkt ausblenden',
			'Sidebar, Toolbar and Footer' => 'Seitenleiste, Toolbar und Footer',
			'Customize the sidebar, toolbar, and footer bar.' => 'Seitenleiste, Toolbar und Footer-Leiste anpassen.',
			'Toolbar: remove WordPress logo' => 'Toolbar: WordPress-Logo entfernen',
			'Admin footer text' => 'Admin-Footer-Text',
			'Remove admin footer completely' => 'Admin-Footer vollständig entfernen',
			'Hide the various updates' => 'Die verschiedenen Updates ausblenden',
			'Core updates' => 'WordPress-Core-Updates',
			'Plugin updates' => 'Plugin-Updates',
			'Theme updates' => 'Theme-Updates',
			'Translation updates' => 'Übersetzungs-Updates',
			'Individual themes' => 'Einzelne Themes',
			'Select themes' => 'Themes auswählen',
			'(expand and collapse)' => '(auf- und zuklappen)',
			'Individual plugins' => 'Einzelne Plugins',
			'Select plugins' => 'Plugins auswählen',
			'User profile' => 'Benutzerprofil',
			'Configuring profile pages for user roles' => 'Profilseiten für Benutzerrollen konfigurieren',
			'Enable custom profile page' => 'Benutzerdefinierte Profilseite aktivieren',
			'Page Slug' => 'Seiten-Slug',
			'Allowed roles' => 'Erlaubte Rollen',
			'Select the roles that should have their own profile page.' => 'Wähle die Rollen aus, die eine eigene Profilseite erhalten sollen.',
			'Profile fields' => 'Profilfelder',
			'The custom profile page provides a simplified interface displaying only key fields, hiding unnecessary fields (like biography, website, social handles, etc.):' => 'Die benutzerdefinierte Profilseite bietet eine vereinfachte Oberfläche und zeigt nur wichtige Felder an. Unnötige Felder wie Biografie, Website und soziale Profile werden ausgeblendet:',
			'Color scheme selection' => 'Auswahl des Farbschemas',
			'Username (read-only)' => 'Benutzername (nur lesbar)',
			'First & Last name' => 'Vor- und Nachname',
			'Email address' => 'E-Mail-Adresse',
			'Password generator & change' => 'Passwortgenerator und Passwortänderung',
			'Active sessions (log out of all other sessions)' => 'Aktive Sitzungen (von allen anderen Sitzungen abmelden)',
		);
	}
}
