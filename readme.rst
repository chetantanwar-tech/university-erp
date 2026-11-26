###############################################
University ERP - Course Registration Assignment
###############################################

This CodeIgniter 3 application implements the student course registration and
department approval workflow. It includes curriculum and offering setup,
server-side eligibility checks, student change/withdrawal requests, an audit
trail, and filtered registration reports.

For the complete assignment submission:

- ``ASSIGNMENT_DELIVERABLE.md`` contains the submission checklist, ER
  relationships, test-case results, business assumptions.
- ``database/schema.sql`` contains the database schema and sample records.

************
Installation
************

1. Create/import the schema and sample data from ``database/schema.sql``.
   In XAMPP, create/select the ``university_erp`` database in phpMyAdmin and
   import that file.
2. Update ``application/config/database.php`` if your MySQL hostname,
   username, password, or database name differs from the local defaults.
3. Open ``http://localhost/university_erp/index.php``.

The schema includes demo accounts for local evaluation:

- Administrator: ``admin`` / ``Admin@123``
- Department approver: ``hod.cse`` / ``Hod@123``
- Student: ``student1`` / ``Student@123``

These are development features only. Replace or remove them before deploying
outside a local assignment environment. New student and approver accounts can
be created from Academic Setup.

************************
Workflow and policy rules
************************

- Only students whose academic status is ``ACTIVE`` may submit registrations.
  Inactive, suspended, graduated, and withdrawn students can sign in but cannot
  register.
- A student's programme, department, batch, curriculum, semester, and course
  offering must match. A course must be active and mapped to the approved
  curriculum.
- Offerings are selectable only while their status is ``OPEN`` and the current
  time is within the configured registration window. Requests outside the
  window are rejected by the server.
- Prerequisites require a ``PASSED`` course-history record. A previously passed
  course cannot be repeated unless its curriculum mapping explicitly permits
  retakes. Failed, incomplete, or withdrawn courses may be repeated.
- A student may hold only one pending or approved registration for the same
  course in a session and semester, even across different sections. Rejected
  or withdrawn records do not block a later submission; re-submitting to the
  same offering reuses the registration record and preserves its audit trail.
- Pending registrations reserve seats. Registration submission and capacity
  checks run in database transactions; a unique student/offering key prevents
  duplicate records.
- The elective group mapping controls the maximum number of selected courses
  in that group. Admins can also configure whether passed courses may be
  retaken.
- Students may request a change or withdrawal up to the original offering's
  change deadline. The change is not effective until an approver decides it.
  A change must be to a different eligible course in the same session and
  semester. The target seat is checked again on approval; a request does not
  reserve it.
- Approvers are limited to students in their own department. Rejection requires
  remarks, and registration/request decisions are recorded in the audit table.

**************************
Integration boundaries
**************************

Fees, timetable, attendance, and examination functions are out of scope.
Those modules should consume approved registrations rather than pending
requests: fee assessment can use approved credits, timetable validation can
check approved course/section combinations, attendance can derive class rolls
from approved registrations, and exam eligibility can use the registration
record together with attendance and academic-result rules. Prior results used
for prerequisite checks should be synchronized into ``course_history`` by the
academic-results module. The registration audit history provides a traceable
source for downstream synchronization.



*******************
Server Requirements
*******************

PHP version 5.6 or newer is recommended.

It should work on 5.3.7 as well, but we strongly advise you NOT to run
such old versions of PHP, because of potential security and performance
issues, as well as missing features.

************
Installation
************

Please see the `installation section <https://codeigniter.com/userguide3/installation/index.html>`_
of the CodeIgniter User Guide.

