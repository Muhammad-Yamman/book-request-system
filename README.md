# Book Request Management System

## Instructions

1. Copy the `book-request-system` folder into your XAMPP `htdocs`.
2. Start Apache and MySQL from your local server control panel.
3. Open phpMyAdmin.
4. Create a database named `book_request_system` or simply import or copy paste the included database.sql file which creates it automatically.
5. Import [database.sql].
6. Update database credentials in [db.php].

## Run on Localhost

1. Open your browser.
2. Visit `http://localhost/book-request-system/`
3. You will be redirected to the user login page automatically.

##  Credentials for user, admin and super admin

User seed:
- Email: `student1@example.com`
- Password: `password`

Admin:
- Username: `admin1`
- Password: `Admin@123`

Super Admin:
- Username: `superadmin1`
- Password: `SuperAdmin@123`

## Notes

- The project uses core PHP, MySQL, PDO prepared statements, sessions, Bootstrap 5, JavaScript `fetch()`, `FormData`, and the Google Books API.
- API requests are limited to 5 calls per logged-in user within 24 hours using the `api_logs` table.

