<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/students.php';

$pageTitle = 'Студенты';
$academicYear = getCurrentAcademicYear();
$groups = [];
$students = [];
$selectedGroupId = null;
$errorMessage = null;
$statusMessage = getStatusMessage([
    'created' => 'Студент добавлен.',
    'updated' => 'Данные студента сохранены.',
    'deleted' => 'Студент удален.',
]);

try {
    $pdo = getConnection();
    $groups = fetchGroups($pdo, $academicYear);
    $groupIds = array_map(static fn(array $group): int => (int) $group['group_id'], $groups);

    $requestedGroup = $_GET['group_id'] ?? '';
    if (is_string($requestedGroup) && $requestedGroup !== '') {
        $requestedGroupId = intFromString($requestedGroup);
        if ($requestedGroupId !== null && in_array($requestedGroupId, $groupIds, true)) {
            $selectedGroupId = $requestedGroupId;
        } else {
            $errorMessage = 'Такой группы нет в справочнике. Показаны все студенты.';
        }
    }

    $students = fetchStudents($pdo, $academicYear, $selectedGroupId);
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось получить данные из базы данных.';
}

require __DIR__ . '/../src/templates/header.php';
?>
        <h1>Студенты</h1>

        <?php if ($statusMessage !== null): ?>
            <p class="message success"><?= e($statusMessage) ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== null): ?>
            <p class="message error"><?= e($errorMessage) ?></p>
        <?php endif; ?>

        <form method="get" action="index.php" class="filter">
            <label for="group_id">Группа:</label>
            <select name="group_id" id="group_id">
                <option value="">Все группы</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?= (int) $group['group_id'] ?>"<?php if ((int) $group['group_id'] === $selectedGroupId): ?> selected<?php endif; ?>><?= e(formatGroupLabel($group)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Показать</button>
        </form>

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
                        <th>Номер студ. билета</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= e($student['group_number']) ?></td>
                            <td><?= e($student['direction_name']) ?></td>
                            <td><?= e(formatFullName($student)) ?></td>
                            <td><?= e($student['gender']) ?></td>
                            <td><?= e(formatDate((string) $student['birth_date'])) ?></td>
                            <td><?= e($student['student_card_number']) ?></td>
                            <td class="actions">
                                <a href="student_form.php?id=<?= (int) $student['id'] ?>">Редактировать</a>
                                <a href="student_delete.php?id=<?= (int) $student['id'] ?>">Удалить</a>
                                <a href="results.php?student_id=<?= (int) $student['id'] ?>">Результаты экзаменов</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <p>
            <a class="button" href="student_form.php<?php if ($selectedGroupId !== null): ?>?group_id=<?= $selectedGroupId ?><?php endif; ?>">Добавить</a>
        </p>
<?php require __DIR__ . '/../src/templates/footer.php'; ?>
