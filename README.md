# BioCraft – Smart Bio-data Builder
Web Development Laboratory project (24CSL54) · HTML5, CSS3, JavaScript, jQuery, Bootstrap 5, core PHP (PDO), MySQL, Dompdf.

## 1. Install XAMPP
Download XAMPP (PHP 8.0 or newer) from https://www.apachefriends.org and install it (default folder `C:\xampp`).

## 2. Start Apache and MySQL
Open the **XAMPP Control Panel** → click **Start** next to **Apache** and **MySQL** (both turn green).

## 3. Place the project
Copy the whole `BioCraft` folder into `C:\xampp\htdocs\` so you have `C:\xampp\htdocs\BioCraft\index.php`.
(macOS/Linux: `/Applications/XAMPP/htdocs/` or `/opt/lampp/htdocs/`.)

## 4. Create the database & import the SQL (phpMyAdmin)
1. Open http://localhost/phpmyadmin
2. Click **Import** → **Choose file** → select `BioCraft/database/biocraft_db.sql` → **Import**.
   The file itself creates the `biocraft_db` database and all tables (users, biodata, education, skills, projects, achievements, hobbies, customization, activity_log).
   (Alternatively: create an empty database named `biocraft_db`, then import.)

## 5. Database credentials
Edit `config/database.php` only if yours differ. XAMPP defaults: host `localhost`, user `root`, empty password.

## 6. Dompdf (PDF generation)
Dompdf 3.0.0 (release bundle with its dependencies) is **already included** in `vendor/dompdf/`, so PDF works without Composer.
To use Composer instead: open a terminal in the project folder and run `composer require dompdf/dompdf` – `download_pdf.php` automatically prefers `vendor/autoload.php` when present.
Make sure the **GD** and **mbstring** extensions are enabled in `php.ini` (they are by default in XAMPP) – GD is required for photos inside the PDF.

## 7. Open the site
http://localhost/BioCraft/

> The UI loads Bootstrap, Bootstrap Icons, jQuery and Google Fonts from CDNs, so an internet connection is needed for the full look. 

## 8. Test the flow
1. **Register** at `register.php` (name, email, 10-digit mobile, password with letters + numbers) → you are sent to login.
2. **Log in** → Dashboard (stats, last login, completeness, recent activity are all read from MySQL).
3. **Create Bio-data** → fill the 8 steps (Next/Previous), upload a photo (live preview), add/remove education, skills, projects, achievements, hobbies. Use **Save Draft**, **Preview Bio-data** or **Save Bio-data**.
4. **Customise** (palette icon on My Bio-data / button on Preview): choose one of 4 templates, font, size, colours, heading style, alignment – the preview updates live; **Save & Preview** stores it in MySQL.
5. **Download PDF** from Preview or My Bio-data. **Print** uses dedicated print CSS.
6. Log out, log in again → edit/preview/download/delete your saved documents. Register a second user to verify you cannot open another user's document (a changed `?id=` returns "not found").

## Features checklist
Registration/login/logout with sessions · `password_hash/verify` · CSRF tokens on every POST · PDO prepared statements · server + client validation · image upload (type, MIME, size, random filename, no PHP execution in `uploads/`) · ownership checks on view/edit/customise/delete/PDF · multiple documents · completeness indicator + suggestions · CGPA→% calculator (editable multiplier) · last-login tracker · template library · print CSS · dashboard stats · change password · profile photo.

## Notes / limitations
* **Remember-me** is intentionally not implemented (optional in the brief; a secure version needs a token table).
* **Forgot password** is an interface only: no SMTP is configured on local XAMPP, so no email is sent (logged-in users can change password in Profile Settings).
* **PDF fonts:** Dompdf ships Helvetica/Times. Arial→Helvetica, Times New Roman and Georgia→Times, Poppins and Roboto→Helvetica in the PDF (the browser preview uses the real fonts). Colours, size, alignment, heading style and template are applied.
* The landing-page testimonials are labelled sample content; the contact e-mail is a placeholder – replace with your own.

## Folder structure
```
BioCraft/
├── index.php register.php login.php logout.php forgot_password.php
├── dashboard.php my_biodata.php create_biodata.php edit_biodata.php
├── customize.php preview.php templates.php profile.php download_pdf.php delete_biodata.php
├── config/ (database.php, auth.php)
├── includes/ (header, footer, sidebar, functions, render)
├── assets/css (style, dashboard, biodata) · assets/js (main, validation, biodata)
├── uploads/profiles/ · vendor/dompdf/ · database/biocraft_db.sql
```
