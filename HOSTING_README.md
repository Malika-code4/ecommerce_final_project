# CampusKart — hosting handover package

This package includes the CampusKart project with its PHP SQL queries isolated from other applications using the `ck_` table prefix.

## Important: host-specific setup

1. Upload the `campuskart_finalproject` folder into the web directory assigned by your classmate/host.
2. Ask the host for the MySQL database name, database username, password, and host. Use the database assigned to CampusKart; do not use another student's application database unless they explicitly provide a separate database/schema for this project.
3. Copy `core/db_cred.local.example.php` to `core/db_cred.local.php`.
4. Edit `core/db_cred.local.php` and enter the database credentials provided by the host.
5. Set `base_url` to the exact public path of this folder. For example, if the folder is available at `https://example.com/~student/ecommerce/campuskart_finalproject`, use `/~student/ecommerce/campuskart_finalproject`.
6. Import **only** `database/campuskart_prefixed.sql` into the CampusKart database using phpMyAdmin or the host's MySQL import method.
7. Open the website's `index.php` URL and test registration, login, product/service listings, cart, orders, bookings, and dashboards.

## Database isolation

All CampusKart tables use the `ck_` prefix (for example, `ck_users`, `ck_products`, and `ck_orders`). This avoids collisions with other projects' ordinary table names. Do not import `database/campuskart.sql` because it creates unprefixed table names. Do not run the old migration files on a fresh installation; the prefixed schema already contains the current tables and columns.

## Payments and email

- Paystack transactions require a valid `paystack_secret` supplied by the project owner/host. Without it, payment processing cannot be completed.
- Email verification/reset features require valid SMTP environment settings (`CAMPUSKART_SMTP_USERNAME`, `CAMPUSKART_SMTP_PASSWORD`, and `CAMPUSKART_SMTP_FROM_EMAIL`).
- Do not put real credentials in a publicly accessible file or send them in a group chat. Restrict `core/db_cred.local.php` permissions and ensure it is not publicly downloadable.

## Admin account

The SQL schema contains the project's initial administrator seed account. Change its password immediately after first login. Do not rely on the sample password for a production deployment.

## Troubleshooting

- HTTP 404: verify the public folder path and `base_url`.
- HTTP 500: inspect the PHP/server error log; check PHP version/extensions and database credentials.
- Database connection error: verify the database name, username, password, host, and that the host granted that user access to the database.
- Missing table error: confirm that `campuskart_prefixed.sql` was imported into the database configured in `db_cred.local.php`.
