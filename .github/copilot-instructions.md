# Hinweise für Copilot und Mitwirkende

## Code-Organisation

* Alle PHP-Funktionen und gemeinsamen Einstellungen stehen in `common.php`.
* `config.php` enthält nur Konfiguration (Datenbank-Zugangsdaten, `DEBUG_MODE`). Dort dürfen keine Funktionen stehen.
* `config.php` liegt nicht im Repository (`.gitignore`); Änderungen daran erreichen den Server nicht. Neue Funktionen in `config.php` würden dort fehlen.
* Seiten und API-Dateien laden `common.php`, nie direkt `config.php`.
* `config.php.example` ist die versionierte Vorlage und enthält ebenfalls nur Konfiguration.
