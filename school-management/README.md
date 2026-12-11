# School Management System (HTML/CSS/JS + PHP/MySQL)

Modules: login, dashboard, students, teachers, classes, attendance, grades, change password.

## Deploy to a web server (Apache/cPanel/shared hosting)
1. Create a MySQL database and user (cPanel > MySQL Databases), then import `schema.sql`
   in phpMyAdmin. If your host forces a database name, remove the first two lines
   (CREATE DATABASE / USE) and import into your database.
2. Edit `config.php` with your DB host, name, user and password.
3. Upload everything (except README.md) to `public_html/` or a subfolder via FTP/File Manager.
4. Open the site URL. Sign in with `admin` / `password`, then use "Change password" right away.
5. Enable HTTPS (free Let's Encrypt in most control panels).

Requires PHP 8.1+ with PDO MySQL. For Nginx, deny access to config.php and schema.sql in your server block.
