# Bookshelf - Regal-Verwaltungssystem

Eine PHP-basierte Webanwendung zur Verwaltung von Bücherregalen mit mode_code-basiertem Authentifizierungssystem.

## Features

✅ **Mode-Code basierte Authentifizierung** - Drei Zugriffsmodi: view, edit, admin  
✅ **Regal-Management** - Erstellen, anzeigen und (admin) löschen von Regalen  
✅ **Responsive Design** - Schöne UI mit Gradient-Design  
✅ **AJAX-Funktionalität** - Dynamisches Laden ohne Seite zu neuladen  
✅ **UTF-8 Support** - Vollständige Internationalisierung  

## Projektstruktur

```
bookshelf/
├── index.php                 # Hauptseite mit Regal-Verwaltung
├── common.php               # Alle Funktionen und gemeinsamen Einstellungen (im Repository)
├── config.php               # Nur Konfiguration, keine Funktionen (außerhalb git)
├── config.php.example       # Vorlage für config.php
├── .htaccess                # Apache-Konfiguration
├── database/
│   └── create_shelves_table.sql   # Datenbank-Setup
├── api/
│   └── get_shelves.php      # API-Endpoint für Regal-Daten
└── uploads/                 # Regal-Bilder (wenn implementiert)
```

## Installation

### 1. Datenbank vorbereiten

```bash
# Erstelle die Datenbank (ersetze 'bookshelf' mit deinem DB-Namen)
mysql -u root -p
> CREATE DATABASE bookshelf;
> USE bookshelf;
> SOURCE database/create_shelves_table.sql;
```

### 2. Mode-Codes generieren

```bash
# Generiere sichere 40-stellige Mode-Codes für jeden Modus
php -r "echo bin2hex(random_bytes(20));"
```

Speichere diese in deiner Datenbank:

```sql
INSERT INTO access_modes (mode_id, mode_name, is_active) VALUES
('your_view_mode_code_here', 'view', TRUE),
('your_edit_mode_code_here', 'edit', TRUE),
('your_admin_mode_code_here', 'admin', TRUE);
```

### 3. config.php anlegen (außerhalb git!)

Kopiere `config.php.example` nach `config.php` und passe die Datenbank-Zugangsdaten an.

> [!IMPORTANT]
> `config.php` enthält ausschließlich Konfiguration (Zugangsdaten, `DEBUG_MODE`) und
> liegt nicht im Repository. Neue Funktionen und gemeinsame Einstellungen gehören in
> `common.php`, nie in `config.php`. Funktionen in `config.php` würden auf dem Server
> nicht mit dem Code aktualisiert und fehlen dort dann.

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');
define('DB_NAME', 'bookshelf');
```

### 4. Upload-Verzeichnis erstellen

Das Verzeichnis wird automatisch erstellt, aber stelle sicher, dass der Webserver Schreibzugriff hat:

```bash
chmod 755 uploads/
```

## Verwendung

### Mit Mode-Code aufrufen

```
http://localhost/bookshelf/?mode_code=your_40_character_code_here
```

### Zugriffsmodi

| Modus | Berechtigung |
|-------|-------------|
| **view** | Nur Lesen - Regale anschauen |
| **edit** | Regale erstellen und bearbeiten |
| **admin** | Alles + Regale löschen |

## API-Endpoints

### GET `/api/get_shelves.php`

Ruft alle Regale ab.

**Response:**
```json
{
  "success": true,
  "shelves": [
    {
      "id": 1,
      "ort": "Wohnzimmer",
      "name": "Klassiker",
      "last_visit": "2026-11-27 13:19:53",
      "images": null,
      "created_at": "2026-11-27 13:15:00"
    }
  ],
  "count": 1
}
```

### POST `/index.php` - Aktionen

#### Regal hinzufügen (edit/admin)
```
action=add_shelf
ort=Wohnzimmer
name=Science Fiction
```

#### Regal ändern (edit/admin)
```
action=update_shelf
id=1
ort=Schlafzimmer
name=Klassiker
```

#### Regal löschen (admin only)
```
action=delete_shelf
id=1
```

## Datenbanktabellen

### access_modes
```sql
- id (INT, PK)
- mode_id (VARCHAR 40, UNIQUE) - 40-stelliger Zugangsschlüssel
- mode_name (VARCHAR 50) - view | edit | admin
- is_active (BOOLEAN) - Aktiviert/Deaktiviert
- created_at (DATETIME)
```

### shelves
```sql
- id (INT, PK, AUTO_INCREMENT)
- ort (VARCHAR 255) - Standort
- name (VARCHAR 255) - Regalname
- last_visit (DATETIME) - Letzter Besuch (auto-update)
- images (LONGTEXT) - Bilder (JSON oder URLs)
- created_at (DATETIME) - Erstellungsdatum
```

## Sicherheit

✅ **Mode-Code Validierung** - Alle Requests validieren den Code  
✅ **Prepared Statements** - SQL-Injection Schutz  
✅ **Input-Sanitization** - HTML-Escaping in der UI  
✅ **Session Management** - Sichere Session-Behandlung  
✅ **.htaccess Schutz** - Sensible Dateien geschützt  
✅ **SQL-Dateienbindung** - Datenbank-Schema versioniert  

## Entwicklung

### Lokale Entwicklung

```bash
# In der Apache-Konfiguration virtuellen Host erstellen
DocumentRoot: C:\Users\DE15347\OneDrive - ATOS\workSP\projects\VisualCode_AI\Bookshelf
```

### Debug-Mode

```php
// In config.php ist DEBUG_MODE automatisch bei lokalem Host aktiviert
define('DEBUG_MODE', true);  // Zeigt Fehler an
```

## Erweiterungsmöglichkeiten

- [ ] Bücher-Management pro Regal
- [ ] Benutzerprofile
- [ ] Suchfunktion
- [ ] Bildergalerie für Regale
- [ ] Export/Import (CSV, JSON)
- [ ] Statistiken und Reports

## Lizenz

Privat für das Bookshelf-Projekt

## Support

Fragen? Siehe `SETUP.md` für ausführlichere Installationsanleitung.
