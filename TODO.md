# 📋 Bookshelf - TODO & Development Roadmap

## ✅ Completed Features (MVP)

### Phase 1: Core System (DONE ✅)
- [x] Mode-Code Authentication (view/edit/admin)
- [x] Database Schema (access_modes + shelves)
- [x] Main UI with Responsive Design
- [x] Shelf Listing from Database
- [x] Add Shelf Functionality (edit/admin)
- [x] Delete Shelf Functionality (admin only)
- [x] AJAX Integration with jQuery
- [x] API Endpoint (/api/get_shelves.php)
- [x] .htaccess Security Configuration
- [x] Complete Documentation

### Phase 2: Security (DONE ✅)
- [x] Mode-Code Validation on all requests
- [x] Session Management
- [x] Prepared Statements (SQL Injection prevention)
- [x] Input Sanitization
- [x] HTML Escaping in UI
- [x] .htaccess Protection (config.php, .env)
- [x] GZIP Compression
- [x] Security Headers

---

## 🚧 Planned Features (Future Phases)

### Phase 3: Enhanced Shelf Management

```
[ ] Edit Shelf Details
  ├─ Update ort (location)
  ├─ Update name
  ├─ Soft-delete option (archive)
  └─ Bulk operations

[ ] Shelf Search & Filter
  ├─ Search by name
  ├─ Filter by location (ort)
  ├─ Sort options (name, date, visits)
  └─ Pagination

[ ] Advanced Shelf Info
  ├─ Total books count per shelf
  ├─ Shelf statistics (last accessed, etc.)
  ├─ Shelf tags/categories
  └─ Custom fields
```

### Phase 4: Book Management

```
[ ] Books Module
  ├─ Create books_table (id, shelf_id, title, author, isbn, etc.)
  ├─ Add book to shelf
  ├─ View books per shelf
  ├─ Edit book details
  ├─ Delete books
  └─ Search within shelf

[ ] Book Attributes
  ├─ Title, Author, ISBN
  ├─ Publication date
  ├─ Genre/Category
  ├─ Rating (1-5 stars)
  ├─ Read status (not read, reading, completed)
  └─ Notes/Comments
```

### Phase 5: Image & Media Management

```
[ ] Image Upload for Shelves
  ├─ Image upload form
  ├─ Image validation (mime type, size)
  ├─ Image storage in uploads/
  ├─ Image display in shelf card
  ├─ Image deletion
  └─ Multiple images per shelf (gallery)

[ ] Book Cover Images
  ├─ Upload book cover
  ├─ Display cover in list
  ├─ Thumbnail generation
  └─ Image optimization (resize, compress)
```

### Phase 6: User Management

```
[ ] User Accounts
  ├─ User registration/signup
  ├─ User login (password-based OR mode-code)
  ├─ User profiles
  ├─ Preferences/Settings
  └─ Activity history

[ ] User Roles
  ├─ Owner (full access)
  ├─ Editor (create/edit)
  ├─ Viewer (read-only)
  └─ Guest (limited access)

[ ] Sharing Features
  ├─ Share shelf with other users
  ├─ Share read-only link
  ├─ Share with password
  └─ Shared shelf collection
```

### Phase 7: Advanced Features

```
[ ] Statistics & Analytics
  ├─ Dashboard with stats
  ├─ Books per shelf (chart)
  ├─ Most visited shelves
  ├─ Reading habits (if added)
  ├─ Genre distribution
  └─ Export statistics (CSV, PDF)

[ ] Import/Export
  ├─ Export shelves as JSON
  ├─ Export shelves as CSV
  ├─ Import from JSON
  ├─ Import from CSV
  └─ Backup/Restore

[ ] Search & Discovery
  ├─ Advanced search
  ├─ Full-text search
  ├─ ISBN lookup
  ├─ Author search
  └─ Genre browsing

[ ] Notifications
  ├─ Email notifications
  ├─ In-app notifications
  ├─ Reminders (finish reading)
  └─ Achievement badges
```

---

## 🔧 Technical Improvements

### Code Quality
```
[ ] Add comprehensive unit tests
[ ] Add integration tests
[ ] Add end-to-end tests (Selenium/Playwright)
[ ] Code coverage report
[ ] PHP static analysis (PHPStan)
[ ] Code style enforcement (PSR-12)
```

### Performance
```
[ ] Database query optimization
[ ] Caching layer (Redis, Memcached)
[ ] Lazy loading images
[ ] API response pagination
[ ] Database indexing review
[ ] Load testing
```

### Monitoring
```
[ ] Error logging system
[ ] User activity logging
[ ] Performance monitoring
[ ] Database monitoring
[ ] Server health checks
[ ] Uptime monitoring
```

---

## 📱 Frontend Enhancements

```
[ ] Dark mode theme
[ ] Light mode improvements
[ ] Mobile app (PWA or native)
[ ] Better mobile UI/UX
[ ] Animation improvements
[ ] Loading states
[ ] Skeleton screens
```

---

## 🔐 Security Enhancements

```
[ ] Rate limiting
[ ] DDoS protection
[ ] Two-factor authentication (2FA)
[ ] API key management
[ ] Token-based auth (JWT)
[ ] CSRF token rotation
[ ] Content Security Policy (CSP)
[ ] Encryption at rest
```

---

## 📚 Documentation

```
[ ] API documentation (Swagger/OpenAPI)
[ ] User guide (PDF)
[ ] Admin guide
[ ] Developer guide
[ ] Architecture decision records (ADRs)
[ ] Contributing guidelines
[ ] Code examples
```

---

## 🚀 Deployment & DevOps

```
[ ] Docker containerization
[ ] Docker Compose setup
[ ] CI/CD pipeline (GitHub Actions)
[ ] Automated testing on push
[ ] Automated deployment
[ ] Database migrations tool
[ ] Environment configuration
[ ] SSL/HTTPS automation
```

---

## Priority Matrix

### High Priority (Next 1-2 months)
1. ✅ Core System (DONE)
2. 🔄 Book Management Module
3. 🔄 Image Upload for Books
4. 🔄 Search & Filter
5. 🔄 Unit Tests

### Medium Priority (2-3 months)
1. User Management (optional registration)
2. Statistics Dashboard
3. Import/Export
4. Dark Mode

### Low Priority (Future)
1. Mobile App
2. Advanced Sharing
3. Notifications
4. Social Features

---

## 🎯 Milestones

```
v1.0 (Current) ✅
├─ Mode-Code Auth
├─ Shelf Management
└─ Basic UI

v1.1 (Next)
├─ Book Management
├─ Image Upload
└─ Search & Filter

v1.5 (Q1 2027)
├─ User Management
├─ Statistics
├─ Import/Export
└─ Dark Mode

v2.0 (Q2 2027)
├─ Mobile App
├─ Advanced Sharing
├─ Full-text Search
└─ Notifications
```

---

## 🐛 Known Issues / Bugs

```
[ ] (None currently - report any found!)
```

---

## 📝 Notes for Developers

### Architecture Decisions
- Using mode_code (like Adventskalender_SM) for access control
- Session-based state management
- Simple REST API (can upgrade to GraphQL later)
- jQuery AJAX (can migrate to Fetch API or Framework)

### Code Style
- Follow PSR-12 PHP standard
- Use prepared statements for all queries
- Escape all user output
- Comment complex logic
- Keep files focused (single responsibility)

### Testing Strategy
- Unit tests for config.php functions
- Integration tests for API endpoints
- End-to-end tests for user workflows
- Manual testing for UI/UX

---

## 🤝 Contributing

When adding new features:
1. Create a feature branch: `git checkout -b feature/book-management`
2. Add code with tests
3. Update documentation
4. Create pull request
5. Ensure all tests pass

---

## 📞 Contact & Support

Questions? Issues? Suggestions?
- Check SETUP.md for common problems
- See README.md for feature documentation
- Review IMPLEMENTATION.md for architecture

---

**Last Updated:** 2026-11-27  
**Version:** v1.0  
**Status:** ✅ MVP Complete, Ready for Enhancement
