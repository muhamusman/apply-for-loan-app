Loan Campaign Application (Vue + IndexedDB + Laravel + MySQL)

What is implemented:
- Customer application form with validation and confirmation messages
- Backend save API (`POST /api/applications`)
- Risk detection:
  - High risk when `loan_amount > 50000` and `monthly_income < 25000`
  - High risk when `employment_type = self-employed`
  - Risk reasons saved in `notes`
- Immediate admin email alert for high-risk applications
- Admin dashboard API (`GET /api/applications`) with:
  - Search by first name, last name, email
  - Filter by high risk
  - Filter by employment type
  - Pagination
- Frontend IndexedDB local persistence and pending-sync flow
- Basic admin login with bearer token auth
- Seeders for admin user and sample loan applications

Backend setup (Laravel + MySQL):
1. Open terminal in `backend`
2. Copy env:
   - Windows: `copy .env.example .env`
3. Set these in `.env`:
   - `APP_URL=http://127.0.0.1:8000`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_DATABASE=loan_app`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=`
   - `MAIL_MAILER=smtp` (or `log` for local testing)
   - `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`
   - `MAIL_FROM_ADDRESS`
   - `MAIL_ADMIN_ADDRESS=admin@example.com`
4. Install deps: `composer install`
5. Generate key: `php artisan key:generate`
6. Run migrations: `php artisan migrate`
7. Seed admin + sample data: `php artisan db:seed`
8. Start API: `php artisan serve`

Frontend setup (Vue):
1. Open terminal in `frontend`
2. Install deps: `npm install`
3. Optional env:
   - Copy `.env.example` to `.env`
   - Set `VITE_API_BASE_URL=/api` (or full backend URL)
4. Run dev server: `npm run dev`
5. Open app: `http://127.0.0.1:5173`

Admin login (seeded default):
- Email: `admin@loanapp.test`
- Password: `Admin@12345`
- Can be overridden via backend `.env`:
  - `ADMIN_DEFAULT_NAME`
  - `ADMIN_DEFAULT_EMAIL`
  - `ADMIN_DEFAULT_PASSWORD`

Notes:
- With Vite dev server proxy, frontend `/api/*` calls go to `http://127.0.0.1:8000`.
- If backend is down, submissions are queued in IndexedDB and synced later.
