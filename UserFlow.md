# School Management System — User Flows

This document details the complete end-to-end user workflows, decision trees, and interaction lifecycles implemented in the **School Management System** (PHP 8+ · PDO/MySQL · Bootstrap 5).

---

## 1. Authentication & Session Flow

```mermaid
flowchart TD
    Start([Open Application index.php]) --> AuthCheck{Active PHP $_SESSION?}
    AuthCheck -- Yes --> LoadDash[Redirect to dashboard.php]
    AuthCheck -- No --> ShowLogin[Display Login Card]
    ShowLogin --> SubmitCreds[Enter Username & Password + CSRF Token]
    SubmitCreds --> Validate{password_verify Valid?}
    Validate -- No --> ShowError[Display Alert: Invalid username or password]
    ShowError --> ShowLogin
    Validate -- Yes --> SaveSession[Regenerate Session ID & Store user_id, username, role]
    SaveSession --> LoadDash
    LoadDash --> ProtectedPage[Access Protected Module]
    ProtectedPage --> AuthGuard[includes/auth_check.php & require_admin check]
    LoadDash --> LogoutAction{Click Logout?}
    LogoutAction -- Yes --> ClearSession[Clear $_SESSION, Destroy Cookie via logout.php]
    ClearSession --> ShowLoggedOut[Redirect to index.php?logged_out=1]
```

### Steps:
1. User opens `index.php`. If already authenticated (`$_SESSION['user_id']`), redirects immediately to `dashboard.php`.
2. Unauthenticated users see the centered login card with demo credentials (`admin` / `admin123` for full Admin access, `teacher1` / `admin123` for Teacher access).
3. On POST submit, PHP validates the CSRF token and verifies credentials against the `users` table using `password_verify()`.
4. On success, PHP regenerates the session ID, stores `user_id`, `username`, and `role` in `$_SESSION`, and redirects to `dashboard.php`.
5. Every protected page executes `includes/auth_check.php` (and `require_admin()` for Classes, Teachers, and Students).
6. Clicking **Logout** calls `logout.php`, clears `$_SESSION`, expires the session cookie, and redirects to `index.php?logged_out=1`.

---

## 2. Admin Dashboard & Metrics Flow

```mermaid
flowchart TD
    EnterDash[Enter dashboard.php] --> QueryDB[Execute Aggregate MySQL Queries via PDO]
    QueryDB --> RenderMetrics[Render 4 KPI Cards]
    RenderMetrics --> Stat1[Active Students Count]
    RenderMetrics --> Stat2[Teaching Faculty Count]
    RenderMetrics --> Stat3[Classes / Grades Count]
    RenderMetrics --> Stat4[Today's Attendance %]
    RenderMetrics --> RenderRecent[Populate Recent Student Enrollments Table]
    RenderMetrics --> RenderByClass[Populate Enrollment by Class with Capacity Badges]
    RenderRecent --> QuickActions[Render Role-Aware Quick Actions]
```

### Metrics Calculated:
* **Active Students**: Count of students with `status = 'active'`.
* **Teaching Faculty**: Total registered teachers in `teachers`.
* **Classes / Grades**: Total configured classes and sections in `classes`.
* **Today's Attendance %**: `(Present + Late) / Total Recorded Today * 100` (displays `N/A` if none recorded today).

---

## 3. Student Registration & Code Generation Flow

```mermaid
flowchart TD
    StudentsTab[Open modules/students/index.php] --> ClickAdd[Click 'Add Student' -> create.php]
    ClickAdd --> FillForm[Fill First Name, Last Name, DOB, Gender, Select Class]
    FillForm --> SubmitForm[Submit POST + CSRF Token]
    SubmitForm --> ValidateForm{Client & Server Validation + Class Capacity OK?}
    ValidateForm -- No --> ShowValidation[Show Flash / Field Validation Error]
    ValidateForm -- Yes --> GenCode[Auto-generate Unique Code: STD-YYYY-NNN]
    GenCode --> CommitDB[INSERT Record into students Table]
    CommitDB --> RefreshList[Redirect to Student Roster & Update Dashboard]
```

### Key Business Rules:
* Every student receives an auto-generated unique identifier in format `STD-YYYY-NNN` (e.g. `STD-2026-001`).
* Student must be assigned to an active class with available capacity (`enrolled < capacity`).
* Deactivating a student (`modules/students/delete.php`) performs a **soft delete** (`status = 'inactive'`) so historical attendance and grade records are preserved; admins can reactivate them if the class has available capacity.

---

## 4. Teaching Faculty Flow

```mermaid
flowchart TD
    TeacherTab[Open modules/teachers/index.php] --> ClickAddTeacher[Click 'Add Teacher' -> manage.php]
    ClickAddTeacher --> FillTeacher[Enter Name, Email, Phone, Specialty + Optional Login]
    FillTeacher --> SaveTeacher[Submit POST + CSRF Token]
    SaveTeacher --> ValidT{Valid Email, Specialty & Optional Credentials?}
    ValidT -- No --> ShowTErrors[Display Validation Flash Messages]
    ValidT -- Yes --> CommitTeacher[Transaction: Upsert users + teachers Tables]
    CommitTeacher --> RefreshTTable[Redirect to Faculty Roster Table]
```

---

## 5. Classes & Sections Setup Flow

```mermaid
flowchart TD
    ClassesTab[Open modules/classes/index.php] --> ViewCapacity[Inspect Classes & Enrollment Utilization]
    ViewCapacity --> AddClass[Fill Add/Edit Class Form]
    AddClass --> InputClass[Input Class Name, Section, Room, Capacity, Subjects]
    InputClass --> SaveClass[Save to classes Table via PDO]
    SaveClass --> CheckCapacity[Track Active Enrolled Count vs Capacity]
    CheckCapacity --> DisplayBadge[Display Green Available / Red Full Capacity Badge]
```

### Safety Rule:
* A class cannot be deleted while students are assigned to it (`ON DELETE RESTRICT`); the system displays a clear error alert.

---

## 6. Daily Batch Attendance Flow

```mermaid
flowchart TD
    AttendanceTab[Open modules/attendance/mark.php] --> SelectClassDate[Select Target Class & Date]
    SelectClassDate --> ClickLoad[Click 'Load roster']
    ClickLoad --> FetchStudents[Query Active Enrolled Students + Existing Attendance]
    FetchStudents --> RenderToggles[Render Roster with Present / Late / Absent Radio Buttons]
    RenderToggles --> Shortcut{Use 'Mark All Present' or 'All Absent'?}
    Shortcut -- Yes --> SetAll[Set All Radios & Update Live Counters]
    Shortcut -- No --> ManualToggle[Toggle Individual Statuses]
    SetAll --> LiveSummary[Live Counter Badges: Present, Late, Absent]
    ManualToggle --> LiveSummary
    LiveSummary --> ClickBatchSave[Click 'Save attendance']
    ClickBatchSave --> UpsertDB[Batch INSERT ... ON DUPLICATE KEY UPDATE on student_id, date]
    UpsertDB --> RecalcRate[Reflect Immediately in Dashboard & Attendance Report]
```

* Monthly per-student and daily attendance summaries are viewed in `modules/attendance/report.php`.

---

## 7. Assessment Scoring & Grade Calculation Flow

```mermaid
flowchart TD
    GradesTab[Open modules/grades/enter.php] --> SelectTarget[Select Class, Term & Subject]
    SelectTarget --> LoadRoster[Load Active Class Roster & Existing Scores]
    LoadRoster --> InputScore[Enter Numerical Scores 0 - 100 with Live Grade Preview]
    InputScore --> SaveScore[Submit Batch POST + CSRF Token]
    SaveScore --> CalcLetter{Compute Letter Grade}
    CalcLetter -- 90 to 100 --> GradeA[Grade A - Excellent]
    CalcLetter -- 80 to 89.9 --> GradeB[Grade B - Good]
    CalcLetter -- 70 to 79.9 --> GradeC[Grade C - Satisfactory]
    CalcLetter -- 60 to 69.9 --> GradeD[Grade D - Needs Support]
    CalcLetter -- Below 60 --> GradeF[Grade F - Academic Warning]
    CalcLetter --> SaveDB[Batch INSERT ... ON DUPLICATE KEY UPDATE in grades Table]
```

* Supported academic terms: **Term 1**, **Term 2**, **Final Term**.

---

## 8. Official Student Report Card & Print Flow

```mermaid
flowchart TD
    ReportCardTab[Open modules/grades/report_card.php] --> SelectStudentTerm[Select Student & Academic Term]
    SelectStudentTerm --> ClickGenerate[Click 'Generate']
    ClickGenerate --> AggregateScores[Query All Subject Scores for Selected Term]
    AggregateScores --> ComputeAvg[Calculate Overall Average & Letter Grade]
    ComputeAvg --> DetermineStanding{Average >= 60?}
    DetermineStanding -- Yes --> StandingGood[Status: Good Standing Promoted]
    DetermineStanding -- No --> StandingWarning[Status: Academic Warning]
    DetermineStanding --> RenderTranscript[Render Official Report Card with Signature Lines]
    RenderTranscript --> ClickPrint[Click 'Print']
    ClickPrint --> TriggerPrint[window.print - Clean Print Stylesheet Applied]
```
