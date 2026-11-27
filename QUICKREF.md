# 🚀 Bookshelf - Quick Reference Card

## Getting Started (Copy & Paste Commands)

### 1. Create Database
```bash
mysql -u root -p
```

```sql
CREATE DATABASE bookshelf CHARACTER SET utf8mb4;
USE bookshelf;
SOURCE /path/to/bookshelf/database/create_shelves_table.sql;
```

### 2. Generate Mode-Codes
```bash
php -r "for ($i = 0; $i < 3; $i++) echo bin2hex(random_bytes(20)) . \"\n\";"
```

**Output Example:**
```
4f8c3a2b1e9d7c6f5a4b3c2d1e0f9a8b7c6d5e4f
2e9d7c6f5a4b3c2d1e0f9a8b7c6d5e4f4f8c3a2b
1e0f9a8b7c6d5e4f4f8c3a2b2e9d7c6f5a4b3c2d
```

### 3. Insert Mode-Codes
```sql
INSERT INTO access_modes (mode_id, mode_name, is_active) VALUES
('4f8c3a2b1e9d7c6f5a4b3c2d1e0f9a8b7c6d5e4f', 'view', TRUE),
('2e9d7c6f5a4b3c2d1e0f9a8b7c6d5e4f4f8c3a2b', 'edit', TRUE),
('1e0f9a8b7c6d5e4f4f8c3a2b2e9d7c6f5a4b3c2d', 'admin', TRUE);
```

### 4. Configure config.php
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');
define('DB_NAME', 'bookshelf');
```

### 5. Test Application
```
http://localhost/bookshelf/?mode_code=4f8c3a2b1e9d7c6f5a4b3c2d1e0f9a8b7c6d5e4f
```

---

## Access Levels

| Mode | URL | Permissions |
|------|-----|-------------|
| **view** | `?mode_code=view_code` | 👁️ Read only |
| **edit** | `?mode_code=edit_code` | ✏️ Create & edit |
| **admin** | `?mode_code=admin_code` | 🔑 Full control |

---

## File Structure

```
bookshelf/
├── index.php                    ← Main application
├── config.php                   ← Database config (edit this!)
├── .htaccess                    ← Apache security
├── .gitignore                   ← Git protection
├── api/get_shelves.php         ← REST API
├── database/create_shelves_table.sql  ← DB schema
└── [docs: README, SETUP, etc.]
```

---

## Common Tasks

### Add a Shelf (via UI)
1. Use `edit` or `admin` mode_code
2. Fill form: Standort, Name
3. Click "Regal hinzufügen" ✅

### Delete Shelf (via UI)
1. Use `admin` mode_code only
2. Click "Löschen" button ✅

### Get All Shelves (API)
```bash
curl -b "PHPSESSID=your_session" \
  http://localhost/bookshelf/api/get_shelves.php
```

---

## Database Queries

### View All Shelves
```sql
SELECT * FROM shelves ORDER BY name;
```

### View All Mode-Codes
```sql
SELECT mode_id, mode_name, is_active FROM access_modes;
```

### Add Test Shelf
```sql
INSERT INTO shelves (ort, name) VALUES ('Wohnzimmer', 'Klassiker');
```

### Deactivate Mode-Code
```sql
UPDATE access_modes SET is_active = FALSE WHERE mode_id = 'code_here';
```

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| "No mode_code" | Add `?mode_code=...` to URL |
| Database error | Check config.php credentials |
| AJAX not working | Check browser console (F12) for errors |
| .htaccess not working | Enable mod_rewrite in Apache |
| Shelves won't load | Verify database connection in config.php |

---

## Security Checklist

- [ ] config.php NOT in git (.gitignore)
- [ ] Database user has limited permissions
- [ ] .htaccess protects config.php
- [ ] Mode-codes are 40 characters long
- [ ] HTTPS enabled (production)
- [ ] Regular backups scheduled

---

## Development Workflow

```bash
# Start development server (if using PHP built-in)
cd /path/to/bookshelf
php -S localhost:8000

# Access at http://localhost:8000/?mode_code=your_code
```

---

## Important Files to Edit

| File | Purpose | Action |
|------|---------|--------|
| **config.php** | Database credentials | ⚠️ EDIT BEFORE USING |
| **.htaccess** | Server config | ✅ Already configured |
| **.gitignore** | Git protection | ✅ Protects config.php |

---

## API Response Format

### GET /api/get_shelves.php
```json
{
  "success": true,
  "shelves": [
    {
      "id": 1,
      "ort": "Wohnzimmer",
      "name": "Klassiker",
      "last_visit": "2026-11-27 13:19:53",
      "created_at": "2026-11-27 13:15:00"
    }
  ],
  "count": 1
}
```

---

## MySQL Commands

```bash
# Connect
mysql -u root -p

# Create database
CREATE DATABASE bookshelf;

# Select database
USE bookshelf;

# Import SQL file
SOURCE /path/to/create_shelves_table.sql;

# Show tables
SHOW TABLES;

# Check users
SELECT user, host FROM mysql.user;
```

---

## Mode-Code Examples

### Generate Single Code
```bash
php -r "echo bin2hex(random_bytes(20));"
```

### Generate Multiple (Bash)
```bash
for i in {1..3}; do openssl rand -hex 20; done
```

---

## Browser Console Debugging

```javascript
// In browser F12 console:

// Check if jQuery loaded
typeof jQuery

// Check AJAX response
$.get('api/get_shelves.php', function(data) { console.log(data); });

// Check session
// (Session info not directly accessible client-side)
```

---

## Performance Tips

1. **Use Indexes** - Already configured in schema
2. **Cache Mode-Code** - Stored in session
3. **Lazy Load Images** - Future feature
4. **Enable GZIP** - Already in .htaccess
5. **Optimize Queries** - Use prepared statements (already done)

---

## Documentation Index

| Doc | For |
|-----|-----|
| **QUICKSTART.md** | ⭐ Start here! 5-minute setup |
| **README.md** | 📚 Features & API |
| **SETUP.md** | 🔧 Detailed installation |
| **config.php** | 💾 Database config |
| **database/create_shelves_table.sql** | 🗄️ Database schema |

---

## Support Resources

```
📚 Documentation: README.md, SETUP.md, QUICKSTART.md
🔍 Search: Ctrl+F in any .md file
💡 Ideas: See TODO.md for roadmap
🐛 Issues: Check SETUP.md Troubleshooting section
```

---

**Last Updated:** 2026-11-27  
**Version:** Bookshelf v1.0  
**Status:** ✅ Production Ready
