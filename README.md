# Road Damage and Pothole Reporting System

A simple web application built with PHP and MySQL. Citizens report damaged roads, and admins review the reports and record repair progress.

## Features

1. **User accounts:** citizens register, and citizens and admins log in. Each role sees different pages.
2. **Report road damage:** submit the area, road, damage type, severity, description and an optional photo.
3. **Track reports:** citizens see their own reports, the current status and the full status history.
4. **Admin dashboard:** count reports by status, filter by status, severity or area, and update a report's status with a remark.

## Run it with XAMPP

1. Copy the `road-damage-reporting` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/phpmyadmin>, choose **Import**, select `database/schema.sql`, and click **Import**. This creates the `road_damage_db` database with sample data.
4. Open <http://localhost/road-damage-reporting/>.

If your MySQL user or password is not the XAMPP default, edit `includes/db.php`.

Requires PHP 7.4 or newer and MySQL 5.7 or newer (or MariaDB 10.3 or newer).

### Demo logins

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `admin123` |
| Citizen | `rahim@example.com` | `citizen123` |

These accounts are for demonstration only. Remove them before using the system on a public server.

## Project structure

```
road-damage-reporting/
├── index.php            Home page with report totals
├── register.php         Feature 1: registration
├── login.php, logout.php  Feature 1: login and logout
├── report_new.php       Feature 2: submit a report
├── my_reports.php       Feature 3: a citizen's reports
├── report_view.php      Feature 3: details and history; Feature 4: status update
├── admin.php            Feature 4: dashboard and filters
├── includes/            Database connection, helpers, page header and footer
├── assets/style.css     Styling
├── uploads/             Uploaded photos
├── database/schema.sql  Tables and sample data
└── docs/                ER diagram and relational schema
```

## Database design

- ER diagram: `docs/er_diagram.png`
- Relational schema diagram: `docs/relational_schema.png`

### Relational schema

Primary keys are marked **PK** and foreign keys are marked **FK**.

- **users**(**user_id** PK, full_name, email, phone, password_hash, role, created_at)
- **areas**(**area_id** PK, area_name, city)
- **damage_types**(**type_id** PK, type_name)
- **reports**(**report_id** PK, *user_id* FK → users, *area_id* FK → areas, *type_id* FK → damage_types, road_name, landmark, description, severity, photo_path, status, created_at)
- **status_updates**(**update_id** PK, *report_id* FK → reports, *changed_by* FK → users, old_status, new_status, remark, updated_at)

### Relationships

| Relationship | Cardinality | Meaning |
|---|---|---|
| users **submits** reports | 1 : N | One user can submit many reports; each report has one reporter. |
| reports **located_in** areas | N : 1 | Each report is in one area; one area can have many reports. |
| damage_types **classifies** reports | 1 : N | One type can apply to many reports; each report has one type. |
| reports **has** status_updates | 1 : N | One report can have many updates; each update belongs to one report. |
| users **makes** status_updates | 1 : N | One admin can make many updates; each update is made by one admin. |

### Design notes

- Areas and damage types have their own tables, so each name is stored once and reports refer to it by ID.
- `reports.status` stores the current status so reports can be filtered quickly, while `status_updates` keeps the history. The status update code writes both in one transaction, which keeps them consistent.

## Security measures

- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- All SQL uses PDO prepared statements, which prevents SQL injection.
- Output is escaped with `htmlspecialchars()`, which prevents cross-site scripting (XSS).
- POST forms carry a CSRF token.
- Citizens can open only their own reports, and only admins can change a status.
- Uploads must be real JPG, PNG or WEBP images of 5 MB or less, and are saved under random file names.
