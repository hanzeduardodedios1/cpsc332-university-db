-- CPSC 332 University Database
-- Target server: host mariadb, database cs332f10
--
-- Reload from scratch:
--   mysql -h mariadb -u cs332f10 -p cs332f10 < schema.sql
--   mysql -h mariadb -u cs332f10 -p cs332f10 < seed.sql

USE cs332f10;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS student_minors;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS sections;
DROP TABLE IF EXISTS prerequisites;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS professor_degrees;
DROP TABLE IF EXISTS professors;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE professors (
    ssn CHAR(9) NOT NULL,
    name VARCHAR(80) NOT NULL,
    street_address VARCHAR(120) NOT NULL,
    city VARCHAR(60) NOT NULL,
    state CHAR(2) NOT NULL,
    zip_code CHAR(5) NOT NULL,
    area_code CHAR(3) NOT NULL,
    phone_number CHAR(7) NOT NULL,
    sex CHAR(1) NOT NULL,
    title VARCHAR(40) NOT NULL,
    salary DECIMAL(10, 2) NOT NULL,
    CONSTRAINT pk_professors PRIMARY KEY (ssn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE professor_degrees (
    professor_ssn CHAR(9) NOT NULL,
    degree VARCHAR(20) NOT NULL,
    CONSTRAINT pk_professor_degrees PRIMARY KEY (professor_ssn, degree),
    CONSTRAINT fk_professor_degrees_professor
        FOREIGN KEY (professor_ssn) REFERENCES professors (ssn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE departments (
    dept_number INT NOT NULL,
    name VARCHAR(80) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    office_location VARCHAR(40) NOT NULL,
    chair_ssn CHAR(9) NOT NULL,
    CONSTRAINT pk_departments PRIMARY KEY (dept_number),
    CONSTRAINT fk_departments_chair
        FOREIGN KEY (chair_ssn) REFERENCES professors (ssn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE courses (
    course_number VARCHAR(10) NOT NULL,
    title VARCHAR(120) NOT NULL,
    textbook VARCHAR(180) NOT NULL,
    units INT NOT NULL,
    dept_number INT NOT NULL,
    CONSTRAINT pk_courses PRIMARY KEY (course_number),
    CONSTRAINT fk_courses_department
        FOREIGN KEY (dept_number) REFERENCES departments (dept_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prerequisites (
    course_number VARCHAR(10) NOT NULL,
    prereq_number VARCHAR(10) NOT NULL,
    CONSTRAINT pk_prerequisites PRIMARY KEY (course_number, prereq_number),
    CONSTRAINT fk_prerequisites_course
        FOREIGN KEY (course_number) REFERENCES courses (course_number),
    CONSTRAINT fk_prerequisites_prereq
        FOREIGN KEY (prereq_number) REFERENCES courses (course_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sections (
    course_number VARCHAR(10) NOT NULL,
    section_number CHAR(2) NOT NULL,
    classroom VARCHAR(20) NOT NULL,
    seats INT NOT NULL,
    meeting_days VARCHAR(10) NOT NULL,
    begin_time TIME NOT NULL,
    end_time TIME NOT NULL,
    professor_ssn CHAR(9) NOT NULL,
    CONSTRAINT pk_sections PRIMARY KEY (course_number, section_number),
    CONSTRAINT fk_sections_course
        FOREIGN KEY (course_number) REFERENCES courses (course_number),
    CONSTRAINT fk_sections_professor
        FOREIGN KEY (professor_ssn) REFERENCES professors (ssn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
    cwid CHAR(8) NOT NULL,
    first_name VARCHAR(40) NOT NULL,
    last_name VARCHAR(40) NOT NULL,
    address VARCHAR(160) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    major_dept INT NOT NULL,
    CONSTRAINT pk_students PRIMARY KEY (cwid),
    CONSTRAINT fk_students_major
        FOREIGN KEY (major_dept) REFERENCES departments (dept_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_minors (
    student_cwid CHAR(8) NOT NULL,
    dept_number INT NOT NULL,
    CONSTRAINT pk_student_minors PRIMARY KEY (student_cwid, dept_number),
    CONSTRAINT fk_student_minors_student
        FOREIGN KEY (student_cwid) REFERENCES students (cwid),
    CONSTRAINT fk_student_minors_department
        FOREIGN KEY (dept_number) REFERENCES departments (dept_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enrollments (
    student_cwid CHAR(8) NOT NULL,
    course_number VARCHAR(10) NOT NULL,
    section_number CHAR(2) NOT NULL,
    grade VARCHAR(2) NOT NULL,
    CONSTRAINT pk_enrollments PRIMARY KEY (student_cwid, course_number, section_number),
    CONSTRAINT fk_enrollments_student
        FOREIGN KEY (student_cwid) REFERENCES students (cwid),
    CONSTRAINT fk_enrollments_section
        FOREIGN KEY (course_number, section_number)
        REFERENCES sections (course_number, section_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
