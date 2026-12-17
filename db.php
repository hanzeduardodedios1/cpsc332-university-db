<?php
declare(strict_types=1);

/**
 * Shared MariaDB connection for the CPSC 332 university database.
 *
 * Local preview sets DB_HOST, DB_USER, DB_PASS, and DB_NAME.
 * On shell.ecs.fullerton.edu those variables are unset, so the
 * connection uses the campus defaults below. Replace the password
 * fallback before uploading.
 */
function env_or(string $name, string $default): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

$host = env_or('DB_HOST', 'mariadb');
$user = env_or('DB_USER', 'cs332f10');
$pass = env_or('DB_PASS', 'YOUR_PASSWORD_HERE');
$db   = env_or('DB_NAME', 'cs332f10');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function h($value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function fail_page(string $message): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $safe = h($message);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Database connection failed</title>';
    echo '<link rel="stylesheet" href="style.css"></head><body>';
    echo '<main class="wrap"><section class="card">';
    echo '<h1>Database connection failed</h1>';
    echo '<p class="message warn">' . $safe . '</p>';
    echo '<p>Import <code>schema.sql</code> and <code>seed.sql</code>, then set the password in <code>db.php</code>.</p>';
    echo '<p><a href="index.html">Back to home</a></p>';
    echo '</section></main></body></html>';
    exit;
}

try {
    $mysqli = new mysqli($host, $user, $pass, $db);
    $mysqli->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    fail_page($e->getMessage());
}

/**
 * Run a SELECT with a prepared statement and return associative rows.
 * Works without mysqlnd by binding result columns explicitly.
 *
 * @param array<int, string> $params
 * @return array<int, array<string, string|null>>
 */
function prepared_rows(mysqli $db, string $sql, string $types, array $params): array
{
    $stmt = $db->prepare($sql);

    if ($types !== '') {
        // call_user_func_array keeps these as real references on PHP 7 and 8.
        $bind = [$types];
        foreach ($params as $i => $_value) {
            $bind[] = &$params[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
    }

    $stmt->execute();
    $meta = $stmt->result_metadata();
    if ($meta === false) {
        $stmt->close();
        return [];
    }

    $row = [];
    $refs = [];
    while ($field = $meta->fetch_field()) {
        $row[$field->name] = null;
        $refs[] = &$row[$field->name];
    }
    $meta->free();
    call_user_func_array([$stmt, 'bind_result'], $refs);

    $rows = [];
    while ($stmt->fetch()) {
        $copy = [];
        foreach ($row as $key => $value) {
            $copy[$key] = $value;
        }
        $rows[] = $copy;
    }

    $stmt->close();
    return $rows;
}

function digits_only(string $value): string
{
    $digits = preg_replace('/\D+/', '', $value);
    return $digits === null ? '' : $digits;
}

function normalize_course(string $value): string
{
    $compact = preg_replace('/\s+/', '', trim($value));
    return strtoupper($compact === null ? '' : $compact);
}

function normalize_section(string $value): string
{
    $value = strtoupper(trim($value));
    if (preg_match('/^\d{1,2}$/', $value) === 1) {
        return str_pad($value, 2, '0', STR_PAD_LEFT);
    }
    return $value;
}

function format_time(?string $time): string
{
    if ($time === null || $time === '') {
        return '';
    }
    if (preg_match('/^(\d{2}:\d{2})/', $time, $matches) === 1) {
        return $matches[1];
    }
    return $time;
}

/**
 * @param array<int, array<string, string|null>> $rows
 * @param array<string, string> $columns  column key => heading
 */
function render_table(array $rows, array $columns): void
{
    echo '<div class="table-wrap"><table><thead><tr>';
    foreach ($columns as $label) {
        echo '<th>' . h($label) . '</th>';
    }
    echo '</tr></thead><tbody>';

    foreach ($rows as $row) {
        echo '<tr>';
        foreach (array_keys($columns) as $key) {
            echo '<td>' . h($row[$key] ?? '') . '</td>';
        }
        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

function page_start(string $title, string $active): void
{
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    $nav = [
        'home' => 'index.html',
        'professor' => 'professor.php',
        'student' => 'student.php',
    ];
    $labels = [
        'home' => 'Home',
        'professor' => 'Professor',
        'student' => 'Student',
    ];

    echo '<!DOCTYPE html><html lang="en"><head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . ' · University Database</title>';
    echo '<link rel="stylesheet" href="style.css">';
    echo '</head><body>';
    echo '<header class="site-header"><div class="wrap header-inner">';
    echo '<a class="brand" href="index.html">CPSC 332 University Database</a>';
    echo '<nav class="nav">';
    foreach ($nav as $key => $href) {
        $class = $key === $active ? ' class="active"' : '';
        echo '<a href="' . h($href) . '"' . $class . '>' . h($labels[$key]) . '</a>';
    }
    echo '</nav></div></header>';
    echo '<main class="wrap">';
    echo '<h1>' . h($title) . '</h1>';
}

function page_end(): void
{
    echo '</main><footer class="site-footer"><div class="wrap">';
    echo 'CPSC 332 · sample data from seed.sql · queries use prepared statements';
    echo '</div></footer></body></html>';
}
