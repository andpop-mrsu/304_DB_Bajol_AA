<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$academicYear = getCurrentAcademicYear();
$groupNumbers = [];
$students = [];
$selectedGroup = null;
$errorMessage = null;

try {
    $pdo = getConnection();
    $groupNumbers = fetchActiveGroupNumbers($pdo, $academicYear);

    $requestedGroup = $_GET['group'] ?? '';
    if (is_string($requestedGroup) && $requestedGroup !== '') {
        if (preg_match('/^\d+$/', $requestedGroup) === 1 && in_array((int) $requestedGroup, $groupNumbers, true)) {
            $selectedGroup = (int) $requestedGroup;
        } else {
            $errorMessage = 'Такой группы нет в списке действующих. Показаны все группы.';
        }
    }

    $students = fetchStudents($pdo, $academicYear, $selectedGroup);
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось получить данные из базы данных.';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Список студентов</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #222; }
        h1 { font-size: 24px; }
        form { margin: 16px 0; }
        select, button { font-size: 16px; padding: 4px 8px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #999; padding: 6px 10px; text-align: left; }
        th { background: #e8eef7; }
        .error { color: #b00020; }
    </style>
</head>
<body>
    <h1>Список студентов действующих групп</h1>
    <p>Учебный год: <?= $academicYear ?>/<?= $academicYear + 1 ?></p>

    <form method="get" action="index.php">
        <label for="group">Группа:</label>
        <select name="group" id="group">
            <option value="">Все группы</option>
            <?php foreach ($groupNumbers as $groupNumber): ?>
                <option value="<?= $groupNumber ?>"<?php if ($groupNumber === $selectedGroup): ?> selected<?php endif; ?>><?= $groupNumber ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($errorMessage !== null): ?>
        <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (count($students) === 0): ?>
        <p>Студенты не найдены.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Группа</th>
                    <th>Направление подготовки</th>
                    <th>ФИО</th>
                    <th>Пол</th>
                    <th>Дата рождения</th>
                    <th>Номер студенческого билета</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $student['group_number'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $student['direction_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(formatFullName($student), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $student['gender'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(formatDate((string) $student['birth_date']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $student['student_card_number'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
