# Campus Clinic Appointment Queue (PHP + MySQL for XAMPP)

Students book a slot, follow a live queue position and get SMS updates. Clinic staff check patients in, call the next one, and handle walk-ins and emergencies.

## Set up on XAMPP
## MY DOCUMENTATION

1. Copy the `clinic-queue` folder into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and **Start** Apache and MySQL.
3. Go to http://localhost/phpmyadmin, click **New**, create a database called `clinic`, then open it, choose **Import**, and import `schema.sql`.
4. Open http://localhost/clinic-queue/setup.php once. It creates the staff login (`nurse` / `changeme`) and today's slots. **Then delete `setup.php`.**
5. Students use http://localhost/clinic-queue/book.php. Staff use http://localhost/clinic-queue/staff/login.php.

If your MySQL has a root password, or the folder has a different name, edit `config.php`.

## Run the tests

In Command Prompt, inside the project folder:

```
C:\xampp\php\php.exe tests\run_tests.php
```

The tests use a separate `clinic_test` database that they create themselves.

## SMS (Africa's Talking sandbox)

Put `sandbox` and your sandbox API key in `AT_USERNAME` and `AT_API_KEY` in `config.php`. While those are empty, every text is written to `sms-log.txt` instead. Each SMS is also logged in the `notifications` table.

## Where things are

| File | What it does |
|---|---|
| `schema.sql` | The five tables |
| `includes/queue.php` | Every queue rule (booking, check-in, priority, no-shows, wait estimate, alerts) |
| `includes/sms.php` | SMS sending |
| `book.php`, `status.php` | Student pages |
| `staff/` | Staff login, dashboard and actions |
| `tests/run_tests.php` | Automated tests |

## Rules built in

- The queue follows check-in time. Staff can mark an emergency, which moves it to the front.
- One active appointment per student. Three no-shows block online booking.
- Booking locks the slot, so the last place cannot be taken twice.
- Forms use CSRF tokens, passwords are hashed, and all database queries use prepared statements.
- SMS never includes the reason for the visit. Status pages use a random reference, not a guessable number.

## Known gaps (add these to your risk register)

- No HTTPS on localhost. Use HTTPS before real use.
- One shared staff login, with no audit log.
- Wait time is a flat 10 minutes per patient (`AVG_MINUTES` in `includes/queue.php`).
- Patient data is health-related. Agree on retention and who may see it.

## Before you submit

Course policy says you must review, test and be able to explain every line you submit. Read each file, run the tests, then change something small on purpose (for example `NEAR_THRESHOLD`) and explain what happens. Every member needs their own commits in the repository.
