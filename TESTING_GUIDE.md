# 🧪 Testing Guide - Bookshelf Application

Umfassender Test-Guide für die Bookshelf-Anwendung mit Regal-Verwaltung und Bildupload.

## Vorbereitung

### 1. Umgebung Setup
```bash
# PHP/Apache starten
# MariaDB starten
# Stelle sicher, dass /uploads/ Verzeichnis existiert und beschreibbar ist
mkdir -p uploads
chmod 777 uploads
```

### 2. Datenbank initialisieren
```bash
mysql -u root -p < database/create_shelves_table.sql
```

### 3. Test-Daten einfügen (optional)
```sql
INSERT INTO shelves (name, ort) VALUES 
  ('Wohnzimmer Bücherregal', 'Wohnzimmer'),
  ('Küchenschrank', 'Küche'),
  ('Homeoffice Regal', 'Homeoffice');
```

---

## Test-Szenarien

### A. Authentifizierung & Mode-Codes

#### Test A1: Mode-Code Validierung
**Ziel:** Stelle sicher, dass mode_code korrekt validiert wird

**Schritte:**
1. Öffne `index.php`
2. Wähle Mode-Code aus Dropdown (view/edit/admin)
3. Überprüfe, dass URL den Code enthält: `index.php?mode_code=...`
4. Versuche mit ungültigem Code auf `shelf.php` zuzugreifen

**Erwartet:**
- ✅ Gültiger Code: Seite lädt normal
- ✅ Ungültiger Code: Fehler oder Redirect zu Login

---

### B. Regal-Verwaltung (index.php)

#### Test B1: Regale auflisten
**Ziel:** Stelle sicher, dass Regale korrekt angezeigt werden

**Schritte:**
1. Öffne `index.php` mit gültigem mode_code
2. Überprüfe die Regalliste

**Erwartet:**
- ✅ Alle Regale sind sichtbar
- ✅ Jedes Regal zeigt: Name, Standort, Erstellungsdatum, Letzter Besuch
- ✅ Regale sind als Karten formatiert

#### Test B2: Regal hinzufügen
**Ziel:** Neue Regale erstellen

**Schritte:**
1. Öffne `index.php` im Edit/Admin Mode
2. Gebe "Testkammer" als Name ein
3. Gebe "Testzimmer" als Standort ein
4. Klick "Regal hinzufügen"

**Erwartet:**
- ✅ Regal wird erstellt
- ✅ Regal erscheint in der Liste
- ✅ Erfolgs-Nachricht wird angezeigt

#### Test B3: Regal löschen (Admin only)
**Ziel:** Nur Admin kann Regale löschen

**Schritte:**
1. Wechsle zu Admin Mode
2. Klick "🗑️ Löschen" auf ein Regal
3. Bestätige Löschen

**Erwartet:**
- ✅ Regal wird gelöscht
- ✅ Alle zugehörigen Bilder werden gelöscht
- ✅ Dateiensystem wird aufgeräumt
- ✅ Fehlermeldung in View/Edit Mode (kein Button)

#### Test B4: "Bilder verwalten" Button
**Ziel:** Link zu shelf.php funktioniert korrekt

**Schritte:**
1. Öffne `index.php`
2. Klick "📸 Bilder verwalten" auf beliebigem Regal

**Erwartet:**
- ✅ Url: `shelf.php?id={id}&mode_code={code}`
- ✅ shelf.php lädt ohne Fehler
- ✅ Regal-Informationen werden angezeigt

---

### C. Shelf-Detail Seite (shelf.php)

#### Test C1: Regal-Informationen anzeigen
**Ziel:** Details des Regals korrekt anzeigen

**Schritte:**
1. Öffne `shelf.php?id=1&mode_code=...`
2. Überprüfe die angezeigten Informationen

**Erwartet:**
- ✅ Regalnamen wird angezeigt
- ✅ Standort wird angezeigt
- ✅ Bildanzahl wird angezeigt (z.B. "0 Bilder")

#### Test C2: Zugriffskontrolle - View Mode
**Ziel:** View Mode sollte nur Anzeige ermöglichen

**Schritte:**
1. Öffne shelf.php im View Mode
2. Überprüfe Upload-Buttons

**Erwartet:**
- ✅ Upload-Buttons sind deaktiviert/versteckt
- ✅ Delete-Buttons sind deaktiviert/versteckt
- ✅ Bilder können angesehen werden

#### Test C3: Zugriffskontrolle - Edit Mode
**Ziel:** Edit Mode ermöglicht Upload & Delete

**Schritte:**
1. Öffne shelf.php im Edit Mode
2. Überprüfe Upload-Buttons
3. Versuche Bild hochzuladen

**Erwartet:**
- ✅ Upload-Buttons sind aktiv
- ✅ Delete-Buttons sind aktiv (später)
- ✅ Bilder können hochgeladen werden

---

### D. Datei-Upload

#### Test D1: Datei hochladen (File Input)
**Ziel:** Upload via Datei-Auswahl funktioniert

**Schritte:**
1. Öffne shelf.php im Edit Mode
2. Klick "📁 Datei auswählen"
3. Wähle JPG/PNG Testbild (< 10MB)
4. Überprüfe Upload

**Erwartet:**
- ✅ Datei wird akzeptiert
- ✅ Upload startet automatisch
- ✅ Erfolgs-Nachricht wird angezeigt
- ✅ Bild erscheint in Galerie
- ✅ Datei wird in `/uploads/shelf_1_*.jpg` gespeichert

#### Test D2: Datei-Validierung - Falscher Typ
**Ziel:** Nur Bilder werden akzeptiert

**Schritte:**
1. Versuche PDF/TXT/ZIP hochzuladen

**Erwartet:**
- ✅ Fehlermeldung: "Dateityp nicht erlaubt"
- ✅ Upload wird blockiert
- ✅ Datei wird nicht gespeichert

#### Test D3: Datei-Validierung - Zu große Datei
**Ziel:** Größenlimit wird durchgesetzt

**Schritte:**
1. Versuche Datei > 10MB hochzuladen

**Erwartet:**
- ✅ Fehlermeldung: "Datei zu groß (max. 10MB)"
- ✅ Upload wird blockiert

#### Test D4: Drag & Drop Upload
**Ziel:** Drag & Drop funktioniert

**Schritte:**
1. Öffne shelf.php
2. Ziehe Bild auf "Upload-Bereich"

**Erwartet:**
- ✅ Upload-Bereich wird hervorgehoben (dragover)
- ✅ Bild wird hochgeladen nach Drop
- ✅ Galerie wird aktualisiert

#### Test D5: Mehrfach-Upload
**Ziel:** Mehrere Bilder können hochgeladen werden

**Schritte:**
1. Lade 5 verschiedene Bilder hoch
2. Überprüfe Galerie

**Erwartet:**
- ✅ Alle 5 Bilder erscheinen in Galerie
- ✅ Bildanzahl ist korrekt (z.B. "5 Bilder")
- ✅ Alle Dateiensystem-Einträge existieren

---

### E. Kamera-Integration

#### Test E1: Kamera auf Smartphone
**Ziel:** HTML5 Kamera-Capture funktioniert

**Voraussetzung:** Smartphone mit Kamera

**Schritte:**
1. Öffne shelf.php im Edit Mode auf Smartphone
2. Klick "📷 Kamera" Button
3. App fordert Kamera-Zugriff an
4. Mache Foto

**Erwartet:**
- ✅ Native Kamera-App öffnet sich
- ✅ Foto kann aufgenommen werden
- ✅ Foto wird nach Bestätigung hochgeladen
- ✅ Foto erscheint in Galerie

#### Test E2: Kamera auf Desktop
**Ziel:** Desktop Browser zeigt Datei-Picker

**Schritte:**
1. Öffne shelf.php im Desktop Browser
2. Klick "📷 Kamera" Button

**Erwartet:**
- ✅ Datei-Picker öffnet sich (nicht Kamera)
- ✅ Datei kann ausgewählt werden

#### Test E3: Kamera-Berechtigungen (Mobile)
**Ziel:** Berechtigungen werden korrekt angefordert

**Schritte:**
1. Öffne shelf.php auf Smartphone
2. Klick "📷 Kamera"
3. Browser fordert Berechtigung an
4. Verweigere Zugriff

**Erwartet:**
- ✅ Berechtigungs-Dialog wird angezeigt
- ✅ Bei Ablehnung: Browser zeigt Fehler
- ✅ Benutzer kann es später erneut versuchen

---

### F. Bildverwaltung

#### Test F1: Bildgalerie anzeigen
**Ziel:** Alle Bilder eines Regals werden angezeigt

**Schritte:**
1. Stelle sicher, dass Regal 3+ Bilder hat
2. Öffne shelf.php für dieses Regal
3. Überprüfe Galerie

**Erwartet:**
- ✅ Alle Bilder werden angezeigt
- ✅ Bilder sind in Grid-Layout angeordnet
- ✅ Größe/Aspect Ratio ist konsistent
- ✅ Ladedatum wird angezeigt

#### Test F2: Bild löschen
**Ziel:** Bilder können gelöscht werden

**Schritte:**
1. Öffne die Regalübersicht im Edit Mode
2. Klicke beim Regal auf "Bilder löschen"
3. Wähle das Bild anhand der Vorschau und klicke "Löschen"
4. Bestätige das Löschen

**Erwartet:**
- ✅ Bestätigungs-Dialog wird angezeigt
- ✅ Nach Bestätigung wird Bild aus Galerie entfernt
- ✅ Dateiensystem-Eintrag wird gelöscht
- ✅ DB-Eintrag wird gelöscht
- ✅ Die Liste wird aktualisiert

#### Test F3: Bildabfrage nach Löschen
**Ziel:** Gelöschte Bilder sind wirklich weg

**Schritte:**
1. Lösche ein Bild in der Regalübersicht
2. Aktualisiere Browser
3. Überprüfe Dateiensystem

**Erwartet:**
- ✅ Bild fehlt in Galerie nach Refresh
- ✅ Datei fehlt in `/uploads/`
- ✅ DB-Abfrage zeigt kein Bild: `SELECT * FROM shelf_images WHERE id = X`

#### Test F4: Löschen im View Mode nicht möglich
**Ziel:** View Mode verhindert Löschen

**Schritte:**
1. Öffne die Regalübersicht im View Mode
2. Überprüfe Delete-Buttons

**Erwartet:**
- ✅ Delete-Buttons sind versteckt/deaktiviert
- ✅ Direkter AJAX-Request wird blockiert

#### Test F5: Bildansicht und Drehung

1. Öffne im Edit Mode ein Bild in der Galerie.
2. Vergrößere und verkleinere das Bild und drehe es mit "Links" und "Rechts" jeweils um 90 Grad.
3. Schließe die Ansicht und lade die Seite neu.
4. Öffne dasselbe Bild im View Mode.

**Erwartet:**
- ✅ Ein Klick auf das Bild öffnet die Ansicht ohne Löschdialog.
- ✅ Das Bild kann gezoomt und im Bildbereich gescrollt werden.
- ✅ Die Drehung bleibt nach dem Neuladen und im View Mode erhalten.
- ✅ Die Vorschaubilder in der Galerie zeigen bei 90 und 270 Grad ebenfalls die richtige Ausrichtung.
- ✅ Im View Mode gibt es keine Drehknöpfe; ein direkter Drehrequest wird abgelehnt.
- ✅ Nach vier Drehungen ist die ursprüngliche Ausrichtung wiederhergestellt.

#### Test F6: Bücher markieren

1. Richte zwei Edit-Zugänge mit unterschiedlichen Namen und Farben ein.
2. Setze mit beiden Zugängen Markierungen auf demselben Bild.
3. Zoome und drehe das Bild; lade anschließend die Seite neu.
4. Entferne mit einem Zugang die letzte eigene Markierung und wähle mit
   "RM Bereich" ein Rechteck über eigenen und fremden Markierungen.
5. Öffne das Bild im View Mode und lösche danach das Bild als berechtigter Benutzer.

**Erwartet:**
- ✅ Beide Zugänge sehen alle Markierungen mit der zugehörigen Farbe und Legende.
- ✅ Markierungen bleiben nach Zoom, Drehung und Neuladen auf denselben Bildstellen.
- ✅ Rückgängig und Bereichsauswahl entfernen nur eigene Markierungen.
- ✅ Im View Mode sind Markierungen sichtbar, aber nicht veränderbar.
- ✅ Die Markierungseinträge werden beim Löschen des Bildes mitgelöscht.
- ✅ Das Löschen eines Regals entfernt auch die Markierungen seiner Bilder.

---

### G. Responsive Design

#### Test G1: Mobile Ansicht (Smartphone)
**Ziel:** UI passt sich an kleine Bildschirme an

**Schritte:**
1. Öffne shelf.php auf realem Smartphone (iPhone/Android)
2. Überprüfe Layout

**Erwartet:**
- ✅ Upload-Bereich ist vollständig sichtbar
- ✅ Buttons sind touch-freundlich (mindestens 44x44px)
- ✅ Galerie zeigt 2-3 Spalten
- ✅ Text ist lesbar

#### Test G2: Tablet Ansicht
**Ziel:** UI auf Tablet optimiert

**Schritte:**
1. Öffne shelf.php auf iPad/Tablet
2. Überprüfe Layout im Hoch- und Querformat

**Erwartet:**
- ✅ Galerie passt sich an (3-4 Spalten)
- ✅ Buttons sind proportional angepasst
- ✅ Keine horizontale Scrollbar

#### Test G3: Desktop Ansicht
**Ziel:** UI auf großen Bildschirmen optimal

**Schritte:**
1. Öffne shelf.php auf 1920x1080 Monitor
2. Überprüfe Layout

**Erwartet:**
- ✅ Galerie zeigt 4-6 Spalten
- ✅ Viel Platz vorhanden
- ✅ Kein unnötiges Whitespace

#### Test G4: Responsive Bildgalerie
**Ziel:** Bilder passen sich an Breite an

**Schritte:**
1. Öffne shelf.php
2. Verkleinere Browser-Fenster (von 1920 auf 320px)
3. Überprüfe Galerie

**Erwartet:**
- ✅ Galerie-Spalten werden weniger (1 → 2 → 4)
- ✅ Keine Bilddistortion
- ✅ Smooth Transition

---

### H. Datenbankoperationen

#### Test H1: Shelf-Images Tabelle prüfen
**Ziel:** Tabelle hat richtige Struktur

**Schritte:**
```sql
DESCRIBE shelf_images;
```

**Erwartet:**
- ✅ Spalten: id, shelf_id, image_path, created_at, updated_at
- ✅ shelf_id hat FOREIGN KEY zu shelves(id) ON DELETE CASCADE
- ✅ Indizes auf shelf_id und created_at

#### Test H2: Kaskadierendes Löschen
**Ziel:** Wenn Regal gelöscht wird, werden Bilder auch gelöscht

**Schritte:**
1. Stelle sicher, dass Regal ID=5 existiert mit 3 Bildern
2. Lösche Regal: `DELETE FROM shelves WHERE id = 5`
3. Überprüfe Bilder: `SELECT * FROM shelf_images WHERE shelf_id = 5`

**Erwartet:**
- ✅ Alle 3 Bilder sind weg
- ✅ Dateiensystem ist aufgeräumt
- ✅ Keine verwaisten Einträge in shelf_images

#### Test H3: Foreign Key Constraint
**Ziel:** Kann nicht zu nicht-existentem Regal hinzufügen

**Schritte:**
```sql
INSERT INTO shelf_images (shelf_id, image_path) 
VALUES (99999, 'invalid.jpg');
```

**Erwartet:**
- ✅ Foreign Key Error wird geworfen
- ✅ INSERT wird blockiert

#### Test H4: Datenbank-Abfragen Performance
**Ziel:** Abfragen sind schnell

**Schritte:**
1. Erstelle Regal mit 100+ Bildern
2. Öffne shelf.php
3. Überprüfe Ladezeit

**Erwartet:**
- ✅ Seite lädt in < 2 Sekunden
- ✅ Galerie scroll ist smooth
- ✅ Keine Datenbank-Timeouts

---

### I. Sicherheit

#### Test I1: SQL Injection verhindern
**Ziel:** SQL Injection wird blockiert

**Schritte:**
1. Versuche: `shelf.php?id=1' OR '1'='1`
2. Versuche AJAX POST mit malicious code

**Erwartet:**
- ✅ Parameter werden escaped
- ✅ Prepared Statements werden verwendet
- ✅ Fehlermeldung oder leeres Ergebnis

#### Test I2: Path Traversal verhindern
**Ziel:** Kann nicht auf beliebige Dateien zugreifen

**Schritte:**
1. Versuche: `shelf.php?id=1&file=../../../../etc/passwd`
2. Versuche Delete mit `../../../config.php`

**Erwartet:**
- ✅ Dateisystem-Zugriff ist auf `/uploads/` beschränkt
- ✅ Relative Pfade werden validiert
- ✅ Löschen funktioniert nur für shelf-Bilder

#### Test I3: Zugriffskontrolle - Falscher Mode
**Ziel:** View Mode kann nicht hochladen/löschen

**Schritte:**
1. Öffne shelf.php im View Mode
2. Versuche AJAX POST für Upload
3. Versuche AJAX POST für Delete

**Erwartet:**
- ✅ Requests werden blockiert
- ✅ "Zugriff verweigert" Fehlermeldung
- ✅ Datei wird nicht gespeichert/gelöscht

#### Test I4: MIME-Type Validierung
**Ziel:** Nur Bilder werden akzeptiert

**Schritte:**
1. Benenne `exploit.php` in `exploit.jpg` um
2. Versuche hochzuladen

**Erwartet:**
- ✅ MIME-Type wird überprüft (nicht nur Erweiterung)
- ✅ PHP-Datei wird blockiert
- ✅ Fehlermeldung wird angezeigt

#### Test I5: Dateigrößen-Limit
**Ziel:** Größenlimit wird durchgesetzt

**Schritte:**
1. Erstelle 15MB große PNG
2. Versuche hochzuladen

**Erwartet:**
- ✅ Upload wird blockiert
- ✅ "Datei zu groß" Fehlermeldung

#### Test I6: XSS-Schutz
**Ziel:** Malicious Scripts werden nicht ausgeführt

**Schritte:**
1. Versuche Regal mit Namen: `<script>alert('xss')</script>`
2. Überprüfe HTML-Escaping

**Erwartet:**
- ✅ Script wird nicht ausgeführt
- ✅ Script wird als Text angezeigt (escaped)

---

### J. Browser-Kompatibilität

#### Test J1: Chrome/Edge
**Ziel:** Funktioniert in Chromium-Browsern

**Schritte:**
1. Öffne shelf.php in Chrome/Edge
2. Führe alle Tests durch

**Erwartet:**
- ✅ Alle Features funktionieren
- ✅ Keine Console-Fehler
- ✅ CSS wird korrekt angewendet

#### Test J2: Firefox
**Ziel:** Funktioniert in Firefox

**Schritte:**
1. Öffne shelf.php in Firefox
2. Führe Upload/Delete durch

**Erwartet:**
- ✅ Alle Features funktionieren
- ✅ Keine Console-Fehler

#### Test J3: Safari (iOS/macOS)
**Ziel:** Funktioniert in Safari

**Schritte:**
1. Öffne shelf.php in Safari auf iPhone/Mac
2. Teste Kamera-Capture

**Erwartet:**
- ✅ Datei-Upload funktioniert
- ✅ Kamera-Capture auf iPhone funktioniert
- ✅ Keine Console-Fehler

---

### K. Edge Cases

#### Test K1: Leeres Regal
**Ziel:** Regal ohne Bilder wird korrekt behandelt

**Schritte:**
1. Erstelle neues Regal ohne Bilder
2. Öffne shelf.php

**Erwartet:**
- ✅ Nachricht: "Keine Bilder vorhanden"
- ✅ Upload-Bereich ist sichtbar
- ✅ Keine Fehler

#### Test K2: Gleichzeitige Uploads
**Ziel:** Mehrere gleichzeitige Uploads funktionieren

**Schritte:**
1. Öffne shelf.php in 2 Browser-Tabs
2. Upload in beiden Tabs gleichzeitig

**Erwartet:**
- ✅ Beide Uploads erfolgen ohne Fehler
- ✅ Dateiensystem hat beide Dateien
- ✅ DB hat beide Einträge

#### Test K3: Regal löschen während Upload läuft
**Ziel:** Regal-Löschung während Upload wird korrekt behandelt

**Schritte:**
1. Starte großen Upload
2. Öffne anderen Tab und lösche Regal
3. Überprüfe Upload im ersten Tab

**Erwartet:**
- ✅ Upload bricht ab oder wird fertig
- ✅ Dateiensystem ist konsistent
- ✅ Keine verwaisten Einträge

#### Test K4: Spezielle Zeichen in Dateinamen
**Ziel:** Spezielle Zeichen werden korrekt behandelt

**Schritte:**
1. Upload Datei: `Foto_äöü-ß_测试.jpg`

**Erwartet:**
- ✅ Datei wird akzeptiert
- ✅ Dateiname wird normalisiert
- ✅ Keine Fehler im Dateiensystem

#### Test K5: Browser-Zuschlag während Upload
**Ziel:** Tab-Schließen während Upload wird korrekt behandelt

**Schritte:**
1. Starte Upload
2. Schließe Tab/Fenster während Upload läuft

**Erwartet:**
- ✅ Dateiensystem ist konsistent
- ✅ Teilweise hochgeladene Dateien werden bereinigt
- ✅ DB hat keinen verwaisten Eintrag

---

## Test-Checkliste

### Vor-Release Checklist

```
[ ] A1 - Mode-Code Validierung
[ ] B1 - Regale auflisten
[ ] B2 - Regal hinzufügen
[ ] B3 - Regal löschen (Admin)
[ ] B4 - Bilder verwalten Button
[ ] C1 - Regal-Informationen anzeigen
[ ] C2 - View Mode Zugriffskontrolle
[ ] C3 - Edit Mode Zugriffskontrolle
[ ] D1 - Datei-Upload (File Input)
[ ] D2 - Datei-Validierung (Typ)
[ ] D3 - Datei-Validierung (Größe)
[ ] D4 - Drag & Drop Upload
[ ] D5 - Mehrfach-Upload
[ ] E1 - Kamera auf Smartphone
[ ] E2 - Kamera auf Desktop
[ ] E3 - Kamera-Berechtigungen
[ ] F1 - Bildgalerie anzeigen
[ ] F2 - Bild löschen
[ ] F3 - Bildabfrage nach Löschen
[ ] F4 - Delete im View Mode blockiert
[ ] G1 - Mobile Ansicht
[ ] G2 - Tablet Ansicht
[ ] G3 - Desktop Ansicht
[ ] G4 - Responsive Bildgalerie
[ ] H1 - Tabellen-Struktur
[ ] H2 - Kaskadierendes Löschen
[ ] H3 - Foreign Key Constraint
[ ] H4 - Performance
[ ] I1 - SQL Injection
[ ] I2 - Path Traversal
[ ] I3 - Zugriffskontrolle
[ ] I4 - MIME-Type Validierung
[ ] I5 - Größenlimit
[ ] I6 - XSS-Schutz
[ ] J1 - Chrome/Edge
[ ] J2 - Firefox
[ ] J3 - Safari
[ ] K1 - Leeres Regal
[ ] K2 - Gleichzeitige Uploads
[ ] K3 - Regal löschen während Upload
[ ] K4 - Spezielle Zeichen
[ ] K5 - Browser-Zuschlag
```

---

## Debug-Tipps

### Browser Console
```javascript
// Überprüfe letzte Nachricht
console.log("Last message:", lastMessage);

// Teste Upload-Funktion
uploadImage(file);

// Überprüfe AJAX Requests
// Network Tab in Developer Tools öffnen
```

### PHP Debug
```php
// In shelf.php:
error_log("Debug: " . print_r($_REQUEST, true));

// Log zu Datei
error_log("Message", 3, "debug.log");
```

### Dateiensystem Debug
```bash
# Überprüfe /uploads/ Verzeichnis
ls -la uploads/

# Überprüfe Berechtigungen
stat uploads/

# Suche nach orphaned Dateien
find uploads/ -type f
```

### Datenbank Debug
```sql
-- Überprüfe Einträge
SELECT * FROM shelf_images ORDER BY created_at DESC LIMIT 10;

-- Zähle Bilder pro Regal
SELECT shelf_id, COUNT(*) as count FROM shelf_images GROUP BY shelf_id;

-- Suche nach verwaisten Einträgen
SELECT si.* FROM shelf_images si
LEFT JOIN shelves s ON si.shelf_id = s.id
WHERE s.id IS NULL;
```

---

## Häufige Probleme & Lösungen

### Problem: "Datei konnte nicht hochgeladen werden"
**Ursache:** `/uploads/` ist nicht beschreibbar
**Lösung:**
```bash
chmod 777 uploads/
chown www-data:www-data uploads/  # Linux
```

### Problem: "Zugriff verweigert"
**Ursache:** Mode-Code ist ungültig
**Lösung:**
1. Überprüfe URL-Parameter
2. Generiere neuen Mode-Code
3. Überprüfe SESSION

### Problem: Bilder werden nicht angezeigt
**Ursache:** Dateiensystem-Pfad ist falsch
**Lösung:**
1. Überprüfe `image_path` in shelf_images Tabelle
2. Überprüfe /uploads/ Verzeichnis
3. Überprüfe Datei-Berechtigungen

### Problem: "Datenbank-Fehler"
**Ursache:** SQL-Syntax oder Connection-Fehler
**Lösung:**
1. Überprüfe MariaDB Service
2. Überprüfe Verbindungsdaten in config.php
3. Überprüfe Tabellen-Struktur

### Problem: Kamera funktioniert nicht
**Ursache:** Berechtigungen nicht erteilt
**Lösung:**
1. Überprüfe Browser-Berechtigungen (Chrome: ⚙️ > Datenschutz)
2. Teste mit HTTPS (einige Browser benötigen das)
3. Teste auf realem Smartphone (nicht Emulator)

---

## Performance-Testing

### Ladezeit messen
```javascript
console.time('shelf-load');
// ... Code ...
console.timeEnd('shelf-load');
```

### Netzwerk-Performance
1. Öffne DevTools (F12)
2. Gehe zu Network Tab
3. Öffne shelf.php
4. Überprüfe: 
   - Größe von Bildern
   - Anzahl von Requests
   - Ladezeit pro Request

### Speicher-Auslastung
1. Öffne DevTools (F12)
2. Gehe zu Memory Tab
3. Mache Heap Snapshot vor/nach Upload
4. Überprüfe Memory Leaks

---

## Automatisierte Tests (optional)

Für zukünftige Implementierung:

```bash
# PHPUnit Tests
phpunit tests/

# Selenium Tests (UI)
selenium tests/ui/

# Load Testing
ab -n 1000 -c 100 http://localhost/shelf.php?id=1&mode_code=...
```

---

## Test-Report Template

```
Test-Report für Bookshelf v1.0
Datum: 2024-01-XX
Tester: [Name]
Umgebung: [Browser/OS/PHP/MariaDB Versionen]

✅ Bestanden: 42/45 Tests
❌ Fehlgeschlagen: 3/45 Tests
⚠️ Warnungen: 2

Fehlgeschlagene Tests:
1. K2 - Gleichzeitige Uploads (Race Condition)
2. E3 - Kamera-Berechtigungen (iOS 14 Beta)
3. J3 - Safari (CSS Grid Issue)

Warnungen:
1. Performance - Große Galerie (100+ Bilder)
2. Mobile - Upload-Fläche könnte größer sein

Empfehlungen:
- Implementiere Datei-Locking für gleichzeitige Uploads
- Teste auf stabilerer iOS Version
- Prüfe CSS Grid Kompatibilität in Safari
```

