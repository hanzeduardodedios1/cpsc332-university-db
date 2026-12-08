<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$query = $_GET['query'] ?? '';
$courseInput = trim((string) ($_GET['course_number'] ?? ''));
$cwidInput = trim((string) ($_GET['cwid'] ?? ''));

$sections = null;
$transcript = null;
$sectionsHeading = '';
$transcriptHeading = '';
$sectionsMessage = '';
$transcriptMessage = '';

if ($query === 'sections') {
    $course = normalize_course($courseInput);
    if (preg_match('/^[A-Z]{2,5}\d{3}[A-Z]?$/', $course) !== 1) {
        $sectionsMessage = 'Enter a course number such as CPSC131.';
    } else {
        try {
            $courses = prepared_rows(
                $mysqli,
                'SELECT title FROM courses WHERE course_number = ?',
                's',
                [$course]
            );

            if ($courses === []) {
                $sectionsMessage = 'No course ' . $course . ' is in the catalog.';
            } else {
                // Query A: every section, plus a headcount from enrollments.
                $sections = prepared_rows(
                    $mysqli,
                    'SELECT s.section_number,
                            s.classroom,
                            s.meeting_days,
                            s.begin_time,
                            s.end_time,
                            COUNT(e.student_cwid) AS enrolled_students
                     FROM sections AS s
                     LEFT JOIN enrollments AS e
                         ON e.course_number = s.course_number
                        AND e.section_number = s.section_number
                     WHERE s.course_number = ?
                     GROUP BY s.section_number, s.classroom, s.meeting_days, s.begin_time, s.end_time
                     ORDER BY s.section_number',
                    's',
                    [$course]
                );

                foreach ($sections as $i => $row) {
                    $sections[$i]['begin_time'] = format_time($row['begin_time']);
                    $sections[$i]['end_time'] = format_time($row['end_time']);
                }

                $sectionsHeading = 'Sections of ' . $course . ' · ' . (string) $courses[0]['title'];
                if ($sections === []) {
                    $sectionsMessage = $course . ' has no sections.';
                }
            }
        } catch (mysqli_sql_exception $e) {
            $sectionsMessage = 'The section query failed. ' . $e->getMessage();
        }
    }
}

if ($query === 'transcript') {
    $cwid = digits_only($cwidInput);
    if (strlen($cwid) !== 8) {
        $transcriptMessage = 'Enter an 8-digit student CWID. Example: 88451201.';
    } else {
        try {
            $students = prepared_rows(
                $mysqli,
                'SELECT first_name, last_name FROM students WHERE cwid = ?',
                's',
                [$cwid]
            );

            if ($students === []) {
                $transcriptMessage = 'No student is stored with CWID ' . $cwid . '.';
            } else {
                $studentName = trim((string) $students[0]['first_name'] . ' ' . (string) $students[0]['last_name']);
                // Query B: courses this student took and the grade in each.
                $transcript = prepared_rows(
                    $mysqli,
                    'SELECT c.course_number,
                            c.title,
                            e.section_number,
                            e.grade
                     FROM enrollments AS e
                     INNER JOIN courses AS c
                         ON c.course_number = e.course_number
                     WHERE e.student_cwid = ?
                     ORDER BY c.course_number, e.section_number',
                    's',
                    [$cwid]
                );

                $transcriptHeading = 'Courses for ' . $studentName;
                if ($transcript === []) {
                    $transcriptMessage = $studentName . ' has no enrollment records.';
                }
            }
        } catch (mysqli_sql_exception $e) {
            $transcriptMessage = 'The transcript query failed. ' . $e->getMessage();
        }
    }
}

page_start('Student queries', 'student');
?>
    <p class="lede">Section offerings for a course, and the courses one student has taken.</p>

    <section class="card">
      <h2>Query A — Sections of a course</h2>
      <p>List each section’s classroom, meeting days, begin and end time, and number of enrolled students.</p>
      <form class="query-form" method="get" action="student.php">
        <input type="hidden" name="query" value="sections">
        <div class="field">
          <label for="course_number">Course number</label>
          <input id="course_number" name="course_number" value="<?php echo h($courseInput); ?>" maxlength="10" placeholder="CPSC131" autocomplete="off" required>
        </div>
        <button type="submit">Show sections</button>
      </form>
      <?php if ($sectionsHeading !== ''): ?>
        <h3><?php echo h($sectionsHeading); ?></h3>
      <?php endif; ?>
      <?php if ($sectionsMessage !== ''): ?>
        <p class="message"><?php echo h($sectionsMessage); ?></p>
      <?php endif; ?>
      <?php if (is_array($sections) && $sections !== []): ?>
        <p class="summary"><?php echo count($sections); ?> section<?php echo count($sections) === 1 ? '' : 's'; ?></p>
        <?php
        render_table($sections, [
            'section_number' => 'Section',
            'classroom' => 'Classroom',
            'meeting_days' => 'Meeting days',
            'begin_time' => 'Begin',
            'end_time' => 'End',
            'enrolled_students' => 'Enrolled',
        ]);
        ?>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Query B — Student courses and grades</h2>
      <p>List every course a student took, with the course number, title, and grade.</p>
      <form class="query-form" method="get" action="student.php">
        <input type="hidden" name="query" value="transcript">
        <div class="field">
          <label for="cwid">Student CWID</label>
          <input id="cwid" name="cwid" value="<?php echo h($cwidInput); ?>" inputmode="numeric" maxlength="8" placeholder="88451201" autocomplete="off" required>
        </div>
        <button type="submit">Show courses</button>
      </form>
      <?php if ($transcriptHeading !== ''): ?>
        <h3><?php echo h($transcriptHeading); ?></h3>
      <?php endif; ?>
      <?php if ($transcriptMessage !== ''): ?>
        <p class="message"><?php echo h($transcriptMessage); ?></p>
      <?php endif; ?>
      <?php if (is_array($transcript) && $transcript !== []): ?>
        <p class="summary"><?php echo count($transcript); ?> course<?php echo count($transcript) === 1 ? '' : 's'; ?></p>
        <?php
        render_table($transcript, [
            'course_number' => 'Course',
            'title' => 'Title',
            'section_number' => 'Section',
            'grade' => 'Grade',
        ]);
        ?>
      <?php endif; ?>
    </section>
<?php
page_end();
