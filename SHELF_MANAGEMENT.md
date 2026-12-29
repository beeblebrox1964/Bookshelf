# 📸 Shelf Image Management Feature

Dokumentation für die neue Shelf-Detail-Seite mit Bildverwaltung und Kamerasupport.

## Übersicht

Die neue `shelf.php` Datei ermöglicht es Benutzern, ein einzelnes Regal zu öffnen und:
- 📸 Bilder mit der Kamera aufzunehmen (Smartphone)
- 📁 Bilder von der Galerie hochzuladen
- 📷 Eine Galerie aller Bilder anzuschauen und zu vergrößern
- ↻ Bilder dauerhaft in der Anwendung zu drehen

Einzelne Bilder werden in der Regalübersicht über "Bilder löschen" verwaltet,
nicht direkt in der Galerie.

## Features

### 1. Regal-Detail-Seite
- Öffnet durch Klick auf "Bilder verwalten" Button im Regal-Grid
- Zeigt Regal-Information (Name, Standort, Bildanzahl)
- Responsive Design für Desktop und Mobilgeräte

### 2. Kamera-Integration
- **HTML5 `<input type="file" capture="environment">`**
- Funktioniert auf modernen Smartphones
- Zugriff auf Frontkamera oder Rückkamera je nach Gerät
- Automatisch mit dem Betriebssystem integriert

### 3. Datei-Upload
Mehrere Möglichkeiten zum Upload:
- **📁 Dateiauswahl** - Wähle Datei von Gerät
- **📷 Kamera** - Mache Foto mit Smartphone-Kamera
- **Drag & Drop** - Ziehe Bilder auf den Upload-Bereich

### 4. Bildverwaltung
- Bilder werden in `uploads/` Verzeichnis gespeichert
- Dateiname: `shelf_{shelf_id}_{timestamp}.{ext}`
- Datei wird gelöscht, wenn Bild aus DB gelöscht wird
- Galerie zeigt alle Bilder mit Datum
- Die Drehung wird in der Datenbank gespeichert; die Originaldatei bleibt unverändert.
- Für bestehende Datenbanken muss `database/add_image_rotation.sql` einmalig ausgeführt werden.
  Neue Installationen erhalten die Spalte über `database/create_shelves_table.sql`.

### 5. Zugriffskontrolle
- **View Mode** - Kann nur Bilder anschauen
- **Edit Mode** - Kann Bilder hochladen, drehen und in der Regalübersicht löschen
- **Admin Mode** - Vollständiger Zugriff + Regal löschen

## Bücher markieren

Edit- und Admin-Benutzer können in der Bildansicht über "Markieren" Kreuze
setzen. "Rückgängig" entfernt die eigene zuletzt verbleibende Markierung.
"RM Bereich" aktiviert die Auswahl eines Rechtecks per Maus oder Touch und
entfernt die eigenen Markierungen darin. Erneutes Anklicken beendet den Modus.
Alle Benutzer sehen alle Kreuze und eine Legende mit Name und Farbe. Die
Galerie zeigt zu jedem Bild die Anzahl der Markierungen und die Kreuze im
Vorschaubild; dafür wird das Vorschaubild vollständig statt zugeschnitten
angezeigt. Die Kreuze
bleiben beim Zoomen und Drehen an ihrer Position auf dem Bild. Beim Löschen des
Bildes oder Regals werden auch seine Markierungen gelöscht.

Für bestehende Datenbanken `database/add_image_marks.sql` einmalig ausführen.
Neue Installationen verwenden das vollständige Schema in
`database/create_shelves_table.sql`. Die Migration ergänzt in `access_modes`
die Spalten `user_name` und `marker_color` und weist vorhandenen Zugängen
Platzhalternamen und Farben zu. Administratoren können Zugänge über
„Benutzer verwalten“ in der Übersicht anlegen, bearbeiten, deaktivieren und
löschen. Farben müssen dem Format `#RRGGBB` entsprechen.
Jede Person benötigt einen eigenen eindeutigen Mode-Code in `mode_id` und einen
eigenen Datensatz mit Name, Farbe und `mode_name` (`view`, `edit` oder `admin`).
Für neue Zugänge wird ein zufälliger Code erzeugt. Der Code bleibt das
Zugangsmittel; es gibt keine zusätzliche Passwortanmeldung. Gemeinsam genutzte
Codes gelten als ein Benutzer. Das Löschen eines Zugangs löscht auch dessen
Markierungen; beim Deaktivieren bleiben sie erhalten. Der aktuell angemeldete
Administrator kann seinen eigenen Zugang nicht deaktivieren, herabstufen oder
löschen. Die Markierungen beeinflussen die OCR derzeit nicht.

## Änderungen anderer Benutzer

Die Regalübersicht und die Galerie fragen bei sichtbarem Tab alle 15 Minuten
(`POLLING_INTERVAL` in `change-watcher.js`) `api/check_changes.php` ab. Das liefert eine Prüfsumme über Regal, Bilder, Drehungen,
Markierungen und OCR-Text. Weicht sie ab, erscheint unten ein Hinweis mit "Jetzt
aktualisieren" und der Tab-Titel bekommt einen Punkt. Die Seite lädt nie von selbst neu.
Eigene Änderungen lösen keinen Hinweis aus. Bei geöffneter Einzelansicht ist der Hinweis
erst nach dem Schließen bedienbar. Es sind keine Datenbankänderungen nötig.

## Texterkennung auf dem PC

Der OCR-Worker lädt ausstehende Bilder über HTTPS, führt Tesseract lokal aus und
speichert den erkannten Text beim jeweiligen Bild. Die Galerie zeigt den Text
unter dem Bild. Die Originaldatei bleibt unverändert. Ein leeres Ergebnis zählt
als verarbeitet; bei einer Drehung wird das Ergebnis verworfen und das Bild
erneut vorgemerkt.

### Server vorbereiten

1. Bei bestehenden Datenbanken `database/add_image_rotation.sql` ausführen,
   falls die Spalte `rotation` noch nicht vorhanden ist.
2. `database/add_image_ocr.sql` einmalig ausführen. Neue Installationen verwenden
   stattdessen das vollständige Schema in `database/create_shelves_table.sql`.
3. Ein zufälliges Worker-Token mit mindestens 32 Zeichen erzeugen und es als
   `BOOKSHELF_OCR_TOKEN` in der Umgebung des PHP-Prozesses konfigurieren.
   Das Token nicht in Dateien im Repository oder in URLs speichern.
4. HTTPS aktivieren. Hinter einem Reverse Proxy muss der Webserver PHP den
   HTTPS-Status über `HTTPS` mitteilen.

Das separate Token erlaubt dem Worker, alle ausstehenden Bilder herunterzuladen
und OCR-Ergebnisse zu schreiben. Es sollte nur dem Worker bekannt sein.

### Worker starten

Python 3.11 oder neuer, `uv` und Tesseract mit den Sprachdaten `deu` und `eng`
auf dem PC installieren. Einmalig im Projektverzeichnis `uv venv .venv` ausführen.
Pillow wird beim Start über die Script-Abhängigkeiten bereitgestellt.
Das gleiche Token wie auf dem Server in der PC-Umgebung setzen, zum Beispiel
in PowerShell:

```powershell
$env:BOOKSHELF_OCR_TOKEN = Read-Host "OCR-Token"
uv run ocr_worker.py --url https://example.com/bookshelf/api/ocr.php
```

Der Worker verarbeitet die beim Start ausstehenden Bilder und beendet sich.
Mit `--watch --interval 60` prüft er alle 60 Sekunden erneut. Falls Tesseract
nicht im Suchpfad liegt, den vollständigen Pfad mit `--tesseract` angeben.
Andere installierte Sprachdaten lassen sich mit `--languages` auswählen.
Fehlgeschlagene Bilder bleiben ausstehend und werden beim nächsten Lauf erneut
versucht. Während der Verarbeitung gedrehte oder gelöschte Bilder werden nicht
mit einem veralteten Ergebnis überschrieben.

## URL-Struktur

### Shelf-Detail öffnen
```
shelf.php?id={shelf_id}&mode_code={code}
```

**Parameter:**
- `id` - ID des Regals (erforderlich)
- `mode_code` - Mode-Code für Authentifizierung (erforderlich)

**Beispiel:**
```
shelf.php?id=1&mode_code=abc1234567890...def
```

## JavaScript-Funktionen

### handleFileSelect(file)
Validiert und verarbeitet ausgewählte Datei.

**Prüfungen:**
- Dateityp (JPEG, PNG, GIF, WebP)
- Dateigröße (Max. 10MB)

```javascript
handleFileSelect(file);
```

### uploadImage(file)
Lädt Datei via FormData + AJAX hoch.

```javascript
uploadImage(file);  // Datei hochladen
```

### showMessage(message, type)
Zeigt Meldung an Benutzer.

```javascript
showMessage('Bild erfolgreich hochgeladen', 'success');
showMessage('Fehler beim Upload', 'error');
```

## Dateiablauf

### Bild hochladen
```
1. Benutzer wählt Datei (Datei/Kamera/Drag & Drop)
   ↓
2. handleFileSelect() validiert Datei
   ↓
3. uploadImage() sendet via AJAX POST
   ↓
4. shelf.php prüft Authentifizierung
   ↓
5. Datei wird in /uploads/ gespeichert
   ↓
6. Dateiname wird in shelf_images Tabelle gespeichert
   ↓
7. Seite wird aktualisiert (Galerie wird geladen)
```

### Bild löschen
```
1. Benutzer öffnet "Bilder löschen" beim Regal in der Übersicht
   ↓
2. Bestätigung wird angefordert
   ↓
3. AJAX POST mit action=delete_image
   ↓
4. index.php löscht Datei vom Server
   ↓
5. Datenbankeintragg wird gelöscht
   ↓
6. Seite wird aktualisiert
```

## HTML-Struktur

### Kamera-Input
```html
<input type="file" id="cameraInput" accept="image/*" capture="environment" />
```

**Attribute:**
- `accept="image/*"` - Nur Bilder
- `capture="environment"` - Rückkamera (Smartphone)
- `capture="user"` - Frontkamera (bei Bedarf ändern)

### Datei-Input
```html
<input type="file" id="fileInput" accept="image/*" />
```

### Drag & Drop
```html
<div id="uploadArea" class="upload-area">
    <!-- Drag & Drop Zone -->
</div>
```

## Datenbankoperationen

### Bild hinzufügen
```php
addShelfImage($shelf_id, 'uploads/shelf_1_12345.jpg');
```

### Bilder auflisten
```php
$images = getShelfImages($shelf_id);
// Rückgabe: Array mit Bild-Objekten
```

### Bild löschen
```php
deleteShelfImage($image_id);
```

## Sicherheit

### File Upload Security
✅ **MIME-Type Validierung** - Prüfe Dateityp
✅ **Größen-Limit** - Maximum 10MB
✅ **Dateinamensänderung** - `shelf_{id}_{time}.ext`
✅ **Verzeichnis-Schutz** - Bilder in `/uploads/`

### Path Traversal Protection
✅ **Relative Pfade** - `uploads/shelf_1_...jpg`
✅ **Verzeichnisstruktur** - Konsistent und validiert

### Database Security
✅ **Prepared Statements** - Alle Queries
✅ **Foreign Keys** - Referenzielle Integrität
✅ **CASCADE DELETE** - Automatische Cleanup

### Access Control
✅ **Mode-Code Validierung** - Auf jeder Seite
✅ **Zugriffsprüfung** - Edit/Admin nur für Änderungen
✅ **Session Management** - Sichere Sessions

## Browser-Kompatibilität

| Feature | Chrome | Firefox | Safari | Edge | Mobile |
|---------|--------|---------|--------|------|--------|
| File Input | ✅ | ✅ | ✅ | ✅ | ✅ |
| Capture (Camera) | ✅ | ✅ | ✅ (iOS 13+) | ✅ | ✅ |
| Drag & Drop | ✅ | ✅ | ✅ | ✅ | ⚠️ |
| FormData | ✅ | ✅ | ✅ | ✅ | ✅ |

## Mobile Optimierung

### Responsive Design
- Grid passt sich an Bildschirmgröße an
- Touch-freundliche Buttons
- Optimierte Upload-Fläche

### Kamera-Integration
```html
<!-- Rückkamera (empfohlen) -->
<input capture="environment" />

<!-- Frontkamera -->
<input capture="user" />
```

### Performance
- Lazy Loading für Bilder
- Effiziente AJAX-Requests
- Optimierte CSS/JS

## Verwendungsbeispiele

### Bild mit Kamera aufnehmen
1. Öffne Regal: `shelf.php?id=1&mode_code=...`
2. Klick "📷 Kamera" Button
3. Nehme Foto auf
4. Bestätige Upload
5. Bild erscheint in Galerie

### Bild hochladen
1. Öffne Regal
2. Klick "📁 Datei auswählen"
3. Wähle Bild von Gerät
4. Datei wird hochgeladen
5. Bild erscheint in Galerie

### Drag & Drop Upload
1. Öffne Regal
2. Ziehe Bilder auf Upload-Bereich
3. Bilder werden hochgeladen
4. Galerie wird aktualisiert

### Bild löschen
1. Öffne Regal
2. Hover über Bild
3. Klick "🗑️ Löschen" Button
4. Bestätige
5. Bild wird gelöscht (Datei + DB)

## SQL-Abfragen

### Alle Bilder eines Regals
```sql
SELECT * FROM shelf_images 
WHERE shelf_id = 1 
ORDER BY created_at DESC;
```

### Regale mit Bildanzahl
```sql
SELECT s.*, COUNT(si.id) as image_count
FROM shelves s
LEFT JOIN shelf_images si ON s.id = si.shelf_id
GROUP BY s.id;
```

### Bilder nach Datum
```sql
SELECT * FROM shelf_images 
WHERE shelf_id = 1 
ORDER BY created_at DESC 
LIMIT 10;
```

## Fehlerbehandlung

### Datei-Validierung
```javascript
// Dateityp-Fehler
"Dateityp nicht erlaubt" (nur JPG, PNG, GIF, WebP)

// Größen-Fehler
"Datei zu groß (max. 10MB)"
```

### Upload-Fehler
```
"Fehler beim Hochladen der Datei" (Server I/O)
"Fehler beim Speichern in Datenbank" (DB Error)
```

### Zugriffs-Fehler
```
"Zugriff verweigert" (Falscher Mode)
"Regal nicht gefunden" (Ungültige ID)
```

## Performance-Tipps

1. **Bildkomprimierung** - Optimize Bilder vor Upload
2. **Thumbnail-Generierung** - Für schnelleres Laden
3. **Lazy Loading** - Für große Galerien
4. **CDN-Integration** - Für schnellere Auslieferung

## Zukünftige Erweiterungen

- [ ] Bildbearbeitung (Rotation, Zuschneiden)
- [ ] Thumbnail-Generierung
- [ ] Bilduntertitel/Beschreibungen
- [ ] Favoriten-Markierung
- [ ] Bildsortin g
- [ ] Batch-Upload
- [ ] Bildfreigabe (Share)
- [ ] Lightbox/Fullscreen View
- [ ] Bildmetadaten (EXIF)
- [ ] Video-Support

## Häufige Fragen

**F: Welche Bildformate werden unterstützt?**
A: JPEG, PNG, GIF, WebP (jeweils max. 10MB)

**F: Kann ich Videos hochladen?**
A: Nein, nur Bilder. Videos können später hinzugefügt werden.

**F: Wie lösche ich ein Bild?**
A: Hover über das Bild → Klick "Löschen" Button

**F: Funktioniert die Kamera auf allen Geräten?**
A: Ja, auf modernen Android und iOS Geräten

**F: Was passiert beim Löschen eines Regals?**
A: Alle Bilder und Dateien werden automatisch gelöscht

**F: Kann ich Bilder bearbeiten?**
A: Nein, nur upload/delete. Bearbeitung ist geplant für Zukunft.

**F: Wo werden Bilder gespeichert?**
A: Im `/uploads/` Verzeichnis als `shelf_{id}_{timestamp}.{ext}`

**F: Ist mein Upload sicher?**
A: Ja - Dateitypprüfung, Größenlimit, Pfad-Schutz
