<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/students.php';
require_once __DIR__ . '/../src/results.php';

$pageTitle = 'Удаление результата экзамена';
$academicYear = getCurrentAcademicYear();
$resultId = getIntParam('id');
$result = null;
$student = null;
$errorMessage = null;

try {
    $pdo = getConnection();
    if ($resultId !== null) {
        $result = fetchResult($pdo, $resultId);
    }

    if ($result === null) {
        http_response_code(404);
    } else {
        $student = fetchStudent($pdo, $academicYear, (int) $result['student_id']);
        if (isPostRequest()) {
            deleteResult($pdo, $resultId);
            redirect('results.php?student_id=' . (int) $result['student_id'] . '&status=deleted');
        }
    }
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось выполнить операцию с базой данных.';
}

require __DIR__ . '/../src/templates/header.php';
?>
        <h1><?= e($pageTitle) ?></h1>

        <?php if ($errorMessage !== null): ?>
            <p class="message error"><?= e($errorMessage) ?></p>
        <?php endif; ?>

        <?php if ($result === null || $student === null): ?>
            <p class="message error">Результат экзамена не найден.</p>
            <p><a href="index.php">Вернуться к списку студентов</a></p>
        <?php else: ?>
            <p>Удалить результат экзамена «<?= e($result['discipline_name']) ?>»
                от <?= e(formatDate((string) $result['exam_date'])) ?>
                (оценка <?= e($result['grade']) ?>, баллов: <?= e($result['points']) ?>)
                у студента <strong><?= e(formatFullName($student)) ?></strong>?</p>
            <form method="post" class="buttons">
                <button type="submit" class="danger">Да, удалить</button>
                <a href="results.php?student_id=<?= (int) $result['student_id'] ?>">Отмена</a>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/../src/templates/footer.php'; ?>
