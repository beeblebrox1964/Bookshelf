# 📸 Shelf Images Feature

Dokumentation für die neue `shelf_images` Tabelle und Bildverwaltung.

## Datenbankstruktur

### shelf_images Tabelle

```sql
CREATE TABLE shelf_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shelf_id INT NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    rotation SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE CASCADE
)
```

**Spalten:**

| Spalte | Typ | Beschreibung |
|--------|-----|-------------|
| `id` | INT | Primary Key, Auto-Increment |
| `shelf_id` | INT | Fremdschlüssel zu shelves.id |
| `image_path` | VARCHAR(500) | Pfad zur Bilddatei (z.B. `uploads/shelf_1_image.jpg`) |
| `rotation` | SMALLINT | Drehung im Uhrzeigersinn in Grad |
| `created_at` | DATETIME | Upload-Zeitstempel |

Bestehende Datenbanken benötigen einmalig die Migration
`database/add_image_rotation.sql`. Bei neuen Installationen ist die Spalte
bereits im Datenbankschema enthalten.

**Besonderheiten:**
- ✅ Foreign Key mit CASCADE DELETE (löscht Bilder beim Löschen des Regals)
- ✅ Indizes auf `shelf_id` und `created_at` für schnelle Abfragen
- ✅ UTF-8mb4 Encoding

## Helper-Funktionen in common.php

### getShelfImages($shelf_id)
Holt alle Bilder für ein Regal.

```php
$images = getShelfImages(1);
// Rückgabe:
// [
//   {
//     'id' => 1,
//     'shelf_id' => 1,
//     'image_path' => 'uploads/shelf_1_img1.jpg',
//     'created_at' => '2026-11-27 13:19:53'
//   },
//   ...
// ]
```

### addShelfImage($shelf_id, $image_path)
Fügt ein Bild zu einem Regal hinzu.

```php
$success = addShelfImage(1, 'uploads/shelf_1_new_image.jpg');
// Rückgabe: true/false
```

### deleteShelfImage($image_id)
Löscht ein spezifisches Bild.

```php
$success = deleteShelfImage(1);
// Rückgabe: true/false
```

### deleteShelfAllImages($shelf_id)
Löscht alle Bilder eines Regals.

```php
$success = deleteShelfAllImages(1);
// Rückgabe: true/false
```

### getShelfImageById($image_id)
Holt ein spezifisches Bild.

```php
$image = getShelfImageById(1);
// Rückgabe:
// {
//   'id' => 1,
//   'shelf_id' => 1,
//   'image_path' => 'uploads/shelf_1_img1.jpg',
//   'created_at' => '2026-11-27 13:19:53'
// }
```

### countShelfImages($shelf_id)
Zählt die Bilder eines Regals.

```php
$count = countShelfImages(1);
// Rückgabe: 3
```

## API-Endpoints

### GET /api/get_shelf_images.php

Ruft alle Bilder für ein Regal ab.

**Parameter:**
- `shelf_id` (required) - ID des Regals

**Beispiel:**
```
GET /api/get_shelf_images.php?shelf_id=1
```

**Response:**
```json
{
  "success": true,
  "shelf_id": 1,
  "images": [
    {
      "id": 1,
      "shelf_id": 1,
      "image_path": "uploads/shelf_1_img1.jpg",
      "created_at": "2026-11-27 13:19:53"
    },
    {
      "id": 2,
      "shelf_id": 1,
      "image_path": "uploads/shelf_1_img2.jpg",
      "created_at": "2026-11-27 13:20:12"
    }
  ],
  "count": 2
}
```

## Dateiablauf

### Bild hochladen

```
1. User wählt Datei in HTML Form
   ↓
2. File wird in /uploads/ gespeichert
   ↓
3. Dateiname wird in shelf_images.image_path gespeichert
   ↓
4. shelf_id verlinkt das Bild mit dem Regal
```

### Bild anzeigen

```
1. Hole shelf_images Einträge via getShelfImages()
   ↓
2. Baue <img src="..."> Tags mit image_path und wende rotation an
   ↓
3. Zeige Galerie an
```

### Bild löschen

```
1. User öffnet "Bilder löschen" in der Regalübersicht und wählt ein Bild
   ↓
2. deleteShelfImage($image_id) wird aufgerufen
   ↓
3. Datei wird aus /uploads/ gelöscht (manual)
   ↓
4. Eintrag wird aus shelf_images gelöscht
```

## Verwendungsbeispiele

### Alle Bilder eines Regals ausgeben

```php
<?php
require_once 'common.php';

$shelf_id = 1;
$images = getShelfImages($shelf_id);

foreach ($images as $image) {
    echo '<img src="' . htmlspecialchars($image['image_path']) . '" alt="Regal Bild">';
}
?>
```

### Bild hinzufügen mit Validierung

```php
<?php
require_once 'common.php';

if ($_FILES['image']) {
    $file = $_FILES['image'];
    $shelf_id = 1;
    
    // Validiere Dateityp
    if (!in_array($file['type'], ALLOWED_MIME_TYPES)) {
        die("Dateityp nicht erlaubt");
    }
    
    // Validiere Größe
    if ($file['size'] > MAX_FILE_SIZE) {
        die("Datei zu groß");
    }
    
    // Verschiebe Datei
    $filename = 'shelf_' . $shelf_id . '_' . time() . '.jpg';
    $filepath = UPLOAD_DIR . $filename;
    move_uploaded_file($file['tmp_name'], $filepath);
    
    // Speichere in Datenbank
    addShelfImage($shelf_id, 'uploads/' . $filename);
}
?>
```

### Regal mit Bildern anzeigen

```php
<?php
require_once 'common.php';

$shelf = getShelfById(1);
$images = getShelfImages(1);
$image_count = countShelfImages(1);

echo '<h2>' . htmlspecialchars($shelf['name']) . '</h2>';
echo '<p>Standort: ' . htmlspecialchars($shelf['ort']) . '</p>';
echo '<p>Bilder: ' . $image_count . '</p>';

if ($image_count > 0) {
    echo '<div class="gallery">';
    foreach ($images as $image) {
        echo '<img src="' . htmlspecialchars($image['image_path']) . '" alt="Regal Bild">';
    }
    echo '</div>';
} else {
    echo '<p>Keine Bilder vorhanden</p>';
}
?>
```

## SQL-Abfragen

### Alle Bilder eines Regals

```sql
SELECT * FROM shelf_images WHERE shelf_id = 1 ORDER BY created_at DESC;
```

### Regale mit Bildanzahl

```sql
SELECT s.*, COUNT(si.id) as image_count
FROM shelves s
LEFT JOIN shelf_images si ON s.id = si.shelf_id
GROUP BY s.id;
```

### Neueste Bilder (alle Regale)

```sql
SELECT si.* FROM shelf_images si
ORDER BY created_at DESC
LIMIT 10;
```

### Regale ohne Bilder

```sql
SELECT s.* FROM shelves s
LEFT JOIN shelf_images si ON s.id = si.shelf_id
WHERE si.id IS NULL;
```

### Datei löschen mit Dateilog

```sql
DELETE FROM shelf_images
WHERE id = 1
RETURNING image_path;
```

## Sicherheit

✅ **SQL Injection Prevention** - Prepared Statements
✅ **File Type Validation** - ALLOWED_MIME_TYPES (Standard in common.php, in config.php überschreibbar)
✅ **File Size Limits** - MAX_FILE_SIZE (Standard in common.php, in config.php überschreibbar)
✅ **Path Traversal Protection** - Verwendung von consistent path patterns
✅ **Foreign Key Constraints** - Referenzielle Integrität

## Best Practices

1. **Speichere Bilder mit Namenskonvention**
   ```
   uploads/shelf_{shelf_id}_{timestamp}.{ext}
   ```

2. **Validiere immer Dateitypen und Größen**
   ```php
   if (!in_array($mime_type, ALLOWED_MIME_TYPES)) { ... }
   if ($file_size > MAX_FILE_SIZE) { ... }
   ```

3. **Speichere nur Pfade in Datenbank**
   - Datei: `/path/to/uploads/shelf_1_12345.jpg`
   - DB: `uploads/shelf_1_12345.jpg`

4. **Escaper Pfade bei Ausgabe**
   ```php
   echo '<img src="' . htmlspecialchars($image_path) . '">';
   ```

5. **Benutze Timestamps für Eindeutigkeit**
   ```php
   $filename = 'shelf_' . $shelf_id . '_' . time() . '.jpg';
   ```

## Zukünftige Erweiterungen

- [ ] Bildminiaturen/Thumbnails
- [ ] Bildkompression
- [ ] Mehrsprachige Alt-Texte
- [ ] Weitere Bildbearbeitung
- [ ] Galerie-Sortierung
- [ ] Bilduntertitel
- [ ] Bildmarkierungen (Favoriten, etc.)

## Häufige Fragen

**F: Wie speichere ich Bilder?**
A: Verwende `addShelfImage($shelf_id, $path)` nach dem Upload

**F: Wie lösche ich Bilder?**
A: Verwende `deleteShelfImage($image_id)` und lösche die Datei manuell

**F: Was passiert beim Löschen eines Regals?**
A: Alle Bilder werden automatisch gelöscht (CASCADE DELETE)

**F: Wie viele Bilder darf ein Regal haben?**
A: Unbegrenzt (aber beachte Speicherlimit und Performance)

**F: Kann ich Bilder sortieren?**
A: Ja, via `created_at` - siehe `getShelfImages()`
