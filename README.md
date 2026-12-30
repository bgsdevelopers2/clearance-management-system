# Clearance Management System

PHP-based Clearance Management System configured for **Render (Docker)** and **Cloudflare D1** serverless SQLite.

## Project Structure

- `Clearance_Managemnet_System/Clearance_Managemnet_System/` — Application root (`index.php`, `admin/`, `student/`, `config/d1_pdo.php`)
- `database/d1_schema.sql` — SQLite/D1 schema and seed data converted from `dms.sql`
- `Dockerfile`, `docker-entrypoint.sh`, `render.yaml` — Render Docker deployment configuration
- `.env.example` — Template for Cloudflare D1 environment variables

## Deploy on Render

1. Connect this GitHub repository to Render as a **Blueprint** (uses `render.yaml`) or **Web Service (Docker)**.
2. Set the environment variables in Render Dashboard:
   - `CF_ACCOUNT_ID`
   - `CF_D1_DATABASE_ID`
   - `CF_API_TOKEN` (keep secret; never commit to Git)
3. Deploy and open:
   - `/` — Portal Selector
   - `/student/login.php` — Student Portal
   - `/admin/login.php` — Admin Portal

## Default Seeded Accounts

- **Admin**: `admin` / `admin123`
- **Student**: Matric `1234` / Password `1234`
