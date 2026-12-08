-- Sample university data for CPSC 332.
-- Run schema.sql first. This script clears existing rows and reloads them.
--
-- Counts:
--   departments        2
--   professors         3
--   professor_degrees  6
--   courses            4
--   prerequisites      3
--   sections           6
--   students           8
--   student_minors     4
--   enrollments       20

USE cs332f10;

SET NAMES utf8mb4;

DELETE FROM enrollments;
DELETE FROM student_minors;
DELETE FROM students;
DELETE FROM sections;
DELETE FROM prerequisites;
DELETE FROM courses;
DELETE FROM departments;
DELETE FROM professor_degrees;
DELETE FROM professors;

INSERT INTO professors (
    ssn, name, street_address, city, state, zip_code,
    area_code, phone_number, sex, title, salary
) VALUES
    ('111223333', 'Elena Vasquez', '1201 N Harbor Blvd', 'Fullerton', 'CA', '92832', '657', '5550148', 'F', 'Professor', 142500.00),
    ('222334444', 'Marcus Chen', '815 W Chapman Ave', 'Fullerton', 'CA', '92833', '657', '5550196', 'M', 'Professor', 136750.00),
    ('333445555', 'Priya Shah', '245 E Wilshire Ave', 'Fullerton', 'CA', '92832', '714', '5550173', 'F', 'Assistant Professor', 98000.00);

INSERT INTO professor_degrees (professor_ssn, degree) VALUES
    ('111223333', 'Ph.D.'),
    ('111223333', 'M.S.'),
    ('222334444', 'Ph.D.'),
    ('222334444', 'M.S.'),
    ('333445555', 'M.S.'),
    ('333445555', 'B.S.');

INSERT INTO departments (dept_number, name, telephone, office_location, chair_ssn) VALUES
    (1, 'Computer Science', '657-278-3700', 'CS-522', '111223333'),
    (2, 'Mathematics', '657-278-3631', 'MH-154', '222334444');

INSERT INTO courses (course_number, title, textbook, units, dept_number) VALUES
    ('CPSC131', 'Data Structures', 'Data Structures and Algorithms in Java by Goodrich, Tamassia, and Goldwasser', 3, 1),
    ('CPSC332', 'Introduction to Databases', 'Database System Concepts by Silberschatz, Korth, and Sudarshan', 3, 1),
    ('CPSC335', 'Algorithm Engineering', 'Introduction to Algorithms by Cormen, Leiserson, Rivest, and Stein', 3, 1),
    ('MATH338', 'Applied Statistics', 'Introduction to the Practice of Statistics by Moore, McCabe, and Craig', 3, 2);

INSERT INTO prerequisites (course_number, prereq_number) VALUES
    ('CPSC332', 'CPSC131'),
    ('CPSC335', 'CPSC131'),
    ('CPSC335', 'CPSC332');

INSERT INTO sections (
    course_number, section_number, classroom, seats,
    meeting_days, begin_time, end_time, professor_ssn
) VALUES
    ('CPSC131', '01', 'CS-101', 40, 'MW',  '09:00:00', '10:15:00', '111223333'),
    ('CPSC131', '02', 'CS-105', 35, 'TTh', '11:00:00', '12:15:00', '333445555'),
    ('CPSC332', '01', 'CS-214', 32, 'MW',  '10:30:00', '11:45:00', '111223333'),
    ('CPSC332', '02', 'CS-220', 32, 'TTh', '14:00:00', '15:15:00', '333445555'),
    ('CPSC335', '01', 'CS-301', 30, 'MW',  '13:00:00', '14:15:00', '333445555'),
    ('MATH338', '01', 'MH-412', 45, 'TTh', '09:30:00', '10:45:00', '222334444');

INSERT INTO students (cwid, first_name, last_name, address, telephone, major_dept) VALUES
    ('88451201', 'Maya',   'Patel',   '410 N Pomona Ave, Fullerton, CA 92832',  '657-555-0101', 1),
    ('88451202', 'Jordan', 'Lee',     '88 E Union Ave, Fullerton, CA 92832',    '657-555-0102', 1),
    ('88451203', 'Sofia',  'Nguyen',  '1520 W Orangethorpe Ave, Fullerton, CA 92833', '714-555-0103', 1),
    ('88451204', 'Ethan',  'Brooks',  '730 S Harbor Blvd, Fullerton, CA 92832', '657-555-0104', 2),
    ('88451205', 'Aisha',  'Rahman',  '19 Brookdale Pl, Fullerton, CA 92831',   '714-555-0105', 1),
    ('88451206', 'Liam',   'Ortiz',   '640 Williamson Ave, Fullerton, CA 92832', '657-555-0106', 2),
    ('88451207', 'Hannah', 'Kim',     '2550 Nutwood Ave, Fullerton, CA 92831',  '657-555-0107', 1),
    ('88451208', 'Noah',   'Garcia',  '901 E Chapman Ave, Fullerton, CA 92831', '714-555-0108', 2);

-- Majors are stored on students. These rows are minors only.
INSERT INTO student_minors (student_cwid, dept_number) VALUES
    ('88451201', 2),
    ('88451203', 2),
    ('88451204', 1),
    ('88451208', 1);

-- 20 grades: A, A-, B+, B, B-, C+, C.
-- CPSC131 section 01 is the clearest GROUP BY demo: A x2, A- x1, B x2.
INSERT INTO enrollments (student_cwid, course_number, section_number, grade) VALUES
    ('88451201', 'CPSC131', '01', 'A'),
    ('88451202', 'CPSC131', '01', 'A'),
    ('88451203', 'CPSC131', '01', 'A-'),
    ('88451204', 'CPSC131', '01', 'B'),
    ('88451205', 'CPSC131', '01', 'B'),
    ('88451207', 'CPSC131', '02', 'A-'),
    ('88451208', 'CPSC131', '02', 'B-'),
    ('88451206', 'CPSC131', '02', 'C'),
    ('88451201', 'CPSC332', '01', 'A'),
    ('88451202', 'CPSC332', '01', 'B'),
    ('88451203', 'CPSC332', '01', 'B+'),
    ('88451205', 'CPSC332', '01', 'C+'),
    ('88451207', 'CPSC332', '02', 'B+'),
    ('88451204', 'CPSC332', '02', 'A-'),
    ('88451208', 'CPSC332', '02', 'B-'),
    ('88451201', 'CPSC335', '01', 'B+'),
    ('88451202', 'CPSC335', '01', 'A-'),
    ('88451203', 'CPSC335', '01', 'A'),
    ('88451204', 'MATH338', '01', 'A'),
    ('88451206', 'MATH338', '01', 'B+');
