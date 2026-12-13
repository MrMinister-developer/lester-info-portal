# Lester Info Portal — Vercel + FrankenPHP + Neon

This is a consent-based portal. Visitors explicitly consent before browser/device details are submitted. Location is a separate optional choice and is requested through the browser's standard geolocation prompt. The app does not collect IP addresses, passwords, contacts, files, camera, microphone, or background location.

## Project layout
- `Dockerfile.vercel`: Vercel container image definition using FrankenPHP.
- `Caddyfile`: HTTP server configuration; listens on Vercel's `PORT`.
- `public/`: visitor page, submission endpoint, admin dashboard and assets.
- `src/bootstrap.php`: secure sessions stored in Neon, CSRF helpers and Neon PDO connection.
- `tools/hash-password.php`: CLI password-hash generator.

## 1. Create Neon database
1. Create a Neon project at https://neon.tech/.
2. In Neon, open **Connect** and copy the connection string for your database.
3. Keep the full connection string private. It should look like `postgresql://USER:PASSWORD@HOST/DBNAME?sslmode=require`.
4. Do not commit it to GitHub.

The app creates its `visitor_submissions` table automatically on the first database-backed request.

## 2. Create admin password hash
Run locally with PHP CLI:
```sh
php tools/hash-password.php
```
Enter a strong password of at least 12 characters. Copy the printed `ADMIN_PASSWORD_HASH=...` value. This is a hash, not the original password. Do not put the plain password in Vercel.

## 3. Deploy to Vercel
1. Upload this project to a private GitHub repository (recommended), or use Vercel's supported Git deployment flow.
2. In Vercel, create a new project and import that repository.
3. Vercel should detect `Dockerfile.vercel` at the repository root. This uses Vercel's container-image deployment path.
4. In **Project → Settings → Environment Variables**, add:
   - `DATABASE_URL` = Neon connection string
   - `ADMIN_PASSWORD_HASH` = the generated hash value
5. Add variables to Production (and Preview only if you want preview deployments to use the same database/admin).
6. Redeploy after adding/changing environment variables.
7. Open the deployed URL and test the visitor consent flow, then open `/admin.php` and log in with the original admin password.

## 4. Local Docker test
Requires Docker:
```sh
docker build -f Dockerfile.vercel -t lester-info-portal .
docker run --rm -p 8080:80 \
  -e PORT=80 \
  -e DATABASE_URL='YOUR_NEON_CONNECTION_STRING' \
  -e ADMIN_PASSWORD_HASH='YOUR_GENERATED_HASH' \
  lester-info-portal
```
Open `http://localhost:8080`.

## Security and operational notes
- Keep `DATABASE_URL` and `ADMIN_PASSWORD_HASH` in Vercel environment variables only. Never commit `.env` or secrets.
- Use a unique admin password and rotate it by generating a new hash and updating the Vercel variable.
- Admin access uses a password hash, secure/HttpOnly/SameSite session cookies, CSRF tokens, Neon-backed sessions (so logins survive container replacement), and prepared SQL statements.
- The dashboard displays the latest 500 records. The delete-all action permanently deletes all rows.
- The visitor page does not collect IP addresses. User-agent strings can reveal browser/device characteristics; disclose this clearly in your privacy notice.
- Browser geolocation requires a secure context (HTTPS) and visitor permission. If permission is denied, the app submits no coordinates.
- This project has not been deployed to your Vercel or Neon accounts. You must configure credentials and deploy it yourself.
