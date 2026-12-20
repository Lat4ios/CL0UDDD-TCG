# Cl0uddd TCG — GitHub and Render deployment foundation

PHP 8.3 + Apache + PostgreSQL starter project. The Docker configuration is designed for Render's Docker runtime and PostgreSQL connection URL.

> Scope: this repository is a deployable foundation, not yet a finished e-commerce application. It currently includes the storefront shell, product listing read view, admin login foundation, database schema/migration, and admin JSON data export. Product CRUD, customer registration, cart/checkout, stock reservation/deduction, cancellation/restock, QR payment-proof workflow, SMTP notifications, and full restore workflow are not implemented yet. Do not accept real customer orders until those features are completed and tested.

## 1. Push to GitHub

1. Download and extract the ZIP.
2. Create a new empty GitHub repository named `clouddd-tcg`.
3. Upload the **contents** of this folder to the repository root (Dockerfile and render.yaml must be at the root).
4. Do not upload `.env`, database dumps, customer backups, or credentials. `.gitignore` and `.dockerignore` exclude `.env`.

## 2. Create PostgreSQL

Create a PostgreSQL database with your chosen provider. Copy its **internal connection URL** if the database is hosted in Render, or its provider connection URL if hosted elsewhere. Ensure remote access is allowed when using an external provider.

## 3. Deploy on Render

1. In Render, choose **New + → Blueprint** and connect the GitHub repository, or create a **Web Service** using the Docker runtime.
2. If using the Blueprint, review `render.yaml`. The web service uses the Dockerfile in this repository. The Blueprint intentionally does not create a database because you selected your PostgreSQL provider separately.
3. Add these environment variables in Render:
   - `DATABASE_URL`: PostgreSQL URL, e.g. `postgresql://USER:PASSWORD@HOST:5432/DATABASE?sslmode=require`
   - `APP_URL`: your deployed `https://...onrender.com` URL
   - `ADMIN_EMAIL`: initial administrator email
   - `ADMIN_PASSWORD`: initial password, at least 12 characters
   - `ADMIN_NOTIFICATION_EMAIL`: intended admin notification address (email sending is not implemented yet)
   - SMTP variables can be added later when email sending is implemented.
4. Deploy. The container startup runs the initial database migration and creates the first admin if that email does not already exist.
5. Open `https://YOUR-SERVICE.onrender.com/healthz`; expected response is `{"status":"ok","service":"clouddd-tcg"}`.
6. Open `/admin/login` to sign in.

### PostgreSQL URL note

The application parses a standard PostgreSQL URL from `DATABASE_URL`, URL-decodes credentials, and defaults to `sslmode=require`. Do not paste the URL into source code or commit it to GitHub.

## 4. Admin backup

After signing in, visit **Admin → Backup & Restore → Download JSON Backup**. The JSON includes store settings, categories, brands, products, product images, inventory, meetup locations, payment methods, customers, orders, order items, payments, and monthly order counters. Admin password hashes and secrets are excluded. Treat the file as confidential because it contains customer/order data.

The starter does not yet implement JSON restore. Before restoring a backup in a future release, a database snapshot should be taken and the import should validate schema/version and run transactionally.

## 5. Important production setup

- Configure a persistent object-storage bucket (e.g. Cloudflare R2) for product images and payment QR images. Render's container filesystem is not durable across deploys/restarts.
- Configure and test SMTP before enabling order email workflows.
- Enable HTTPS (Render provides it), use a strong unique admin password, and restrict admin access.
- Schedule database backups with your PostgreSQL provider and periodically test recovery.
- Configure payment QR codes in a secure admin workflow; never hardcode them in GitHub.
- E-wallet screenshots are not proof of settlement; payment verification must be an explicit admin action.
- The current checkout and order cancellation/restocking features are not implemented.

## Local development

Requirements: PHP 8.3 with `pdo_pgsql`, Composer, PostgreSQL.

```bash
cp .env.example .env
composer install
# Create the database and set DATABASE_URL (or DB_HOST/DB_PORT/DB_NAME/DB_USERNAME/DB_PASSWORD)
php bin/migrate.php
php bin/bootstrap-admin.php
php -S 127.0.0.1:8000 -t public public/index.php
```
