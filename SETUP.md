# Bookshelf Setup Guide

Schritt-für-Schritt Anleitung zur Installation und Konfiguration von Bookshelf.

## Voraussetzungen

- PHP 7.4+ (empfohlen: 8.0+)
- MariaDB/MySQL 5.7+
- Apache mit mod_rewrite aktiviert
- Texteditor für `config.php` Anpassungen

## Installation Schritt für Schritt

### Schritt 1: Datenbankverbindung konfigurieren

**WICHTIG**: Die Datei `config.php` liegt nicht im Repository und enthält ausschließlich Konfiguration. Funktionen und gemeinsame Einstellungen gehören in `common.php`, nie in `config.php`.

```bash
# Kopiere config.php.example nach config.php und ändere folgende Werte:
```

Öffne `config.php` und aktualisiere:

```php
define('DB_HOST', 'your_host');        // z.B. localhost oder 127.0.0.1
define('DB_USER', 'your_username');    // Datenbank-Benutzer
define('DB_PASS', 'your_password');    // Datenbank-Passwort (sicher!)
define('DB_NAME', 'bookshelf');        // Datenbank-Name
```

### Schritt 2: Datenbank erstellen

```bash
# Verbinde mit deinem MySQL/MariaDB Server
mysql -u root -p
```

```sql
-- Erstelle die Datenbank
CREATE DATABASE bookshelf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Gib Benutzer Berechtigung
GRANT ALL PRIVILEGES ON bookshelf.* TO 'your_username'@'localhost' IDENTIFIED BY 'your_password';
FLUSH PRIVILEGES;

-- Wechsle zur Datenbank
USE bookshelf;

-- Importiere das Schema
SOURCE /path/to/bookshelf/database/create_shelves_table.sql;
```

### Schritt 3: Mode-Codes generieren

Du brauchst 40-stellige hexadezimale Codes für jeden Zugriffsmodus.

**Methode 1: PHP CLI**

```bash
php -r "for ($i = 0; $i < 3; $i++) echo bin2hex(random_bytes(20)) . \"\n\";"
```

**Methode 2: OpenSSL**

```bash
openssl rand -hex 20
openssl rand -hex 20
openssl rand -hex 20
```

**Beispiel-Output:**
```
abc1234567890def1234567890abc1234567890  # view_code
def4567890abc1234567890def4567890abc123  # edit_code
123890abc1234567890def4567890abc123def45  # admin_code
```

### Schritt 4: Mode-Codes in Datenbank speichern

```sql
-- Ersetze die Codes mit deinen generierten Codes!
INSERT INTO access_modes (mode_id, mode_name, is_active) VALUES
('abc1234567890def1234567890abc1234567890', 'view', TRUE),
('def4567890abc1234567890def4567890abc123', 'edit', TRUE),
('123890abc1234567890def4567890abc123def45', 'admin', TRUE);
```

### Schritt 5: Apache Virtual Host konfigurieren

Erstelle einen Virtual Host in Apache:

```apache
<VirtualHost *:80>
    ServerName bookshelf.local
    DocumentRoot "C:\Users\DE15347\OneDrive - ATOS\workSP\projects\VisualCode_AI\Bookshelf"
    
    <Directory "C:\Users\DE15347\OneDrive - ATOS\workSP\projects\VisualCode_AI\Bookshelf">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Oder verwende einen existierenden Host:
```
http://localhost/bookshelf/
```

### Schritt 6: Upload-Verzeichnis Berechtigungen

```bash
# Stelle sicher, dass das uploads Verzeichnis beschreibbar ist
chmod 755 uploads/
```

### Schritt 7: .htaccess Test

Teste ob mod_rewrite funktioniert:

```bash
# In der Bookshelf-Root:
# Der Web-Root sollte .htaccess lesen und anwenden
```

## Erste Verwendung

### URLs für verschiedene Zugriffsmodi

```
# View Mode (nur lesen)
http://localhost/bookshelf/?mode_code=abc1234567890def1234567890abc1234567890

# Edit Mode (erstellen & bearbeiten)
http://localhost/bookshelf/?mode_code=def4567890abc1234567890def4567890abc123

# Admin Mode (alles)
http://localhost/bookshelf/?mode_code=123890abc1234567890def4567890abc123def45
```

### Teste die Installation

1. Öffne eine der obigen URLs
2. Du solltest sehen:
   - Header mit "Bookshelf" und Modus-Info
   - "Keine Regale vorhanden" Meldung
   - (Edit/Admin) Formular zum Hinzufügen eines Regals

3. Füge ein Test-Regal hinzu:
   - Standort: "Wohnzimmer"
   - Name: "Test-Regal"
   - Klick: "Regal hinzufügen"

4. Das Regal sollte in der Liste erscheinen

## Häufige Probleme

### Problem: "Keine gültiger Mode-Code angegeben"
**Lösung**: Stelle sicher, dass die URL den `mode_code` Parameter enthält

```
❌ http://localhost/bookshelf/
✅ http://localhost/bookshelf/?mode_code=abc1234567890def1234567890abc1234567890
```

### Problem: "Datenbankverbindungsfehler"
**Lösungen:**
1. Prüfe config.php - sind DB-Zugangsdaten korrekt?
2. Ist der MySQL/MariaDB Service laufend?
3. Existiert die Datenbank?

```bash
# Test-Verbindung
mysql -h localhost -u your_user -p your_password -D bookshelf -e "SELECT 1;"
```

### Problem: "Headers already sent"
**Lösung**: Stelle sicher, dass keine Whitespace vor `<?php` im config.php

### Problem: AJAX funktioniert nicht
**Lösungen:**
1. Prüfe die Browser-Konsole (F12) auf JavaScript-Fehler
2. Prüfe ob jQuery geladen wird
3. Stelle sicher, dass Session korrekt läuft

## Sicherheitstipps

⚠️ **Wichtig für Production:**

1. **config.php schützen**
   ```apache
   <FilesMatch "config\.php">
       Deny from all
   </FilesMatch>
   ```

2. **Mode-Codes rotieren**
   - Ändere Mode-Codes regelmäßig
   - Deaktiviere alte Codes:
   ```sql
   UPDATE access_modes SET is_active = FALSE WHERE mode_id = 'old_code';
   ```

3. **HTTPS verwenden**
   ```apache
   <IfModule mod_ssl.c>
       SSLEngine on
       SSLCertificateFile /path/to/certificate.crt
       SSLCertificateKeyFile /path/to/private.key
   </IfModule>
   ```

4. **SQL-Backups**
   ```bash
   mysqldump -u root -p bookshelf > bookshelf_backup.sql
   ```

5. **Logs monitoren**
   ```bash
   tail -f /var/log/apache2/error.log
   tail -f /path/to/bookshelf/uploads/php_error.log
   ```

## Debugging aktivieren

Für Entwicklung, in `config.php`:

```php
// Zeige Fehler während Entwicklung
if ($localserver === "your-dev-machine") {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
```

## Nächste Schritte

Nach erfolgreicher Installation:

1. ✅ Teste alle drei Modi (view, edit, admin)
2. ✅ Erstelle einige Test-Regale
3. ✅ Teste Löschen-Funktion (admin)
4. ✅ Prüfe dass Lesemodus wirklich read-only ist
5. ✅ Konfiguriere Backups

## Weitere Dokumentation

Siehe auch:
- [README.md](README.md) - Feature-Übersicht und API-Dokumentation
- [database/create_shelves_table.sql](database/create_shelves_table.sql) - Datenbankschema
- [.htaccess](.htaccess) - Apache-Sicherheitskonfiguration
