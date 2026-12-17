<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Exam results of the student in chronological order.
 *
 * @return array<int, array<string, mixed>>
 */
function fetchStudentResults(PDO $pdo, int $studentId): array
{
    $statement = $pdo->prepare(
        'SELECT r.id, r.exam_date, r.points, r.grade, c.semester, di.name AS discipline_name
         FROM results r
         JOIN curriculum c ON c.id = r.curriculum_id
         JOIN disciplines di ON di.id = c.discipline_id
         WHERE r.student_id = :student_id AND c.attestation_type = :exam_type
         ORDER BY r.exam_date, r.id'
    );
    $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
    $statement->bindValue(':exam_type', EXAM_TYPE, PDO::PARAM_STR);
    $statement->execute();

    return $statement->fetchAll();
}

/**
 * One exam result with the name of the discipline (null if not found).
 *
 * @return array<string, mixed>|null
 */
function fetchResult(PDO $pdo, int $resultId): ?array
{
    $statement = $pdo->prepare(
        'SELECT r.id, r.student_id, r.curriculum_id, r.exam_date, r.points, r.grade,
                s.group_id, di.name AS discipline_name
         FROM results r
         JOIN students s ON s.id = r.student_id
         JOIN curriculum c ON c.id = r.curriculum_id
         JOIN disciplines di ON di.id = c.discipline_id
         WHERE r.id = :id AND c.attestation_type = :exam_type'
    );
    $statement->bindValue(':id', $resultId, PDO::PARAM_INT);
    $statement->bindValue(':exam_type', EXAM_TYPE, PDO::PARAM_STR);
    $statement->execute();
    $result = $statement->fetch();

    return $result === false ? null : $result;
}

/**
 * All students with the data needed to choose a discipline (direction, admission year).
 *
 * @return array<int, array<string, mixed>>
 */
function fetchStudentsForResultForm(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT s.id, s.last_name, s.first_name, s.middle_name, s.group_id,
                sg.direction_id, sg.admission_year, d.duration_years
         FROM students s
         JOIN study_groups sg ON sg.id = s.group_id
         JOIN directions d ON d.id = sg.direction_id
         ORDER BY s.last_name, s.first_name, s.middle_name'
    );

    return $statement->fetchAll();
}

/**
 * All exams of all curricula (the form shows only those suitable for the student).
 *
 * @return array<int, array<string, mixed>>
 */
function fetchExamCurriculum(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT c.id, c.direction_id, c.semester, di.name
         FROM curriculum c
         JOIN disciplines di ON di.id = c.discipline_id
         WHERE c.attestation_type = :exam_type
         ORDER BY c.direction_id, c.semester, di.name'
    );
    $statement->bindValue(':exam_type', EXAM_TYPE, PDO::PARAM_STR);
    $statement->execute();

    return $statement->fetchAll();
}

/**
 * Reads the raw values of the exam result form.
 *
 * @return array<string, string>
 */
function readResultInput(): array
{
    return [
        'group_id' => postString('group_id'),
        'student_id' => postString('student_id'),
        'curriculum_id' => postString('curriculum_id'),
        'exam_date' => postString('exam_date'),
        'points' => postString('points'),
        'grade' => postString('grade'),
    ];
}

/**
 * Validates the exam result form. Besides the format of the fields it checks that the discipline
 * belongs to the curriculum of the student's direction and to the course the student studied in
 * on the date of the exam (the exam may be entered retroactively for any previous course).
 *
 * @param array<string, string> $input
 * @return array<string, string> error messages indexed by field name
 */
function validateResultInput(PDO $pdo, array $input, ?int $resultId): array
{
    $errors = [];

    $groupId = intFromString($input['group_id']);
    $studentId = intFromString($input['student_id']);
    $curriculumId = intFromString($input['curriculum_id']);

    if ($groupId === null) {
        $errors['group_id'] = 'Выберите группу.';
    }

    $student = null;
    if ($studentId === null) {
        $errors['student_id'] = 'Выберите студента.';
    } else {
        $statement = $pdo->prepare(
            'SELECT s.id, s.group_id, sg.direction_id, sg.admission_year, d.duration_years
             FROM students s
             JOIN study_groups sg ON sg.id = s.group_id
             JOIN directions d ON d.id = sg.direction_id
             WHERE s.id = :id'
        );
        $statement->bindValue(':id', $studentId, PDO::PARAM_INT);
        $statement->execute();
        $student = $statement->fetch();
        if ($student === false) {
            $student = null;
            $errors['student_id'] = 'Такого студента нет в базе данных.';
        } elseif ($groupId !== null && (int) $student['group_id'] !== $groupId) {
            $errors['student_id'] = 'Выбранный студент не учится в выбранной группе.';
        }
    }

    $dateIsValid = false;
    if (!isValidDate($input['exam_date'])) {
        $errors['exam_date'] = 'Введите корректную дату экзамена.';
    } elseif ($input['exam_date'] > date('Y-m-d')) {
        $errors['exam_date'] = 'Дата экзамена не может быть в будущем.';
    } else {
        $dateIsValid = true;
    }

    $curriculum = null;
    if ($curriculumId === null) {
        $errors['curriculum_id'] = 'Выберите дисциплину.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id, direction_id, semester FROM curriculum
             WHERE id = :id AND attestation_type = :exam_type'
        );
        $statement->bindValue(':id', $curriculumId, PDO::PARAM_INT);
        $statement->bindValue(':exam_type', EXAM_TYPE, PDO::PARAM_STR);
        $statement->execute();
        $curriculum = $statement->fetch();
        if ($curriculum === false) {
            $curriculum = null;
            $errors['curriculum_id'] = 'Такой дисциплины (экзамена) нет в учебном плане.';
        }
    }

    if ($student !== null && $curriculum !== null && $dateIsValid) {
        $course = academicYearOfDate($input['exam_date']) - (int) $student['admission_year'] + 1;
        $firstSemester = ($course - 1) * 2 + 1;
        $lastSemester = $course * 2;

        if ((int) $curriculum['direction_id'] !== (int) $student['direction_id']) {
            $errors['curriculum_id'] = 'Эта дисциплина не входит в учебный план направления студента.';
        } elseif ($course < 1 || $course > (int) $student['duration_years']) {
            $errors['exam_date'] = 'На эту дату студент еще не учился или уже закончил обучение.';
        } elseif ((int) $curriculum['semester'] < $firstSemester || (int) $curriculum['semester'] > $lastSemester) {
            $errors['curriculum_id'] = 'Эта дисциплина изучается не на том курсе, на котором студент был на дату экзамена (курс ' . $course . ').';
        }
    }

    if (preg_match('/^\d{1,3}$/', $input['points']) !== 1 || (int) $input['points'] > 100) {
        $errors['points'] = 'Баллы: целое число от 0 до 100.';
    }
    if (preg_match('/^[2-5]$/', $input['grade']) !== 1) {
        $errors['grade'] = 'Выберите оценку от 2 до 5.';
    }

    if ($student !== null && $curriculum !== null && !isset($errors['curriculum_id'])) {
        $sql = 'SELECT COUNT(*) FROM results WHERE student_id = :student_id AND curriculum_id = :curriculum_id';
        if ($resultId !== null) {
            $sql .= ' AND id <> :id';
        }
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $statement->bindValue(':curriculum_id', $curriculumId, PDO::PARAM_INT);
        if ($resultId !== null) {
            $statement->bindValue(':id', $resultId, PDO::PARAM_INT);
        }
        $statement->execute();
        if ((int) $statement->fetchColumn() > 0) {
            $errors['curriculum_id'] = 'Результат по этой дисциплине для этого студента уже введен.';
        }
    }

    return $errors;
}

/**
 * @param array<string, string> $input validated form values
 */
function bindResultValues(PDOStatement $statement, array $input): void
{
    $grade = (int) $input['grade'];

    $statement->bindValue(':student_id', (int) $input['student_id'], PDO::PARAM_INT);
    $statement->bindValue(':curriculum_id', (int) $input['curriculum_id'], PDO::PARAM_INT);
    $statement->bindValue(':exam_date', $input['exam_date'], PDO::PARAM_STR);
    $statement->bindValue(':points', (int) $input['points'], PDO::PARAM_INT);
    $statement->bindValue(':grade', $grade, PDO::PARAM_INT);
    $statement->bindValue(':passed', $grade >= 3 ? 1 : 0, PDO::PARAM_INT);
}

/**
 * @param array<string, string> $input validated form values
 */
function insertResult(PDO $pdo, array $input): void
{
    $statement = $pdo->prepare(
        'INSERT INTO results (student_id, curriculum_id, exam_date, points, grade, passed)
         VALUES (:student_id, :curriculum_id, :exam_date, :points, :grade, :passed)'
    );
    bindResultValues($statement, $input);
    $statement->execute();
}

/**
 * @param array<string, string> $input validated form values
 */
function updateResult(PDO $pdo, int $resultId, array $input): void
{
    $statement = $pdo->prepare(
        'UPDATE results
         SET student_id = :student_id, curriculum_id = :curriculum_id, exam_date = :exam_date,
             points = :points, grade = :grade, passed = :passed
         WHERE id = :id'
    );
    bindResultValues($statement, $input);
    $statement->bindValue(':id', $resultId, PDO::PARAM_INT);
    $statement->execute();
}

function deleteResult(PDO $pdo, int $resultId): void
{
    $statement = $pdo->prepare('DELETE FROM results WHERE id = :id');
    $statement->bindValue(':id', $resultId, PDO::PARAM_INT);
    $statement->execute();
}
