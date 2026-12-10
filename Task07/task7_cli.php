<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Length of a UTF-8 string in characters (works without the mbstring extension).
 */
function stringLength(string $text): int
{
    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);

    return $characters === false ? strlen($text) : count($characters);
}

function padRight(string $text, int $width): string
{
    return $text . str_repeat(' ', max(0, $width - stringLength($text)));
}

/**
 * Builds a horizontal border of the table, e.g. "┌────┬────┐".
 *
 * @param int[] $widths
 */
function buildBorder(array $widths, string $left, string $middle, string $right): string
{
    $segments = array_map(static fn(int $width) => str_repeat('─', $width + 2), $widths);

    return $left . implode($middle, $segments) . $right;
}

/**
 * Draws a table using box-drawing characters.
 *
 * @param string[] $headers
 * @param array<int, string[]> $rows
 */
function renderTable(array $headers, array $rows): string
{
    $widths = array_map('stringLength', $headers);
    foreach ($rows as $row) {
        foreach ($row as $index => $cell) {
            $widths[$index] = max($widths[$index], stringLength($cell));
        }
    }

    $formatRow = static function (array $cells) use ($widths): string {
        $padded = [];
        foreach ($cells as $index => $cell) {
            $padded[] = padRight($cell, $widths[$index]);
        }

        return '│ ' . implode(' │ ', $padded) . ' │';
    };

    $lines = [];
    $lines[] = buildBorder($widths, '┌', '┬', '┐');
    $lines[] = $formatRow($headers);
    $lines[] = buildBorder($widths, '├', '┼', '┤');
    foreach ($rows as $row) {
        $lines[] = $formatRow($row);
    }
    $lines[] = buildBorder($widths, '└', '┴', '┘');

    return implode(PHP_EOL, $lines) . PHP_EOL;
}

/**
 * Asks the user for a group number until a valid value is entered.
 * Returns null if the user pressed Enter (all groups).
 *
 * @param int[] $groupNumbers
 */
function askGroupNumber(array $groupNumbers): ?int
{
    while (true) {
        echo 'Введите номер группы (Enter - показать все группы): ';
        $line = fgets(STDIN);

        if ($line === false) {
            return null;
        }

        $input = trim($line);
        if ($input === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $input) === 1 && in_array((int) $input, $groupNumbers, true)) {
            return (int) $input;
        }

        echo 'Ошибка: группы с таким номером нет в списке действующих групп. Попробуйте еще раз.' . PHP_EOL;
    }
}

try {
    // Switch the Windows console to UTF-8 so that Cyrillic and table borders are shown correctly.
    if (PHP_OS_FAMILY === 'Windows') {
        @exec('chcp 65001 > nul');
    }

    $pdo = getConnection();
    $academicYear = getCurrentAcademicYear();
    $groupNumbers = fetchActiveGroupNumbers($pdo, $academicYear);

    if (count($groupNumbers) === 0) {
        echo 'В базе данных нет действующих групп.' . PHP_EOL;
        exit(0);
    }

    echo 'Действующие группы: ' . implode(', ', $groupNumbers) . PHP_EOL;
    $selectedGroup = askGroupNumber($groupNumbers);

    $students = fetchStudents($pdo, $academicYear, $selectedGroup);

    $rows = [];
    foreach ($students as $student) {
        $rows[] = [
            (string) $student['group_number'],
            (string) $student['direction_name'],
            formatFullName($student),
            (string) $student['gender'],
            formatDate((string) $student['birth_date']),
            (string) $student['student_card_number'],
        ];
    }

    $headers = ['Группа', 'Направление подготовки', 'ФИО', 'Пол', 'Дата рождения', 'Номер студ. билета'];

    echo PHP_EOL . renderTable($headers, $rows);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
