# Test Plan
Project: Campus Food Surplus & Donation Tracker · Tester: D.DL.N. Dissanayaka (2022/ICTS/24)

## 1. Objectives
Show that the system meets the SRS functional and non-functional requirements, enforces the food-safety rules, never double-books a portion, and is easy to use.

## 2. Scope
In scope: registration/login, surplus board, live updates, reservation/cancellation, vendor dashboard, pickup verification, food-safety rules, security basics, responsiveness, usability.
Out of scope: load testing beyond ~50 users, payments, push/email (not built).

## 3. Approach (Agile)
Test at the end of every sprint: functional tests per feature (section 5), a regression pass before each release, then security, concurrency and usability tests in the final sprint.

| Level               | Method                                                      | Tool                              |
|---------------------|-------------------------------------------------------------|-----------------------------------|
| Unit/API            | Call each endpoint with valid and invalid input             | Browser DevTools, Postman or curl |
| Functional (system) | Execute test cases below end to end                         | Manual                            |
| Security            | Role, CSRF, SQL injection and XSS checks                    | Manual + DevTools                 |
| Concurrency         | Two simultaneous reservations for the last portion          | curl script                       |
| Compatibility       | Chrome, Firefox, Android Chrome (360 px), laptop (1366 px)  | Manual                            |
| Usability           | Task-based test + SUS questionnaire                         | 5 students + 2 vendors            |

## 4. Environment
XAMPP (Apache, PHP 8.x, MySQL 8), `sql/schema.sql` freshly imported before each cycle, demo accounts from the README.

## 5. Test cases
| ID  | Feature              | Steps                                         | Expected result                                                         |
|-----|----------------------|-----------------------------------------------|-------------------------------------------------------------------------|
| T01 | Register             | Valid name, email, 8+ char password           | Account created, logged in                                              |
| T02 | Register validation  | Short password / duplicate email              | Error message, no account                                               |
| T03 | Login role tabs      | Student logs in on Vendor tab                 | "Please use / not a vendor account" error                               |
| T04 | Login                | Wrong password                                | Generic error, no session                                               |
| T05 | Board                | Open board while logged out                   | Listings visible, allergens and countdown shown                         |
| T06 | Reserve (guest)      | Click Reserve while logged out                | Redirected to login                                                     |
| T07 | Reserve              | Student reserves                              | Allergen dialog, then code shown; portions reduced by the number chosen |
| T08 | Duplicate reserve    | Reserve same item twice                       | Directed to the reservation canceling option                                                |
| T09 | Vendor reserve       | Vendor clicks Reserve                         | Blocked with message                                                    |
| T10 | Last portion         | Reserve final portion                         | Listing disappears from board, status `claimed`                         |
| T11 | Cancel               | Cancel from My claims                         | Status cancelled, portion returned to board                             |
| T12 | Live update          | Vendor posts listing; student has board open  | Toast + new card within ~5 s (SSE)                                      |
| T13 | Background alert     | Same as T12 with tab in background            | Tab title shows `(1) ...`                                               |
| T14 | Polling fallback     | Block `stream.php`                            | Board still refreshes within 30 s                                       |
| T15 | FS-2                 | Eat-by 10 h after preparation                 | Rejected with message                                                   |
| T16 | FS-3                 | Pickup closes 30 min before eat-by            | Rejected with message                                                   |
| T17 | FS-4                 | Preparation time in the future                | Rejected                                                                |
| T18 | FS-5/FS-7            | Empty ingredients / safety box unticked       | Rejected                                                                |
| T19 | FS-6                 | Tick Milk + Eggs                              | Card shows "Contains: Milk, Eggs"; tampered allergen value ignored      |
| T20 | FS-9                 | Wait until pickup closes                      | Listing hidden; open reservation becomes `no_show`                      |
| T21 | Edit                 | Vendor edits listing and lowers portions      | portions_left recalculated, safety box must be re-ticked                |
| T22 | Ownership            | Vendor A posts edit for vendor B's listing id | Rejected / not found                                                    |
| T23 | Verify               | Vendor enters valid code                      | Reservation `collected`, timestamp set                                  |
| T24 | Verify reuse         | Enter same code again                         | "Invalid, already used or expired"                                      |
| T25 | Verify by non-poster | Vendor enters code for an admin's listing     | Reservation `collected`                                                 |
| T26 | Privacy              | Vendor opens reservations list                | First name and status only; no code shown                               |  
| T27 | Access control       | Student opens `dashboard.php`                 | Redirected to login                                                     |
| T28 | Responsive           | Board and dashboard at 360 px                 | No horizontal scroll, buttons tappable                                  |
| T29 | Logout               | Sign out then press Back                      | Protected pages require login                                           |


## 6. Usability evaluation
Participants: 5 students/staff + 2 vendors/event hosts. Each task is timed and scored pass/fail.

| Task                                              | User    | Target  |
|---------------------------------------------------|---------|---------|
| U1 Find food that contains no milk and reserve it | Student | < 90 s  |
| U2 Find your pickup code and location             | Student | < 30 s  |
| U3 Cancel a reservation                           | Student | < 45 s  |
| U4 Post a surplus listing with allergens          | Vendor  | < 3 min |
| U5 Verify a pickup with a code                    | Vendor  | < 30 s  |

Measures: task success rate (goal >= 90 %), time on task, errors, and the 10-question System Usability Scale (goal SUS >= 70). Record comments and fix the top three issues, then retest.

## 7. Entry / exit criteria
Entry: build deployed, schema imported, test data ready. Exit: all T01-T32 executed, no open Critical/High defects, at least 90 % of cases pass, usability goals met or issues documented.

## 8. Defect severity
Critical: data loss, double-booking, security bypass. High: core feature broken. Medium: wrong message or layout fault with a workaround. Low: cosmetic.

## 9. Test log template

| ID |Test case                                 |Expected result                                     |Result |
|----|------------------------------------------|----------------------------------------------------|-------|
| T1 | Register with valid details              | Account created and signed in	                     | Pass  |
| T2 | Short password or duplicate email	    | Error shown, no account	                         | Pass  |
| T3 | Reserve 3 portions	                    | Code issued, portions left drops by 3              | Pass  |
| T4 | Reserve more than available	            | Don’t allow increase the order more than available | Pass  |
| T5 | Reserve the same item twice	            | Directed to the reservation canceling option	     | Pass  |
| T6 | Cancel a 3-portion reservation           | 3 portions returned	                             | Pass  |
| T7 | Admin posts food; vendor verifies code   | Accepted, portions shown                           | Pass  |
| T8 | Enter a used code again                  | Rejected	                                         | Pass  |
| T9 | Eat-by time 11 hours after preparation   | Listing rejected                               	 | Pass  |
| T10| Pickup closes 10 minutes before eat-by	| Listing rejected	                                 | Pass  |
| T11| Student opens dashboard.php	            | Don’t show the dashboard page to user student	     | Pass  |
| T12| View at 360 px width	                    | No horizontal scrolling	                         | Pass  |
