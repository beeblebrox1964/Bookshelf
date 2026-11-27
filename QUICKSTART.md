# Bookshelf - Schnellstart (5 Minuten)

## 1️⃣ Datenbank vorbereiten (2 Min)

```bash
# MySQL/MariaDB öffnen
mysql -u root -p
```

```sql
-- Database erstellen
CREATE DATABASE bookshelf;
USE bookshelf;

-- Tabellen erstellen (alles aus dieser Datei: database/create_shelves_table.sql)
-- Kopiere den gesamten SQL-Inhalt hier rein
```

## 2️⃣ Mode-Codes generieren (1 Min)

```bash
php -r "for ($i = 0; $i < 3; $i++) echo bin2hex(random_bytes(20)) . \"\n\";"
```

**Ergebnis: 3 Codes für view, edit, admin**

Beispiel:
```
abc123def456... (view)
def456abc123... (edit)  
123abc456def... (admin)
```

## 3️⃣ Codes in Datenbank eintragen (1 Min)

```sql
INSERT INTO access_modes (mode_id, mode_name, is_active) VALUES
('abc123def456...', 'view', TRUE),
('def456abc123...', 'edit', TRUE),
('123abc456def...', 'admin', TRUE);
```

## 4️⃣ config.php anpassen (1 Min)

Öffne `config.php` und ändere:

```php
define('DB_HOST', 'localhost');     // Dein Host
define('DB_USER', 'root');          // Dein Benutzer
define('DB_PASS', '');              // Dein Passwort
define('DB_NAME', 'bookshelf');     // DB Name
```

Speichern!

## ✅ Fertig! Jetzt testen:

```
http://localhost/bookshelf/?mode_code=abc123def456...
```

**Du solltest sehen:**
- 🎄 "Bookshelf" Header
- 📍 Modus: view
- 📖 "Keine Regale vorhanden"

---

## Edit-Mode testen

```
http://localhost/bookshelf/?mode_code=def456abc123...
```

**Zusätzlich angezeigt:**
- ➕ Formular "Neues Regal hinzufügen"

**Teste:**
1. Standort: "Wohnzimmer"
2. Name: "Klassiker"
3. "Regal hinzufügen" klicken ✅

Regal sollte unten erscheinen!

---

## Admin-Mode testen

```
http://localhost/bookshelf/?mode_code=123abc456def...
```

**Zusätzlich angezeigt:**
- 🗑️ "Löschen" Button pro Regal

**Teste:**
1. Klick auf "Löschen"
2. Bestätige die Frage ✅

Regal sollte verschwinden!

---

## Probleme? 

### "Kein Mode-Code" Fehler
→ URL hat keinen `?mode_code=...` Parameter

### Datenbankfehler
→ Prüfe Zugangsdaten in `config.php`
→ Ist MySQL Service laufend?

### AJAX funktioniert nicht
→ Öffne Browser-Konsole (F12)
→ Suche nach roten Fehlern

Siehe **SETUP.md** für detaillierte Fehlerlösung.

---

## Nächste Schritte

- [ ] Regale mit mehr Daten testen (Bilder, etc.)
- [ ] Mode-Codes sichern / rotieren
- [ ] HTTPS aktivieren (Production)
- [ ] Backups einrichten
- [ ] Weitere Modi nach Bedarf erweitern

**Viel Erfolg mit Bookshelf! 📚**
