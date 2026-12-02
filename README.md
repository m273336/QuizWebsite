# MID Quiz

## Project Purpose

MID Quiz is a web application designed to help teachers create classroom quizzes and allow students to complete quizzes online. The application provides a simple platform for creating multiple-choice quizzes, automatically grading student submissions, and reviewing previous quiz results.

The goal of MID Quiz is to reduce the amount of time teachers spend creating and grading quizzes while providing students with an easy way to complete assignments and track their performance.

## Development Team

- Sean Avilucea
- Yotsakhon Buran
- Tommy Kim

## Main Features

### Teacher Features

- Create and publish multiple-choice quizzes.
- Add questions, answer choices, and correct answers.
- Preview previously created quizzes.
- Search for registered students.

### Student Features

- View available quizzes.
- Complete multiple-choice quizzes.
- Receive automatically calculated grades.
- View previous quiz results and performance summaries.

### Administrator Features

- View registered user accounts.
- Search accounts by name, username, or email.
- Change user roles.
- Disable and re-enable accounts.

### General Features

- Public welcome and about pages.
- Account registration, login, and logout.
- Password hashing.
- PHP session-based authentication.
- Dynamic webpage updates using Ajax.
- Persistent server-side data storage.

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML | Webpage structure and forms |
| CSS | Website styling and layout |
| JavaScript | Dynamic forms, Ajax requests, and webpage updates |
| PHP | Authentication, validation, grading, and server-side processing |
| JSON | Structured quiz and submission storage |
| Text files | Persistent account and application data storage |
| Git and GitHub | Version control and team collaboration |

## Setup and Access Instructions

### Requirements

- PHP 8.1 or newer
- A web browser
- Git
- A PHP-compatible web server
- Read and write permissions for the application data files

### Local Setup

1. Clone the GitHub repository.

```bash
git clone https://github.com/m273336/QuizWebsite.git
```

2. Enter the project directory.

```bash
cd QuizWebsite
```

3. Ensure the private storage directory is located alongside the QuizWebsite directory.

```text
project/
├── QuizWebsite/
└── quizwebsite-private/
    ├── config.php
    ├── storage.php
    ├── quizzes.txt
    └── submissions.txt
```

The private directory must contain the storage configuration and helper functions required by the PHP backend. It must be configured before running the application.

4. Start the PHP development server from inside the QuizWebsite directory.

```bash
php -S localhost:8000
```

5. Open the following address in a web browser.

```text
http://localhost:8000
```

PHP files must be accessed through a PHP-compatible web server rather than opened directly from the file system.

### Account Access

Visitors can create a student account through the registration page. Teacher registration requires a teacher verification key.

After logging in, users are directed to the dashboard associated with their account role.

Administrator accounts are provisioned separately and cannot be created through public registration.

Instructor test account credentials are provided separately through the submission channel.

### Hosted Application

Hosted URL: https://midn.cs.usna.edu/~m270288/QuizWebsite/

GitHub Repository: https://github.com/m273336/QuizWebsite

## Code Organization

### Public Pages

| File | Purpose |
|---|---|
| index.html | Introduces MID Quiz and its features |
| about.html | Provides project and team information |
| login.html | Displays the login form |
| register.html | Displays the account registration form |

### Teacher Pages

| File | Purpose |
|---|---|
| teacher_home.html | Teacher dashboard and quiz listings |
| create-quiz.html | Interface for creating quizzes |
| teacher-preview.php | Read-only preview of a quiz |
| student_list.html | Student directory and search interface |

### Student Pages

| File | Purpose |
|---|---|
| student-dashboard.html | Displays available and completed quizzes |
| quiz.html | Allows students to complete quizzes |
| quiz_result.html | Displays quiz scores and performance information |

### Administrator Pages

| File | Purpose |
|---|---|
| admin_dashboard.php | Administrator dashboard |
| admin-users.php | Account search, role management, and account status management |

### Backend Files

| File | Purpose |
|---|---|
| registration_submit.php | Validates and saves new accounts |
| login-process.php | Verifies credentials and creates login sessions |
| logout.php | Destroys the current login session |
| create-quiz-process.php | Validates and saves new quizzes |
| get-quizzes.php | Retrieves available quizzes and individual quiz questions |
| submit-quiz.php | Processes quiz submissions and saves grades |
| get-results.php | Retrieves saved student quiz results |
| get-students.php | Searches and retrieves student accounts |

### Shared Files

| File | Purpose |
|---|---|
| auth.php | Shared authentication, session, permission, and CSRF functions |
| csrf-token.php | Provides CSRF security tokens |
| quiz-grading.php | Calculates quiz scores |
| style.css | Provides consistent website styling |
| storage.php | Provides shared quiz and submission storage functions |
| config.php | Defines private storage configuration |

## Application Architecture

MID Quiz uses a three-layer web application architecture.

1. The frontend consists of HTML, CSS, and JavaScript. It displays webpages, collects user input, and communicates with the backend.
2. The backend consists of PHP files that process requests, validate input, check permissions, calculate grades, and retrieve or save information.
3. The storage layer consists of structured text files that preserve application records between visits.

For example, when a teacher creates a quiz, the HTML form sends a POST request to create-quiz-process.php. PHP validates the submitted information and saves the quiz through the shared storage functions. When a student loads available quizzes, JavaScript sends an Ajax request to get-quizzes.php, which retrieves saved quizzes and returns JSON data.

## Data Format

MID Quiz uses server-side file storage instead of a traditional SQL database.

### user_database.txt

User account information is stored in a tab-separated text file.

| Field | Description |
|---|---|
| Name | User's full name |
| Username | Unique account identifier |
| Email | User's email address |
| PasswordHash | Hashed account password |
| Role | Student, teacher, or administrator |
| Status | Active or disabled |

Passwords are hashed using PHP's password_hash() function and verified using password_verify().

### quizzes.txt

Quiz records use JSON-formatted data.

Each quiz contains the following fields:

| Field | Description |
|---|---|
| id | Unique quiz identifier |
| title | Quiz title |
| description | Quiz description |
| created_by | Username of the teacher who created the quiz |
| created_at | Creation date and time |
| questions | Collection of quiz questions |
| text | Question text |
| choices | Multiple-choice answer options |
| correct | Correct answer |

Example quiz record:

```json
{
  "id": "example-quiz-001",
  "title": "Web Development Quiz",
  "description": "Basic web development concepts",
  "created_by": "teacher1",
  "created_at": "2026-12-01T12:00:00-05:00",
  "questions": [
    {
      "text": "Which language handles server-side processing?",
      "choices": {
        "A": "HTML",
        "B": "CSS",
        "C": "PHP",
        "D": "None of the above"
      },
      "correct": "C"
    }
  ]
}
```

Correct answers are stored on the server and are excluded from the quiz data returned to students.

### submissions.txt

Student quiz results use JSON-formatted data.

| Field | Description |
|---|---|
| quiz_id | Identifier of the completed quiz |
| quiz_title | Title of the completed quiz |
| student_id | Username of the student |
| correct | Number of correct answers |
| incorrect | Number of incorrect answers |
| total | Total number of questions |
| percentage | Calculated percentage score |
| submitted_at | Submission date and time |

Example submission record:

```json
{
  "quiz_id": "example-quiz-001",
  "quiz_title": "Web Development Quiz",
  "student_id": "student1",
  "correct": 1,
  "incorrect": 0,
  "total": 1,
  "percentage": 100,
  "submitted_at": "2026-12-01T12:30:00-05:00"
}
```

### Test Accounts

Student Account #1: 
Username: tommy
Password: Password123

Student Account #2:
Username: sean
Password: Password123

Teacher Account:
Username: burke
Password: Password123

Admin Account:
Username: admin
Password: adminSI350

## Known Limitations

- The application uses file-based storage rather than a relational database, which limits scalability.
- Quizzes currently support multiple-choice questions only.
- Students can submit multiple attempts for the same quiz. The most recent attempt is displayed in their results.
- Teachers cannot currently view a complete gradebook of student quiz results.
- Existing login sessions do not consistently recheck whether an account has been disabled.
- Registration does not currently require password confirmation.

## Sources and AI Disclosure

AI was used to assist with portions of the application with a heavy emphasis on the backend. The frontend was written by ourselves so the websites looks as we intended. However, the backend was developed with the assistance of AI. It wrote much of the php files and php functions that handled how each file shared information with each other.

We made sure to understand what was written before merging into the main branch. AI-assisted code is identified in source comments where applicable. Project AI conversations and additional source citations are provided separately with the final submission.

Individual contributions are documented through GitHub commit history, pull requests, and the team's contribution records.