<?php

declare(strict_types=1);

const DB_PATH = __DIR__ . '/university.db';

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
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

/**
 * Returns the year in which the current academic year started
 * (the academic year starts on 1 September).
 */
function getCurrentAcademicYear(): int
{
    $year = (int) date('Y');
    $month = (int) date('n');

    return $month >= 9 ? $year : $year - 1;
}

/**
 * Common part of the queries. A group is active while its course
 * (academic year - admission year + 1) does not exceed the duration of study.
 * The group number is calculated from the admission year, so no data has to be
 * changed when a new academic year begins.
 */
const ACTIVE_GROUPS_SQL = '
    WITH numbered_groups AS (
        SELECT sg.id AS group_id,
               d.name AS direction_name,
               d.duration_years AS duration_years,
               :academic_year - sg.admission_year + 1 AS course,
               sg.group_index AS group_index
        FROM study_groups sg
        JOIN directions d ON d.id = sg.direction_id
    ),
    active_groups AS (
        SELECT group_id,
               direction_name,
               course * 100 + group_index AS group_number
        FROM numbered_groups
        WHERE course BETWEEN 1 AND duration_years
    )
';

/**
 * Returns a sorted list of numbers of all active groups.
 *
 * @return int[]
 */
function fetchActiveGroupNumbers(PDO $pdo, int $academicYear): array
{
    $statement = $pdo->prepare(
        ACTIVE_GROUPS_SQL . '
        SELECT DISTINCT group_number
        FROM active_groups
        ORDER BY group_number'
    );
    $statement->bindValue(':academic_year', $academicYear, PDO::PARAM_INT);
    $statement->execute();

    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Returns students of active groups sorted by group number and last name.
 * If $groupNumber is not null, only students of this group are returned.
 *
 * @return array<int, array<string, mixed>>
 */
function fetchStudents(PDO $pdo, int $academicYear, ?int $groupNumber = null): array
{
    $sql = ACTIVE_GROUPS_SQL . '
        SELECT ag.group_number,
               ag.direction_name,
               s.last_name,
               s.first_name,
               s.middle_name,
               s.gender,
               s.birth_date,
               s.student_card_number
        FROM active_groups ag
        JOIN students s ON s.group_id = ag.group_id';

    if ($groupNumber !== null) {
        $sql .= ' WHERE ag.group_number = :group_number';
    }

    $sql .= ' ORDER BY ag.group_number, s.last_name, s.first_name, s.middle_name';

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':academic_year', $academicYear, PDO::PARAM_INT);
    if ($groupNumber !== null) {
        $statement->bindValue(':group_number', $groupNumber, PDO::PARAM_INT);
    }
    $statement->execute();

    return $statement->fetchAll();
}

/**
 * Builds the full name "Last First Middle" (the middle name may be absent).
 *
 * @param array<string, mixed> $student
 */
function formatFullName(array $student): string
{
    $parts = [$student['last_name'], $student['first_name'], $student['middle_name'] ?? ''];

    return trim(implode(' ', array_filter($parts, static fn($part) => $part !== null && $part !== '')));
}

/**
 * Converts a date from YYYY-MM-DD to DD.MM.YYYY.
 */
function formatDate(string $isoDate): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $isoDate);

    return $date === false ? $isoDate : $date->format('d.m.Y');
}
