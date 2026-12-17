<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/students.php';
require_once __DIR__ . '/../src/results.php';

$pageTitle = 'Результаты экзаменов';
$academicYear = getCurrentAcademicYear();
$studentId = getIntParam('student_id');
$student = null;
$results = [];
$errorMessage = null;
$statusMessage = getStatusMessage([
    'created' => 'Результат экзамена добавлен.',
    'updated' => 'Результат экзамена сохранен.',
    'deleted' => 'Результат экзамена удален.',
]);

try {
    $pdo = getConnection();
    if ($studentId !== null) {
        $student = fetchStudent($pdo, $academicYear, $studentId);
    }

    if ($student === null) {
        http_response_code(404);
    } else {
        $results = fetchStudentResults($pdo, $studentId);
    }
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось получить данные из базы данных.';
}

require __DIR__ . '/../src/templates/header.php';
?>
        <h1>Результаты экзаменов</h1>

        <?php if ($errorMessage !== null): ?>
            <p class="message error"><?= e($errorMessage) ?></p>
        <?php endif; ?>
        <?php if ($statusMessage !== null): ?>
            <p class="message success"><?= e($statusMessage) ?></p>
        <?php endif; ?>

        <?php if ($student === null): ?>
            <p class="message error">Студент не найден.</p>
        <?php else: ?>
            <p>
                Студент: <strong><?= e(formatFullName($student)) ?></strong>,
                группа <?= e($student['group_number']) ?> (<?= e($student['direction_name']) ?>)
            </p>

            <?php if (count($results) === 0): ?>
                <p>Результатов экзаменов пока нет.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Дата</th>
                            <th>Дисциплина</th>
                            <th>Семестр</th>
                            <th>Баллы</th>
                            <th>Оценка</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $result): ?>
                            <tr>
                                <td><?= e(formatDate((string) $result['exam_date'])) ?></td>
                                <td><?= e($result['discipline_name']) ?></td>
                                <td><?= e($result['semester']) ?></td>
                                <td><?= e($result['points']) ?></td>
                                <td><?= e($result['grade']) ?></td>
                                <td class="actions">
                                    <a href="result_form.php?id=<?= (int) $result['id'] ?>">Редактировать</a>
                                    <a href="result_delete.php?id=<?= (int) $result['id'] ?>">Удалить</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <p>
                <a class="button" href="result_form.php?student_id=<?= (int) $student['id'] ?>">Добавить результат</a>
            </p>
        <?php endif; ?>
        <p><a href="index.php">← К списку студентов</a></p>
<?php require __DIR__ . '/../src/templates/footer.php'; ?>
