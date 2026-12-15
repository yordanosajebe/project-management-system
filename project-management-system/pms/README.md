# Project Management System

A beginner-friendly PHP + MySQL project management system.

## Folder Structure
```
pms/
├── index.php               ← Entry point (redirects to login/dashboard)
├── config/database.php     ← PDO database connection
├── includes/               ← Shared header, footer, navbar, sidebar
├── auth/                   ← login.php, register.php, logout.php
├── pages/                  ← All main pages
├── controllers/            ← Database logic functions
├── models/                 ← Data classes
├── assets/css/style.css    ← All styles
├── assets/js/script.js     ← JS utilities
└── database/project_db.sql ← Full database schema + seed data
```

## Setup (XAMPP / Laragon)

1. Copy the `pms/` folder to:
   - XAMPP → `C:\xampp\htdocs\pms\`
   - Laragon → `C:\laragon\www\pms\`

2. Start Apache + MySQL

3. Open phpMyAdmin → Import `database/project_db.sql`

4. Open browser: `http://localhost/pms/`

## Default Login Credentials

| Role     | Login field | Value         | Password   |
|----------|-------------|---------------|------------|
| Admin    | Username    | `admin`       | `password` |
| Employee | Email       | `john@pms.com`| `password` |
| Employee | Email       | `sara@pms.com`| `password` |

## Features
- ✅ Role-based login (Admin / Manager / Employee)
- ✅ Project CRUD (Create, Edit, Delete, View)
- ✅ Task CRUD with assignment to employees
- ✅ Team member management
- ✅ Project progress tracking with progress bar
- ✅ Reports: projects by status, tasks by status, employee workload
- ✅ Secure: PDO prepared statements, password_hash
