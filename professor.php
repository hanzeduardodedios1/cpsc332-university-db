<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$query = $_GET['query'] ?? '';
$ssnInput = trim((string) ($_GET['ssn'] ?? ''));
$courseInput = trim((string) ($_GET['course_number'] ?? ''));
$sectionInput = trim((string) ($_GET['section_number'] ?? ''));

$classes = null;
$grades = null;
$classesHeading = '';
$gradesHeading = '';
$classesMessage = '';
$gradesMessage = '';

if ($query === 'classes') {
    $ssn = digits_only($ssnInput);
    if (strlen($ssn) !== 9) {
        $classesMessage = 'Enter a 9-digit professor SSN. Example: 111223333.';
    } else {
        try {
            $professors = prepared_rows(
                $mysqli,
                'SELECT name FROM professors WHERE ssn = ?',
                's',
                [$ssn]
            );

            if ($professors === []) {
                $classesMessage = 'No professor is stored with SSN ' . $ssn . '.';
            } else {
                $name = (string) $professors[0]['name'];
                // Query A: classes taught by this professor.
                $classes = prepared_rows(
                    $mysqli,
                    'SELECT c.course_number,
                            c.title,
                            s.section_number,
                            s.classroom,
                            s.meeting_days,
                            s.begin_time,
                            s.end_time
                     FROM sections AS s
                     INNER JOIN courses AS c
                         ON c.course_number = s.course_number
                     WHERE s.professor_ssn = ?
                     ORDER BY s.begin_time, c.course_number, s.section_number',
                    's',
                    [$ssn]
                );

                foreach ($classes as $i => $row) {
                    $classes[$i]['begin_time'] = format_time($row['begin_time']);
                    $classes[$i]['end_time'] = format_time($row['end_time']);
                }

                $classesHeading = 'Classes for ' . $name;
                if ($classes === []) {
                    $classesMessage = $name . ' has no assigned sections.';
                }
            }
        } catch (mysqli_sql_exception $e) {
            $classesMessage = 'The class query failed. ' . $e->getMessage();
        }
    }
}

if ($query === 'grades') {
    $course = normalize_course($courseInput);
    $section = normalize_section($sectionInput);

    if (preg_match('/^[A-Z]{2,5}\d{3}[A-Z]?$/', $course) !== 1) {
        $gradesMessage = 'Enter a course number such as CPSC131.';
    } elseif (preg_match('/^\d{2}$/', $section) !== 1) {
        $gradesMessage = 'Enter a section number such as 01.';
    } else {
        try {
            $sections = prepared_rows(
                $mysqli,
                'SELECT c.title
                 FROM sections AS s
                 INNER JOIN courses AS c ON c.course_number = s.course_number
                 WHERE s.course_number = ? AND s.section_number = ?',
                'ss',
                [$course, $section]
            );

            if ($sections === []) {
                $gradesMessage = 'No section ' . $course . '-' . $section . ' was found.';
            } else {
                // Query B: how many students received each distinct grade.
                $grades = prepared_rows(
                    $mysqli,
                    "SELECT grade, COUNT(*) AS student_count
                     FROM enrollments
                     WHERE course_number = ? AND section_number = ?
                     GROUP BY grade
                     ORDER BY FIELD(grade, 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'F')",
                    'ss',
                    [$course, $section]
                );

                $title = (string) $sections[0]['title'];
                $gradesHeading = 'Grades for ' . $course . '-' . $section . ' · ' . $title;
                if ($grades === []) {
                    $gradesMessage = 'Section ' . $course . '-' . $section . ' has no enrollment grades.';
                }
            }
        } catch (mysqli_sql_exception $e) {
            $gradesMessage = 'The grade query failed. ' . $e->getMessage();
        }
    }
}

page_start('Professor queries', 'professor');
?>
    <p class="lede">Two lookups against the sections and enrollments tables.</p>

    <section class="card">
      <h2>Query A — Classes taught</h2>
      <p>List course titles, classrooms, meeting days, and begin and end times for one professor.</p>
      <form class="query-form" method="get" action="professor.php">
        <input type="hidden" name="query" value="classes">
        <div class="field">
          <label for="ssn">Professor SSN</label>
          <input id="ssn" name="ssn" value="<?php echo h($ssnInput); ?>" inputmode="numeric" maxlength="11" placeholder="111223333" autocomplete="off" required>
        </div>
        <button type="submit">Show classes</button>
      </form>
      <?php if ($classesHeading !== ''): ?>
        <h3><?php echo h($classesHeading); ?></h3>
      <?php endif; ?>
      <?php if ($classesMessage !== ''): ?>
        <p class="message"><?php echo h($classesMessage); ?></p>
      <?php endif; ?>
      <?php if (is_array($classes) && $classes !== []): ?>
        <p class="summary"><?php echo count($classes); ?> section<?php echo count($classes) === 1 ? '' : 's'; ?></p>
        <?php
        render_table($classes, [
            'course_number' => 'Course',
            'title' => 'Title',
            'section_number' => 'Section',
            'classroom' => 'Classroom',
            'meeting_days' => 'Meeting days',
            'begin_time' => 'Begin',
            'end_time' => 'End',
        ]);
        ?>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Query B — Grade counts</h2>
      <p>Count how many students received each distinct grade in one section.</p>
      <form class="query-form" method="get" action="professor.php">
        <input type="hidden" name="query" value="grades">
        <div class="field">
          <label for="course_number">Course number</label>
          <input id="course_number" name="course_number" value="<?php echo h($courseInput); ?>" maxlength="10" placeholder="CPSC131" autocomplete="off" required>
        </div>
        <div class="field">
          <label for="section_number">Section number</label>
          <input id="section_number" name="section_number" value="<?php echo h($sectionInput); ?>" maxlength="2" placeholder="01" autocomplete="off" required>
        </div>
        <button type="submit">Count grades</button>
      </form>
      <?php if ($gradesHeading !== ''): ?>
        <h3><?php echo h($gradesHeading); ?></h3>
      <?php endif; ?>
      <?php if ($gradesMessage !== ''): ?>
        <p class="message"><?php echo h($gradesMessage); ?></p>
      <?php endif; ?>
      <?php if (is_array($grades) && $grades !== []): ?>
        <?php
        $graded = 0;
        foreach ($grades as $gradeRow) {
            $graded += (int) $gradeRow['student_count'];
        }
        ?>
        <p class="summary"><?php echo $graded; ?> graded enrollment<?php echo $graded === 1 ? '' : 's'; ?> across <?php echo count($grades); ?> distinct grade<?php echo count($grades) === 1 ? '' : 's'; ?></p>
        <?php
        render_table($grades, [
            'grade' => 'Grade',
            'student_count' => 'Students',
        ]);
        ?>
      <?php endif; ?>
    </section>
<?php
page_end();
