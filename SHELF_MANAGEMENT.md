# 📸 Shelf Image Management Feature

Dokumentation für die neue Shelf-Detail-Seite mit Bildverwaltung und Kamerasupport.

## Übersicht

Die neue `shelf.php` Datei ermöglicht es Benutzern, ein einzelnes Regal zu öffnen und:
- 📸 Bilder mit der Kamera aufzunehmen (Smartphone)
- 📁 Bilder von der Galerie hochzuladen
- 🗑️ Bilder zu löschen
- 📷 Eine Galerie aller Bilder anzuschauen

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

### 5. Zugriffskontrolle
- **View Mode** - Kann nur Bilder anschauen
- **Edit Mode** - Kann Bilder hochladen und löschen
- **Admin Mode** - Vollständiger Zugriff + Regal löschen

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
1. Benutzer klickt "Löschen" Button
   ↓
2. Bestätigung wird angefordert
   ↓
3. AJAX POST mit action=delete_image
   ↓
4. shelf.php löscht Datei vom Server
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
