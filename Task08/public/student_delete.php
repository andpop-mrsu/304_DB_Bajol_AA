<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/students.php';

$pageTitle = 'Удаление студента';
$academicYear = getCurrentAcademicYear();
$studentId = getIntParam('id');
$student = null;
$errorMessage = null;

try {
    $pdo = getConnection();
    if ($studentId !== null) {
        $student = fetchStudent($pdo, $academicYear, $studentId);
    }

    if ($student === null) {
        http_response_code(404);
    } elseif (isPostRequest()) {
        deleteStudent($pdo, $studentId);
        redirect('index.php?status=deleted');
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

        <?php if ($student === null): ?>
            <p class="message error">Студент не найден.</p>
            <p><a href="index.php">Вернуться к списку студентов</a></p>
        <?php else: ?>
            <p>Вы действительно хотите удалить студента
                <strong><?= e(formatFullName($student)) ?></strong> (группа <?= e($student['group_number']) ?>)?</p>
            <p class="warning">Вместе со студентом будут удалены все его результаты экзаменов. Это действие нельзя отменить.</p>
            <form method="post" class="buttons">
                <button type="submit" class="danger">Да, удалить</button>
                <a href="index.php">Отмена</a>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/../src/templates/footer.php'; ?>
