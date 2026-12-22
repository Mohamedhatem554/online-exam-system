# Online Examination System

A complete online exam website for a university web development practical project.
Students take timed multiple-choice exams and get their score instantly. Admins manage exams, questions and results.

**Technologies:** HTML5, CSS3, Bootstrap 5 (CDN), vanilla JavaScript, PHP (PDO), MySQL. No frameworks, no jQuery, no AJAX.

---

## 1. Installation on Windows with XAMPP

### Step 1 - Install XAMPP
1. Download XAMPP for Windows from <https://www.apachefriends.org>.
2. Run the installer and keep the default folder `C:\xampp`.
3. Open **XAMPP Control Panel** (search "XAMPP" in the Start menu).

### Step 2 - Start Apache and MySQL
In the XAMPP Control Panel click **Start** next to **Apache** and next to **MySQL**.
Both names turn green when they are running.

### Step 3 - Copy the project into htdocs
Unzip the project and copy the whole **`online-exam-system`** folder to:

```
C:\xampp\htdocs\online-exam-system
```

Inside it you must see `login.php`, `database.sql`, the `admin` folder, and so on.
The folder name matters: the website address is built from it.

### Step 4 - Open phpMyAdmin
Open <http://localhost/phpmyadmin> in your browser (or click **Admin** next to MySQL in XAMPP).

### Step 5 - Import the database
1. Click the **Import** tab at the top.
2. Click **Choose file** and select `C:\xampp\htdocs\online-exam-system\database.sql`.
3. Scroll down and click **Import** (or **Go**).

The file creates the database `online_exam_system`, all five tables and some sample exams.
You do not need to create the database by hand.

> Importing the file again deletes all old data and starts fresh.

### Step 6 - Check the database connection
Open `config/database.php`. The XAMPP defaults already work:

```php
$db_host = 'localhost';
$db_name = 'online_exam_system';
$db_user = 'root';
$db_pass = '';        // XAMPP's MySQL has no password by default
```

Change `$db_pass` only if you set a password for MySQL root.
`BASE_URL` is `/online-exam-system`; change it only if you rename the folder.

The same file sets the time zone (`date_default_timezone_set('UTC')`). Change it to your own zone,
for example `'Africa/Cairo'`, if you want dates and times to match your local clock.

### Step 7 - Create the first admin account
There is no fixed admin password in the project. You create the admin yourself with a script
that can only be run from the command line (it refuses to run from the browser).

1. In the XAMPP Control Panel click the **Shell** button on the right.
2. Type these commands, pressing Enter after each:

```
cd C:\xampp\htdocs\online-exam-system
php create_admin.php
```

3. Answer the three questions (name, email, password of at least 8 characters).

If the Shell button is not available, open **Command Prompt** and run:

```
C:\xampp\php\php.exe C:\xampp\htdocs\online-exam-system\create_admin.php
```

*Alternative without the command line:* register a normal student account on the website, then open phpMyAdmin,
choose the `online_exam_system` database, click **SQL** and run
`UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';`

### Step 8 - Open the project
Go to **<http://localhost/online-exam-system/>** in your browser.
You will see the login page. An internet connection is needed because Bootstrap and the fonts load from a CDN.

### Step 9 - Test the Admin and Student sides
See the checklist in section 5 below.

---

## 2. What the system does

**Students**
- Register and log in (new accounts are always students).
- See published exams with title, description, number of questions and duration.
- Start an exam (once per exam), answer with radio buttons, use the numbered question panel to jump around.
- Watch a countdown timer; the exam is submitted automatically at zero.
- See the result: total, correct, incorrect, score, percentage and status.
- Review all past results.

**Admins**
- Dashboard with four statistics: students, exams, questions, attempts.
- Create, edit, delete, publish and unpublish exams.
- Add, edit and delete multiple-choice questions for any exam.
- View every student attempt, with an exam filter and the average percentage.

The sample data contains three exams. **"Timer Test (1 minute)"** is handy for demonstrating the automatic submission.

---

## 3. How it works

### Architecture
Every page is a normal PHP file. A page does three things in order:

1. `require_once includes/auth.php` - starts the session, connects to MySQL, checks the user's role.
2. Handles the submitted form (POST) or loads data (GET) with PDO prepared statements.
3. Prints HTML using `includes/header.php` and `includes/footer.php`.

State-changing actions (start exam, submit, delete, publish) use POST forms. After a POST the page redirects, so refreshing does not repeat the action.

### Database relationships
```
users 1 ──< attempts >── 1 exams 1 ──< questions
                │                          │
                └──< attempt_answers >─────┘
```
- `questions.exam_id` references `exams.id`.
- `attempts.student_id` references `users.id`, and `attempts.exam_id` references `exams.id`.
- `attempt_answers.attempt_id` references `attempts.id`, and `attempt_answers.question_id` references `questions.id`.
- All foreign keys use `ON DELETE CASCADE`: deleting an exam also deletes its questions and attempts.
- `attempts` has a UNIQUE key on `(student_id, exam_id)`, which enforces one attempt per student per exam even if the Start button is double-clicked.

### The timer
- When a student starts an exam, PHP saves `started_at` in the `attempts` table.
- On every page load PHP calculates `seconds left = started_at + duration - now` and prints it in `data-remaining`.
- `assets/js/exam.js` shows the countdown with `setInterval()`. Refreshing the page recalculates from the saved start time, so the timer never resets.
- At zero, JavaScript submits the form automatically.
- **PHP checks the time again** in `student/submit_exam.php`. A submission that arrives more than 30 seconds after the deadline (`GRACE_SECONDS` in `includes/functions.php`) is saved with no answers counted. If the student never submits and returns after the deadline, the attempt is closed with no answers.
- If a student closes the browser and never comes back, the attempt is closed automatically (score 0, status "Auto-submitted") the next time any dashboard or the admin results page is opened after the deadline. This is done by `close_expired_attempts()` in `includes/functions.php`.

### Scoring
- The correct answers are never sent to the browser: the exam page does not even select the `correct_option` column.
- `finish_attempt()` in `includes/functions.php` reads the correct answers from the database, compares them with the submitted answers, and saves the score. Scores or other values sent by the browser are ignored.
- Closing an attempt uses `UPDATE ... WHERE status = 'in_progress'` inside a transaction, so an exam cannot be submitted twice.
- Unanswered questions count as incorrect. The result page does not show the correct answers.

---

## 4. Project structure

```
online-exam-system/
├── admin/
│   ├── index.php          opening /admin/ goes to the dashboard
│   ├── dashboard.php      statistics + latest attempts
│   ├── exams.php          list, publish/unpublish, delete
│   ├── exam_form.php      create and edit an exam
│   ├── questions.php      add, edit, delete questions
│   └── results.php        all student attempts
├── student/
│   ├── index.php          opening /student/ goes to the dashboard
│   ├── dashboard.php      available exams + recent results
│   ├── take_exam.php      starts the exam and shows the exam page
│   ├── submit_exam.php    checks time, saves answers, calculates the score
│   ├── result.php         one result
│   └── history.php        all results of the student
├── config/
│   ├── database.php       PDO connection, BASE_URL, time zone, friendly error page
│   └── .htaccess          blocks direct browser access to this folder
├── includes/
│   ├── .htaccess          blocks direct browser access to this folder
│   ├── auth.php           session start + login and role checks
│   ├── functions.php      helpers (escaping, flash messages, scoring, closing expired attempts)
│   ├── header.php         <head> + navigation bar
│   └── footer.php         closing tags + scripts
├── assets/
│   ├── css/style.css      custom styles
│   └── js/
│       ├── main.js        "Are you sure?" confirmation for forms
│       └── exam.js        timer, question panel, submit confirmation
├── index.php              sends visitors to login or their dashboard
├── login.php, register.php, logout.php
├── create_admin.php       command-line script for the first admin
├── database.sql           tables + sample data
└── README.md
```

---

## 5. Testing checklist

**Authentication**
- [ ] Registering with a password shorter than 6 characters shows an error.
- [ ] Registering with two different passwords shows an error.
- [ ] Registering the same email twice shows an error.
- [ ] A new account can log in and lands on the student dashboard.
- [ ] A wrong password shows "Incorrect email or password."
- [ ] The admin account lands on the admin dashboard.
- [ ] While logged in as a student, opening `/admin/dashboard.php` sends you back to the student dashboard.
- [ ] After logging out, opening a dashboard URL sends you to the login page.
- [ ] Opening `http://localhost/online-exam-system/admin/` or `/student/` never shows a file list: you land on the login page or your dashboard.
- [ ] Opening `http://localhost/online-exam-system/includes/header.php` or `config/database.php` shows "Forbidden".

**Admin**
- [ ] The dashboard shows the four statistic cards.
- [ ] Create an exam: the form asks for a title and a duration from 1 to 600 minutes.
- [ ] Add questions; edit one; delete one.
- [ ] An exam with no questions cannot be published.
- [ ] Unpublish an exam: it disappears from the student dashboard.
- [ ] Delete an exam: a confirmation appears and its questions are removed.

**Student**
- [ ] Only published exams appear on the dashboard.
- [ ] Clicking **Start Exam** asks for confirmation, then opens the exam.
- [ ] The timer counts down; refresh the page and it continues (it does not reset).
- [ ] Clicking a number in the question panel scrolls to that question; answered numbers turn dark blue.
- [ ] Answers can be changed before submitting.
- [ ] **Submit Exam** asks for confirmation (and warns about unanswered questions).
- [ ] The result page shows total, correct, incorrect, score and percentage.
- [ ] The same exam cannot be started again; the dashboard shows **View Result** instead.
- [ ] Take **Timer Test (1 minute)** and wait: the exam submits itself at 00:00 and the result says it was closed automatically.
- [ ] Start **Timer Test**, close the browser tab, wait two minutes, then open **Student Results** as admin: the attempt shows "Auto-submitted" with a score of 0.
- [ ] Right-click the exam page, choose *View page source*: the correct answers are not there.
- [ ] **My Results** lists every finished exam.

**Admin results**
- [ ] **Student Results** shows the student, exam, score, percentage, status and date.
- [ ] The exam filter works.

---

## 6. Troubleshooting

| Problem | What to do |
|---|---|
| Apache will not start | Port 80 is probably used by another program (Skype, IIS). Close it, or in XAMPP click Config > Apache (httpd.conf) and change `Listen 80` to `Listen 8080`, then open `http://localhost:8080/online-exam-system/`. |
| MySQL will not start | Another MySQL service is running. Stop it in Windows Services, or change the port in XAMPP. |
| "Database connection failed" | Check that MySQL is green in XAMPP, that you imported `database.sql`, and that `config/database.php` matches your MySQL user and password. |
| 404 Not Found | The folder must be exactly `C:\xampp\htdocs\online-exam-system`, not a folder inside another folder. |
| Page looks unstyled | Bootstrap loads from the internet. Check your connection. |
| Links go to the wrong place | `BASE_URL` in `config/database.php` must match the folder name. |
| Times are shifted by some hours | Change `date_default_timezone_set('UTC')` in `config/database.php` to your time zone. |
| "Something went wrong" page | An unexpected error was caught. The technical details are in `C:\xampp\apache\logs\error.log`. |
| `create_admin.php` says "command line only" | Run it from the XAMPP Shell or Command Prompt, not from the browser. |

---

## 7. Security notes and limits

- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- Every query uses PDO prepared statements; every printed value goes through `htmlspecialchars()` (the `e()` helper).
- Pages check the session and role; students can only open their own results.
- The session cookie is `HttpOnly` and `SameSite=Lax`, and the session id is renewed at login.
- `config/` and `includes/` contain a `.htaccess` file (`Require all denied`) so the browser cannot open them directly. XAMPP's Apache reads `.htaccess` files by default.
- Unexpected errors show a short "Something went wrong" page; the technical details go to Apache's error log.
- Answers selected but not yet submitted are kept only in the browser. Most browsers restore them after a refresh, but this is not guaranteed. The timer is always restored correctly.
- Possible improvements for later: CSRF tokens on forms, password reset, pagination of long tables, correct-answer review after submission.
