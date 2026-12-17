<?php

declare(strict_types=1);

const DB_PATH = __DIR__ . '/../data/university.db';
const EXAM_TYPE = 'экзамен';

/**
 * Creates a PDO connection to the SQLite database.
 */
function getConnection(): PDO
{
    if (!file_exists(DB_PATH)) {
        throw new RuntimeException('Database file not found: ' . DB_PATH);
    }

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Without this option SQLite does not check foreign keys (and does not delete dependent rows).
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

/**
 * Year in which the current academic year started (academic year starts on 1 September).
 */
function getCurrentAcademicYear(): int
{
    return academicYearOfDate(date('Y-m-d'));
}

/**
 * Year in which the academic year containing the given date (YYYY-MM-DD) started.
 */
function academicYearOfDate(string $isoDate): int
{
    $year = (int) substr($isoDate, 0, 4);
    $month = (int) substr($isoDate, 5, 2);

    return $month >= 9 ? $year : $year - 1;
}

/**
 * Escapes a value for safe output in HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Converts a string with digits to int, returns null for anything else.
 */
function intFromString(string $value): ?int
{
    return preg_match('/^\d{1,9}$/', $value) === 1 ? (int) $value : null;
}

/**
 * Reads a positive integer from the query string.
 */
function getIntParam(string $key): ?int
{
    $value = $_GET[$key] ?? null;

    return is_string($value) ? intFromString($value) : null;
}

/**
 * Reads a trimmed string from the POST data.
 */
function postString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function isPostRequest(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function isValidDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

/**
 * Converts a date from YYYY-MM-DD to DD.MM.YYYY.
 */
function formatDate(string $isoDate): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $isoDate);

    return $date === false ? $isoDate : $date->format('d.m.Y');
}

/**
 * Builds the full name "Last First Middle" (the middle name may be absent).
 *
 * @param array<string, mixed> $row
 */
function formatFullName(array $row): string
{
    $parts = [$row['last_name'] ?? '', $row['first_name'] ?? '', $row['middle_name'] ?? ''];

    return trim(implode(' ', array_filter($parts, static fn($part) => $part !== null && $part !== '')));
}

/**
 * Common part of the queries. The group number is calculated from the admission year,
 * so no data has to be changed when a new academic year begins:
 * course = academic year - admission year + 1, but not more than the duration of study
 * (after graduation the group number stays the same "forever").
 */
const ALL_GROUPS_SQL = '
    WITH all_groups AS (
        SELECT sg.id AS group_id,
               sg.direction_id AS direction_id,
               sg.admission_year AS admission_year,
               d.name AS direction_name,
               d.duration_years AS duration_years,
               MAX(1, MIN(:academic_year - sg.admission_year + 1, d.duration_years)) * 100
                   + sg.group_index AS group_number
        FROM study_groups sg
        JOIN directions d ON d.id = sg.direction_id
    )
';

/**
 * Reference list of all groups (used in drop-down lists).
 *
 * @return array<int, array<string, mixed>>
 */
function fetchGroups(PDO $pdo, int $academicYear): array
{
    $statement = $pdo->prepare(
        ALL_GROUPS_SQL . '
        SELECT group_id, direction_id, direction_name, admission_year, duration_years, group_number
        FROM all_groups
        ORDER BY group_number, admission_year, group_id'
    );
    $statement->bindValue(':academic_year', $academicYear, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

/**
 * Text of an option in a drop-down list of groups.
 *
 * @param array<string, mixed> $group
 */
function formatGroupLabel(array $group): string
{
    return $group['group_number'] . ' — ' . $group['direction_name'] . ', набор ' . $group['admission_year'];
}

/**
 * Returns the text of the status message passed in the "status" query parameter
 * (only the known statuses are accepted).
 *
 * @param array<string, string> $messages
 */
function getStatusMessage(array $messages): ?string
{
    $status = $_GET['status'] ?? '';

    return is_string($status) && isset($messages[$status]) ? $messages[$status] : null;
}
