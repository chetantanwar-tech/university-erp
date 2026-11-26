CREATE DATABASE IF NOT EXISTS university_erp
	CHARACTER SET utf8mb4
	COLLATE utf8mb4_unicode_ci;

USE university_erp;

CREATE TABLE IF NOT EXISTS departments (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	code VARCHAR(20) NOT NULL,
	name VARCHAR(120) NOT NULL,
	PRIMARY KEY (id),
	UNIQUE KEY uq_departments_code (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS programmes (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	department_id INT UNSIGNED NOT NULL,
	code VARCHAR(20) NOT NULL,
	name VARCHAR(150) NOT NULL,
	level ENUM('UG', 'PG', 'PHD') NOT NULL,
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	PRIMARY KEY (id),
	UNIQUE KEY uq_programmes_code (code),
	CONSTRAINT fk_programmes_department FOREIGN KEY (department_id)
		REFERENCES departments (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS academic_sessions (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	name VARCHAR(30) NOT NULL,
	start_date DATE NOT NULL,
	end_date DATE NOT NULL,
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	PRIMARY KEY (id),
	UNIQUE KEY uq_academic_sessions_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS curricula (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	programme_id INT UNSIGNED NOT NULL,
	batch_year SMALLINT UNSIGNED NOT NULL,
	regulation VARCHAR(40) NOT NULL,
	curriculum_type ENUM('NEP', 'NON_NEP') NOT NULL,
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	PRIMARY KEY (id),
	UNIQUE KEY uq_curriculum_programme_batch_regulation
		(programme_id, batch_year, regulation),
	CONSTRAINT fk_curricula_programme FOREIGN KEY (programme_id)
		REFERENCES programmes (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS semesters (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	curriculum_id INT UNSIGNED NOT NULL,
	semester_number TINYINT UNSIGNED NOT NULL,
	name VARCHAR(40) NOT NULL,
	PRIMARY KEY (id),
	UNIQUE KEY uq_semester_curriculum_number (curriculum_id, semester_number),
	CONSTRAINT fk_semesters_curriculum FOREIGN KEY (curriculum_id)
		REFERENCES curricula (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	code VARCHAR(30) NOT NULL,
	title VARCHAR(180) NOT NULL,
	category ENUM('THEORY', 'PRACTICAL', 'LABORATORY', 'PROJECT') NOT NULL,
	credits DECIMAL(4,1) NOT NULL,
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	PRIMARY KEY (id),
	UNIQUE KEY uq_courses_code (code),
	CONSTRAINT chk_courses_credits CHECK (credits > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS curriculum_courses (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	curriculum_id INT UNSIGNED NOT NULL,
	semester_id INT UNSIGNED NOT NULL,
	course_id INT UNSIGNED NOT NULL,
	course_type ENUM('CORE', 'ELECTIVE', 'OPEN_ELECTIVE', 'ADDITIONAL') NOT NULL,
	elective_group VARCHAR(60) DEFAULT NULL,
	max_group_selections TINYINT UNSIGNED NOT NULL DEFAULT 1,
	allow_retake TINYINT(1) NOT NULL DEFAULT 0,
	PRIMARY KEY (id),
	UNIQUE KEY uq_curriculum_semester_course (curriculum_id, semester_id, course_id),
	KEY idx_curriculum_course_group (curriculum_id, semester_id, elective_group),
	CONSTRAINT fk_curriculum_courses_curriculum FOREIGN KEY (curriculum_id)
		REFERENCES curricula (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_curriculum_courses_semester FOREIGN KEY (semester_id)
		REFERENCES semesters (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_curriculum_courses_course FOREIGN KEY (course_id)
		REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_prerequisites (
	course_id INT UNSIGNED NOT NULL,
	prerequisite_course_id INT UNSIGNED NOT NULL,
	PRIMARY KEY (course_id, prerequisite_course_id),
	CONSTRAINT fk_prerequisites_course FOREIGN KEY (course_id)
		REFERENCES courses (id) ON UPDATE CASCADE ON DELETE CASCADE,
	CONSTRAINT fk_prerequisites_required FOREIGN KEY (prerequisite_course_id)
		REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT chk_prerequisites_not_self CHECK (course_id <> prerequisite_course_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	username VARCHAR(80) NOT NULL,
	password_hash VARCHAR(255) NOT NULL,
	role ENUM('ADMIN', 'STUDENT', 'APPROVER') NOT NULL,
	department_id INT UNSIGNED DEFAULT NULL,
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	UNIQUE KEY uq_users_username (username),
	KEY idx_users_department_role (department_id, role),
	CONSTRAINT fk_users_department FOREIGN KEY (department_id)
		REFERENCES departments (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	user_id INT UNSIGNED NOT NULL,
	student_number VARCHAR(40) NOT NULL,
	full_name VARCHAR(160) NOT NULL,
	department_id INT UNSIGNED NOT NULL,
	programme_id INT UNSIGNED NOT NULL,
	curriculum_id INT UNSIGNED NOT NULL,
	batch_year SMALLINT UNSIGNED NOT NULL,
	academic_status ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED', 'GRADUATED', 'WITHDRAWN') NOT NULL DEFAULT 'ACTIVE',
	PRIMARY KEY (id),
	UNIQUE KEY uq_students_user (user_id),
	UNIQUE KEY uq_students_number (student_number),
	KEY idx_students_eligibility (curriculum_id, academic_status),
	CONSTRAINT fk_students_user FOREIGN KEY (user_id)
		REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_students_department FOREIGN KEY (department_id)
		REFERENCES departments (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_students_programme FOREIGN KEY (programme_id)
		REFERENCES programmes (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_students_curriculum FOREIGN KEY (curriculum_id)
		REFERENCES curricula (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_offerings (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	curriculum_id INT UNSIGNED NOT NULL,
	session_id INT UNSIGNED NOT NULL,
	semester_id INT UNSIGNED NOT NULL,
	course_id INT UNSIGNED NOT NULL,
	section VARCHAR(30) NOT NULL,
	capacity SMALLINT UNSIGNED NOT NULL,
	registration_open_at DATETIME NOT NULL,
	registration_close_at DATETIME NOT NULL,
	change_deadline DATETIME NOT NULL,
	status ENUM('DRAFT', 'OPEN', 'CLOSED', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	UNIQUE KEY uq_offering_section
		(session_id, curriculum_id, semester_id, course_id, section),
	KEY idx_offering_window (curriculum_id, semester_id, status, registration_open_at, registration_close_at),
	CONSTRAINT fk_offerings_curriculum FOREIGN KEY (curriculum_id)
		REFERENCES curricula (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_offerings_session FOREIGN KEY (session_id)
		REFERENCES academic_sessions (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_offerings_semester FOREIGN KEY (semester_id)
		REFERENCES semesters (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_offerings_course FOREIGN KEY (course_id)
		REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT chk_offering_capacity CHECK (capacity > 0),
	CONSTRAINT chk_offering_dates CHECK
		(registration_open_at < registration_close_at AND change_deadline >= registration_close_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_history (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	student_id INT UNSIGNED NOT NULL,
	course_id INT UNSIGNED NOT NULL,
	session_id INT UNSIGNED NOT NULL,
	semester_id INT UNSIGNED NOT NULL,
	outcome ENUM('PASSED', 'FAILED', 'INCOMPLETE', 'WITHDRAWN') NOT NULL,
	recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	KEY idx_course_history_student_course (student_id, course_id, outcome),
	CONSTRAINT fk_course_history_student FOREIGN KEY (student_id)
		REFERENCES students (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_course_history_course FOREIGN KEY (course_id)
		REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_course_history_session FOREIGN KEY (session_id)
		REFERENCES academic_sessions (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_course_history_semester FOREIGN KEY (semester_id)
		REFERENCES semesters (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registrations (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	student_id INT UNSIGNED NOT NULL,
	offering_id INT UNSIGNED NOT NULL,
	status ENUM('PENDING', 'APPROVED', 'REJECTED', 'WITHDRAWN') NOT NULL DEFAULT 'PENDING',
	submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	reviewed_at DATETIME DEFAULT NULL,
	reviewed_by INT UNSIGNED DEFAULT NULL,
	remarks VARCHAR(1000) DEFAULT NULL,
	PRIMARY KEY (id),
	UNIQUE KEY uq_registration_student_offering (student_id, offering_id),
	KEY idx_registration_status (status, submitted_at),
	KEY idx_registration_student_status (student_id, status),
	CONSTRAINT fk_registrations_student FOREIGN KEY (student_id)
		REFERENCES students (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_registrations_offering FOREIGN KEY (offering_id)
		REFERENCES course_offerings (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_registrations_reviewer FOREIGN KEY (reviewed_by)
		REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registration_requests (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	registration_id BIGINT UNSIGNED NOT NULL,
	request_type ENUM('WITHDRAW', 'CHANGE') NOT NULL,
	target_offering_id INT UNSIGNED DEFAULT NULL,
	status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
	reason VARCHAR(1000) NOT NULL,
	requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	reviewed_at DATETIME DEFAULT NULL,
	reviewed_by INT UNSIGNED DEFAULT NULL,
	review_remarks VARCHAR(1000) DEFAULT NULL,
	PRIMARY KEY (id),
	KEY idx_request_status (status, requested_at),
	CONSTRAINT fk_requests_registration FOREIGN KEY (registration_id)
		REFERENCES registrations (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_requests_target_offering FOREIGN KEY (target_offering_id)
		REFERENCES course_offerings (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_requests_reviewer FOREIGN KEY (reviewed_by)
		REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registration_audit (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	registration_id BIGINT UNSIGNED NOT NULL,
	actor_user_id INT UNSIGNED DEFAULT NULL,
	action VARCHAR(50) NOT NULL,
	old_status VARCHAR(20) DEFAULT NULL,
	new_status VARCHAR(20) DEFAULT NULL,
	remarks VARCHAR(1000) DEFAULT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	KEY idx_registration_audit_history (registration_id, created_at),
	CONSTRAINT fk_audit_registration FOREIGN KEY (registration_id)
		REFERENCES registrations (id) ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id)
		REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO departments (code, name)
VALUES ('CSE', 'Computer Science and Engineering')
ON DUPLICATE KEY UPDATE name = VALUES(name);

SET @department_id = (SELECT id FROM departments WHERE code = 'CSE');

INSERT INTO programmes (department_id, code, name, level)
VALUES (@department_id, 'BTECH-CSE', 'B.Tech Computer Science and Engineering', 'UG')
ON DUPLICATE KEY UPDATE name = VALUES(name);

SET @programme_id = (SELECT id FROM programmes WHERE code = 'BTECH-CSE');

INSERT INTO academic_sessions (name, start_date, end_date)
VALUES ('2026-27', '2026-07-01', '2027-06-30')
ON DUPLICATE KEY UPDATE end_date = VALUES(end_date);

SET @session_id = (SELECT id FROM academic_sessions WHERE name = '2026-27');

INSERT INTO curricula (programme_id, batch_year, regulation, curriculum_type)
VALUES (@programme_id, 2024, 'R2024', 'NEP')
ON DUPLICATE KEY UPDATE curriculum_type = VALUES(curriculum_type);

SET @curriculum_id = (
	SELECT id FROM curricula
	WHERE programme_id = @programme_id AND batch_year = 2024 AND regulation = 'R2024'
);

INSERT INTO semesters (curriculum_id, semester_number, name)
VALUES (@curriculum_id, 1, 'Semester 1'), (@curriculum_id, 2, 'Semester 2')
ON DUPLICATE KEY UPDATE name = VALUES(name);

SET @semester_one = (
	SELECT id FROM semesters WHERE curriculum_id = @curriculum_id AND semester_number = 1
);
SET @semester_two = (
	SELECT id FROM semesters WHERE curriculum_id = @curriculum_id AND semester_number = 2
);

INSERT INTO courses (code, title, category, credits)
VALUES
	('CSE101', 'Programming Fundamentals', 'THEORY', 4.0),
	('CSE102', 'Programming Fundamentals Laboratory', 'LABORATORY', 1.0),
	('MAT101', 'Engineering Mathematics I', 'THEORY', 4.0),
	('CSE201', 'Data Structures', 'THEORY', 4.0),
	('CSE202', 'Data Structures Laboratory', 'LABORATORY', 1.0)
ON DUPLICATE KEY UPDATE title = VALUES(title);

SET @course_cse101 = (SELECT id FROM courses WHERE code = 'CSE101');
SET @course_cse102 = (SELECT id FROM courses WHERE code = 'CSE102');
SET @course_mat101 = (SELECT id FROM courses WHERE code = 'MAT101');
SET @course_cse201 = (SELECT id FROM courses WHERE code = 'CSE201');
SET @course_cse202 = (SELECT id FROM courses WHERE code = 'CSE202');

INSERT INTO curriculum_courses
	(curriculum_id, semester_id, course_id, course_type, elective_group, allow_retake)
VALUES
	(@curriculum_id, @semester_one, @course_cse101, 'CORE', NULL, 1),
	(@curriculum_id, @semester_one, @course_cse102, 'CORE', NULL, 1),
	(@curriculum_id, @semester_one, @course_mat101, 'CORE', NULL, 1),
	(@curriculum_id, @semester_two, @course_cse201, 'CORE', NULL, 1),
	(@curriculum_id, @semester_two, @course_cse202, 'CORE', NULL, 1)
ON DUPLICATE KEY UPDATE course_type = VALUES(course_type);

INSERT INTO course_prerequisites (course_id, prerequisite_course_id)
VALUES (@course_cse201, @course_cse101), (@course_cse202, @course_cse101)
ON DUPLICATE KEY UPDATE prerequisite_course_id = VALUES(prerequisite_course_id);

INSERT INTO users (username, password_hash, role, department_id)
VALUES
	('admin', '$2y$10$PBBG1LDl4AF3WkvY3abTRe09iM9FDvpTnCWKngVQdGiXG.FbpWCOa', 'ADMIN', @department_id),
	('hod.cse', '$2y$10$QATl8n1A1KyIYbUXOs/pLuAY1VxKm.XcLUVtfD8GkqJ0LO5fjH5Fq', 'APPROVER', @department_id),
	('student1', '$2y$10$0BjaAB1/.nnu/H7SdoexD.PL5oni4NJ1knK9defDXm2XaabcyTM8O', 'STUDENT', @department_id)
ON DUPLICATE KEY UPDATE is_active = 1;

SET @student_user_id = (SELECT id FROM users WHERE username = 'student1');

INSERT INTO students
	(user_id, student_number, full_name, department_id, programme_id, curriculum_id, batch_year, academic_status)
VALUES
	(@student_user_id, '2024CSE001', 'Demo Student', @department_id, @programme_id, @curriculum_id, 2024, 'ACTIVE')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO course_offerings
	(curriculum_id, session_id, semester_id, course_id, section, capacity,
	 registration_open_at, registration_close_at, change_deadline, status)
VALUES
	(@curriculum_id, @session_id, @semester_one, @course_cse101, 'A', 60,
	 DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY),
	 DATE_ADD(NOW(), INTERVAL 37 DAY), 'OPEN'),
	(@curriculum_id, @session_id, @semester_one, @course_cse102, 'A', 30,
	 DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY),
	 DATE_ADD(NOW(), INTERVAL 37 DAY), 'OPEN'),
	(@curriculum_id, @session_id, @semester_one, @course_mat101, 'A', 60,
	 DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY),
	 DATE_ADD(NOW(), INTERVAL 37 DAY), 'OPEN')
ON DUPLICATE KEY UPDATE capacity = VALUES(capacity);
