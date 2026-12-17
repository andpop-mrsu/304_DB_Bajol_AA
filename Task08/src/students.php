<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Returns all students (or students of one group) sorted by group number and last name.
 *
 * @return array<int, array<string, mixed>>
 */
function fetchStudents(PDO $pdo, int $academicYear, ?int $groupId = null): array
{
    $sql = ALL_GROUPS_SQL . '
        SELECT s.id, s.last_name, s.first_name, s.middle_name, s.student_card_number,
               s.birth_date, s.gender, s.group_id, g.group_number, g.direction_name
        FROM students s
        JOIN all_groups g ON g.group_id = s.group_id';

    if ($groupId !== null) {
        $sql .= ' WHERE s.group_id = :group_id';
    }

    $sql .= ' ORDER BY g.group_number, s.last_name, s.first_name, s.middle_name';

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':academic_year', $academicYear, PDO::PARAM_INT);
    if ($groupId !== null) {
        $statement->bindValue(':group_id', $groupId, PDO::PARAM_INT);
    }
    $statement->execute();

    return $statement->fetchAll();
}

/**
 * Returns one student with the group info or null if there is no such student.
 *
 * @return array<string, mixed>|null
 */
function fetchStudent(PDO $pdo, int $academicYear, int $studentId): ?array
{
    $statement = $pdo->prepare(
        ALL_GROUPS_SQL . '
        SELECT s.id, s.last_name, s.first_name, s.middle_name, s.student_card_number,
               s.birth_date, s.gender, s.group_id, g.group_number, g.direction_name
        FROM students s
        JOIN all_groups g ON g.group_id = s.group_id
        WHERE s.id = :id'
    );
    $statement->bindValue(':academic_year', $academicYear, PDO::PARAM_INT);
    $statement->bindValue(':id', $studentId, PDO::PARAM_INT);
    $statement->execute();
    $student = $statement->fetch();

    return $student === false ? null : $student;
}

/**
 * Reads the raw values of the student form.
 *
 * @return array<string, string>
 */
function readStudentInput(): array
{
    return [
        'last_name' => postString('last_name'),
        'first_name' => postString('first_name'),
        'middle_name' => postString('middle_name'),
        'birth_date' => postString('birth_date'),
        'gender' => postString('gender'),
        'group_id' => postString('group_id'),
        'student_card_number' => postString('student_card_number'),
    ];
}

function isStudentCardNumberTaken(PDO $pdo, string $cardNumber, ?int $excludedStudentId): bool
{
    $sql = 'SELECT COUNT(*) FROM students WHERE student_card_number = :card_number';
    if ($excludedStudentId !== null) {
        $sql .= ' AND id <> :id';
    }

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':card_number', $cardNumber, PDO::PARAM_STR);
    if ($excludedStudentId !== null) {
        $statement->bindValue(':id', $excludedStudentId, PDO::PARAM_INT);
    }
    $statement->execute();

    return (int) $statement->fetchColumn() > 0;
}

/**
 * Validates the student form. Returns a list of error messages indexed by field name.
 *
 * @param array<string, string> $input
 * @param int[] $groupIds
 * @return array<string, string>
 */
function validateStudentInput(PDO $pdo, array $input, array $groupIds, ?int $studentId): array
{
    $errors = [];
    $namePattern = '/^\p{L}[\p{L}\s\'\-]{0,49}$/u';

    if (preg_match($namePattern, $input['last_name']) !== 1) {
        $errors['last_name'] = 'Введите фамилию (только буквы, пробел, дефис; до 50 символов).';
    }
    if (preg_match($namePattern, $input['first_name']) !== 1) {
        $errors['first_name'] = 'Введите имя (только буквы, пробел, дефис; до 50 символов).';
    }
    if ($input['middle_name'] !== '' && preg_match($namePattern, $input['middle_name']) !== 1) {
        $errors['middle_name'] = 'Отчество может содержать только буквы, пробел и дефис (до 50 символов).';
    }

    if (!isValidDate($input['birth_date'])) {
        $errors['birth_date'] = 'Введите корректную дату рождения.';
    } elseif ($input['birth_date'] > date('Y-m-d') || $input['birth_date'] < '1900-01-01') {
        $errors['birth_date'] = 'Дата рождения должна быть в диапазоне от 01.01.1900 до сегодняшнего дня.';
    }

    if (!in_array($input['gender'], ['М', 'Ж'], true)) {
        $errors['gender'] = 'Выберите пол.';
    }

    $groupId = intFromString($input['group_id']);
    if ($groupId === null || !in_array($groupId, $groupIds, true)) {
        $errors['group_id'] = 'Выберите группу из списка.';
    }

    if (preg_match('/^\d{4,20}$/', $input['student_card_number']) !== 1) {
        $errors['student_card_number'] = 'Номер студенческого билета: от 4 до 20 цифр.';
    } elseif (isStudentCardNumberTaken($pdo, $input['student_card_number'], $studentId)) {
        $errors['student_card_number'] = 'Студент с таким номером билета уже есть.';
    }

    return $errors;
}

/**
 * Binds the validated form values to a prepared INSERT/UPDATE statement.
 *
 * @param array<string, string> $input
 */
function bindStudentValues(PDOStatement $statement, array $input): void
{
    $statement->bindValue(':last_name', $input['last_name'], PDO::PARAM_STR);
    $statement->bindValue(':first_name', $input['first_name'], PDO::PARAM_STR);
    if ($input['middle_name'] === '') {
        $statement->bindValue(':middle_name', null, PDO::PARAM_NULL);
    } else {
        $statement->bindValue(':middle_name', $input['middle_name'], PDO::PARAM_STR);
    }
    $statement->bindValue(':student_card_number', $input['student_card_number'], PDO::PARAM_STR);
    $statement->bindValue(':birth_date', $input['birth_date'], PDO::PARAM_STR);
    $statement->bindValue(':gender', $input['gender'], PDO::PARAM_STR);
    $statement->bindValue(':group_id', (int) $input['group_id'], PDO::PARAM_INT);
}

/**
 * @param array<string, string> $input validated form values
 */
function insertStudent(PDO $pdo, array $input): int
{
    $statement = $pdo->prepare(
        'INSERT INTO students (last_name, first_name, middle_name, student_card_number, birth_date, gender, group_id)
         VALUES (:last_name, :first_name, :middle_name, :student_card_number, :birth_date, :gender, :group_id)'
    );
    bindStudentValues($statement, $input);
    $statement->execute();

    return (int) $pdo->lastInsertId();
}

/**
 * @param array<string, string> $input validated form values
 */
function updateStudent(PDO $pdo, int $studentId, array $input): void
{
    $statement = $pdo->prepare(
        'UPDATE students
         SET last_name = :last_name, first_name = :first_name, middle_name = :middle_name,
             student_card_number = :student_card_number, birth_date = :birth_date,
             gender = :gender, group_id = :group_id
         WHERE id = :id'
    );
    bindStudentValues($statement, $input);
    $statement->bindValue(':id', $studentId, PDO::PARAM_INT);
    $statement->execute();
}

/**
 * Deletes a student. The exam results of the student are deleted automatically
 * (ON DELETE CASCADE in the table "results").
 */
function deleteStudent(PDO $pdo, int $studentId): void
{
    $statement = $pdo->prepare('DELETE FROM students WHERE id = :id');
    $statement->bindValue(':id', $studentId, PDO::PARAM_INT);
    $statement->execute();
}
