# The University of Manila Queuing System

## Requirements
Windows laptop with XAMPP (PHP 8.0 or newer, MySQL/MariaDB), VS Code and Chrome.

## Folders
- Main folder: login, register, dashboard (student), queue (staff), kiosk, monitor, priority, account
- admin/: admin pages
- includes/: security, layout and queue engine
- config/database.php: database settings
- database/um_queue.sql: tables and starting data
- assets/: CSS, Bootstrap and alert script
- sw.js: phone notifications

## Install
1. Extract `um-queue` to `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. First install only: http://localhost/phpmyadmin, Import `database/um_queue.sql`. Upgrading needs no import.
4. If MySQL has a password or another port, edit `config/database.php`.
5. Open http://localhost/um-queue/

For laptop-only testing you can instead run `C:\xampp\php\php.exe -S localhost:8000` inside the folder.

## First login
`admin@um.local` / `Admin@12345`. Change it at once (Change password).

## Set up (admin)
1. Staff: add each employee and choose an office.
2. Students: add them, or let them register and use Approvals.
3. Workflow: check the steps. Add the steps for new students and transferees.
4. School year: add enrollment dates that include today.
5. Services: click Open.

## Daily use
- Staff: Queue, choose window, Call next.
- Student: Join queue, check in with the code at school, Turn on alerts.
- Screens: monitor.php (?window=3 for one window) and Kiosk.

## Use a phone (same Wi-Fi)
1. Use Apache, not `php -S`. Allow it through Windows Firewall (private network).
2. Run `ipconfig`, then open http://IP-ADDRESS/um-queue/ on the phone.
3. Check that /um-queue/database/um_queue.sql says Forbidden.
4. Android notifications, testing only: in chrome://flags add the address to "Insecure origins treated as secure", relaunch, and turn it off afterwards. Real use needs HTTPS.

## Troubleshooting
| Problem | Fix |
|---|---|
| Cannot connect to the database | Start MySQL; check config/database.php |
| PHP code shows as text | Open through http://localhost |
| Apache will not start | Port 80 is in use; close that program or change the port |
| Phone cannot open the site | Same Wi-Fi, correct IP, firewall rule |
| "Queue is not open" | Admin: Services, Open |
| "Outside the scheduled dates" | Admin: School year, include today |
| Staff sees no windows | Check the staff member's office |
| No notifications | Tap Turn on alerts; iPhone has no web vibration |

## Before real use
Use HTTPS, a MySQL user with its own password, database backups, and a school review of data privacy.

## Not included
QR codes, student feedback, push alerts to locked phones, multi-step workflows for added services.
