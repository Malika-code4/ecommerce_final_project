<<<<<<< HEAD
# CampusKart — reorganised MVC-style project

This package follows the requested root folder skeleton and keeps the original public route names working through small root compatibility files. The main marketplace and account pages have been relocated under `views/`; `core/` owns bootstrap, configuration, database connection, mail, sessions, and payment helpers. Reusable data-access classes and controllers are in `classes/` and `controllers/`.

## Folder map

```text
campuskart_finalproject/
├── actions/
├── classes/
├── controllers/
├── core/
├── css/
├── database/
├── error/
├── images/
│   ├── customers/
│   └── products/
├── js/
├── views/
│   ├── account/
│   ├── admin/
│   ├── layout/
│   └── seller/
├── index.php
└── README.md
```

## Install locally (XAMPP)

1. Put the folder at `C:\xampp\htdocs\campuskart_finalproject` (or your configured document root).
2. Start Apache and MySQL. Create a MySQL database named `campuskart`.
3. Import `database/campuskart.sql` once into the empty database. Do **not** run migrations 001–004 after importing this current full schema; those files are historical upgrade scripts for older databases.
4. Copy `core/db_cred.example.php` to `core/db_cred.local.php` if you prefer a local PHP config, then set host, database name, username, password, base URL and Paystack secret. Alternatively set the `CAMPUSKART_DB_HOST`, `CAMPUSKART_DB_NAME`, `CAMPUSKART_DB_USER`, `CAMPUSKART_DB_PASS`, `CAMPUSKART_BASE_URL`, and `CAMPUSKART_PAYSTACK_SECRET` environment variables.
5. For local XAMPP, set `base_url` to `/campuskart_finalproject`. For the hosting path shown in your FTP log, use `/ecommerce/campuskart_finalproject`.
6. Configure email environment variables: `CAMPUSKART_SMTP_USERNAME`, `CAMPUSKART_SMTP_PASSWORD` (Google App Password), and `CAMPUSKART_SMTP_FROM_EMAIL`.
7. Open `http://localhost/campuskart_finalproject/`.

## Hosting deployment

Upload the extracted folder contents into `/public_html/ecommerce/campuskart_finalproject/`. Set `CAMPUSKART_BASE_URL=/ecommerce/campuskart_finalproject` and the production database credentials. Keep `core/`, `database/`, and `error/` inaccessible to public requests; the included `.htaccess` files provide Apache restrictions where enabled. Make `images/products/` writable by PHP for product/shop image uploads. Do not upload local credential files or logs to a public location.

## Important security action

The original source archive contained a Paystack secret key. It has been removed from this package and replaced with environment-based configuration. **Rotate/revoke that original key in the Paystack dashboard** before using payments. Never commit real API keys or database passwords. The default admin account in the SQL dump must also be changed immediately after first login.

## MVC notes

- `classes/` contains reusable database/session data operations and must not emit HTML.
- `controllers/` coordinate classes and must not emit HTML.
- `actions/` are POST handlers that validate requests and redirect.
- `views/` contains presentation.
- `core/` provides shared infrastructure.

The original CampusKart feature pages are preserved under `views/` to avoid changing their payment, booking, seller and verification behaviour during a structural move. Some of these legacy pages still contain their original request handling and SQL. In particular, login, registration, checkout, seller management, and several catalogue views have not yet been converted to redirect-only `actions/` and data-only controllers/classes. Therefore, this is a **structure migration with MVC foundations**, not a claim that every legacy page has already been fully separated into a pure view/controller/action. Complete that separation feature-by-feature and regression-test each flow before removing compatibility routes.

## AI assistance disclosure

The project includes file-level comments identifying AI-assisted relocation, scaffolding, configuration and refactoring support. The requested **35% AI-use figure is recorded as an approximate project-level declaration**, not a forensic measurement of source-code authorship. The estimate should only be submitted if it accurately reflects the student's own contribution and the institution's disclosure rules. Review and understand every changed file before submission.
=======
# ecommerce_final_project
>>>>>>> b9b0147d9cdacddddb9d2adc57a56af4c71dfc10
