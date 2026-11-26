# University ERP Course Registration - Assignment Deliverable

## 1. Submission Checklist

| Requirement | Project evidence |
|---|---|
| Source code and setup README | `application/`, `database/schema.sql`, and `readme.rst` |
| SQL schema and sample records | `database/schema.sql` |
| ER diagram and relationships | Section 1 below |
| Business assumptions and policy questions | Sections 6  |

The implementation uses PHP, CodeIgniter 3, MySQL, and Apache/XAMPP.


## 1. ER Diagram and Relationships

```
erDiagram
    DEPARTMENTS ||--o{ PROGRAMMES : contains
    DEPARTMENTS ||--o{ USERS : assigns
    DEPARTMENTS ||--o{ STUDENTS : belongs_to

    USERS ||--o| STUDENTS : linked_to
    PROGRAMMES ||--o{ CURRICULA : has
    CURRICULA ||--o{ SEMESTERS : contains
    CURRICULA ||--o{ CURRICULUM_COURSES : maps
    SEMESTERS ||--o{ CURRICULUM_COURSES : includes
    COURSES ||--o{ CURRICULUM_COURSES : mapped_as

    COURSES ||--o{ COURSE_PREREQUISITES : requires
    COURSES ||--o{ COURSE_OFFERINGS : offered_as
    CURRICULA ||--o{ COURSE_OFFERINGS : uses
    SEMESTERS ||--o{ COURSE_OFFERINGS : in
    ACADEMIC_SESSIONS ||--o{ COURSE_OFFERINGS : opens

    STUDENTS ||--o{ COURSE_HISTORY : has
    COURSES ||--o{ COURSE_HISTORY : referenced_by
    ACADEMIC_SESSIONS ||--o{ COURSE_HISTORY : belongs_to
    SEMESTERS ||--o{ COURSE_HISTORY : belongs_to

    STUDENTS ||--o{ REGISTRATIONS : submits
    COURSE_OFFERINGS ||--o{ REGISTRATIONS : receives
    USERS o|--o{ REGISTRATIONS : reviews
    REGISTRATIONS ||--o{ REGISTRATION_REQUESTS : has
    COURSE_OFFERINGS o|--o{ REGISTRATION_REQUESTS : target
    USERS o|--o{ REGISTRATION_REQUESTS : reviews
    REGISTRATIONS ||--o{ REGISTRATION_AUDIT : traced_by
    USERS o|--o{ REGISTRATION_AUDIT : acted_by
```

Key relationships:

- A department has programmes, approver/student users, and students.
- A student is linked to exactly one user and one curriculum, but belongs to
  a department and programme.
- A curriculum has semesters and maps courses to specific semesters.
- An offering belongs to a curriculum, session, semester, and course.
- A student has zero or more registrations and course-history records.
- A pending/approved registration reserves capacity.
- Change and withdrawal requests belong to an existing registration.
- Audit entries preserve the actor and old/new status of each decision.
- Foreign keys restrict invalid or orphaned academic and registration records.

## 2. Setup

1. Start Apache and MySQL in XAMPP.
2. Import `database/schema.sql` into MySQL.
3. Confirm `university_erp` exists in `application/config/database.php`.
4. Open `http://localhost/university_erp/index.php`.
5. Use one of the demo accounts listed in `readme.rst`.

The schema creates 15 tables, academic structure seed data, sample courses,
three course offerings, and demo users.


## 3. Business Assumptions

The implementation uses these documented assumptions:

1. `ACTIVE` is the only academic status that permits registration.
2. Pending registrations reserve seats, while rejected or withdrawn
   registrations do not.
3. Only one pending or approved registration is allowed for the same course
   in the same session and semester, even across sections.
4. A passed course is not repeatable unless its curriculum mapping enables
   retakes.
5. Failed, incomplete, and withdrawn course-history outcomes allow a repeat
   attempt.
6. Prerequisites are satisfied only by a `PASSED` course-history record.
7. An approver may act only on students from its configured department.
8. An administrator may view and process all departments.
9. Changes must remain in the original session and semester.
10. Withdrawal/change targets do not reserve a seat until approval.
11. Registration and change decisions require an audit entry.
12. Rejection of a registration or request requires remarks.
13. Fees, timetable, attendance, examination, and results modules are outside
    this module.




### 4 Student registration demonstration

1. Login as an active student.
2. Open the registration dashboard.

### 5 Approval demonstration

1. Login as the department approver.
2. Open Approvals and review the department's pending registrations.
3. Reject one with remarks and approve another.

### 6 Change/withdrawal demonstration

1. As a student, submit a withdrawal or change request before the deadline.
2. Login as an approver and approve or reject it.
