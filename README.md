# UniCard Pro

A bilingual (Arabic RTL / English LTR) digital membership card for university students. Students show their card at partner stores to get discounts and earn points. Store owners verify them by membership number or face recognition, and admins run the platform.

![Home page](docs/screenshots/home-en.png)

## Features

- **Students:** digital card with QR code, points and Bronze / Silver / Gold levels, usage history, photo editor
- **Store owners:** publish offers, redeem them by membership number or camera, view reports
- **Admins:** approve students and stores, manage categories, universities and users, read the audit log
- **Visitors:** browse offers with live search and filters

| Offers | Student card |
|---|---|
| ![Offers](docs/screenshots/offers.png) | ![Student card](docs/screenshots/student-card.png) |
| **Admin dashboard** | **Image processing demo** |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Image processing](docs/screenshots/image-processing.png) |

## Tech stack

| Layer | Technology |
|---|---|
| Front end | HTML5, CSS3, JavaScript, Bootstrap 5.3 |
| Back end | PHP 8.3, simplified MVC, PDO (`PDO_SQLSRV`) |
| Database | Microsoft SQL Server: 8 tables, stored procedures, functions, views, 7 triggers |
| Graphics | Canvas, SVG, Anime.js, face-api.js |

**Security:** hashed passwords, CSRF tokens, prepared statements, role-based access, temporary lockout after 5 failed logins, and a limited database user that can only read and execute procedures.

## Project structure

| Folder | Contents |
|---|---|
| `Web-Programming-410432/` | The website: controllers, models, views, JSON API |
| `Database-Programming-410426/` | SQL scripts 01-11, including 29 automated tests, plus ERD and mapping diagrams |
| `Computer-Graphics-410448/` | Face recognition, image filters, 2D transformations, charts, demo pages |
| `docs/` | Screenshots and site map |

## Run locally (Windows)

Requirements: XAMPP with PHP 8.3 and the `sqlsrv` / `pdo_sqlsrv` extensions, SQL Server, and `sqlcmd`.

1. Place the project at `C:\xampp\htdocs\UniCardPro` (the folder name matters).
2. If your SQL Server instance is not `localhost\SQLEXPRESS01`, change it in `Database-Programming-410426/setup-database.bat`, `Web-Programming-410432/app/config.php` and `start-unicardpro.bat`.
3. Run `Database-Programming-410426/enable-mixed-mode.bat` once, then `setup-database.bat`.
4. Run `start-unicardpro.bat` and open <http://localhost/UniCardPro/>.

The `ChangeMe-...` database passwords are placeholders for local use. Change the web one in `config.php`, `setup-database.bat` and `sql/08-security-dcl.sql` together.

**Demo accounts** (password `Pass@1234`): `admin@unicard.ps`, `sara@unicard.ps` (student), `khaled@unicard.ps` (store owner). All seed data is fictional. Set `debug` to `false` and remove these accounts before any real deployment.

## About

Developed as a university course project at Palestine Ahliya University, first semester 2026/2027.

Third-party library licenses are in `Computer-Graphics-410448/libs/`.
