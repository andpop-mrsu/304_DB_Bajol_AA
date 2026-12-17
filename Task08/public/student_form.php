<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/students.php';

$academicYear = getCurrentAcademicYear();
$studentId = getIntParam('id');
$isEdit = $studentId !== null;
$pageTitle = $isEdit ? 'Редактирование студента' : 'Новый студент';
$groups = [];
$errors = [];
$errorMessage = null;
$notFound = false;
$values = [
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'birth_date' => '',
    'gender' => '',
    'group_id' => '',
    'student_card_number' => '',
];

try {
    $pdo = getConnection();
    $groups = fetchGroups($pdo, $academicYear);
    $groupIds = array_map(static fn(array $group): int => (int) $group['group_id'], $groups);

    if ($isEdit) {
        $student = fetchStudent($pdo, $academicYear, $studentId);
        if ($student === null) {
            $notFound = true;
            http_response_code(404);
        } else {
            foreach (array_keys($values) as $field) {
                $values[$field] = (string) ($student[$field] ?? '');
            }
        }
    } else {
        $presetGroupId = getIntParam('group_id');
        if ($presetGroupId !== null) {
            $values['group_id'] = (string) $presetGroupId;
        }
    }

    if (!$notFound && isPostRequest()) {
        $values = readStudentInput();
        $errors = validateStudentInput($pdo, $values, $groupIds, $studentId);

        if (count($errors) === 0) {
            if ($isEdit) {
                updateStudent($pdo, $studentId, $values);
                redirect('index.php?status=updated');
            }
            insertStudent($pdo, $values);
            redirect('index.php?status=created');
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

        <?php if ($notFound): ?>
            <p class="message error">Студент не найден.</p>
            <p><a href="index.php">Вернуться к списку студентов</a></p>
        <?php else: ?>
            <form method="post" class="data-form">
                <div class="field">
                    <label for="last_name">Фамилия</label>
                    <input type="text" id="last_name" name="last_name" maxlength="50" required value="<?= e($values['last_name']) ?>">
                    <?php if (isset($errors['last_name'])): ?><span class="field-error"><?= e($errors['last_name']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="first_name">Имя</label>
                    <input type="text" id="first_name" name="first_name" maxlength="50" required value="<?= e($values['first_name']) ?>">
                    <?php if (isset($errors['first_name'])): ?><span class="field-error"><?= e($errors['first_name']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="middle_name">Отчество (если есть)</label>
                    <input type="text" id="middle_name" name="middle_name" maxlength="50" value="<?= e($values['middle_name']) ?>">
                    <?php if (isset($errors['middle_name'])): ?><span class="field-error"><?= e($errors['middle_name']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="birth_date">Дата рождения</label>
                    <input type="date" id="birth_date" name="birth_date" required value="<?= e($values['birth_date']) ?>">
                    <?php if (isset($errors['birth_date'])): ?><span class="field-error"><?= e($errors['birth_date']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <span class="label">Пол</span>
                    <label class="inline"><input type="radio" name="gender" value="М"<?php if ($values['gender'] === 'М'): ?> checked<?php endif; ?> required> Мужской</label>
                    <label class="inline"><input type="radio" name="gender" value="Ж"<?php if ($values['gender'] === 'Ж'): ?> checked<?php endif; ?>> Женский</label>
                    <?php if (isset($errors['gender'])): ?><span class="field-error"><?= e($errors['gender']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="group_id">Группа</label>
                    <select id="group_id" name="group_id" required>
                        <option value="">— выберите группу —</option>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?= (int) $group['group_id'] ?>"<?php if ((string) $group['group_id'] === $values['group_id']): ?> selected<?php endif; ?>><?= e(formatGroupLabel($group)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['group_id'])): ?><span class="field-error"><?= e($errors['group_id']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="student_card_number">Номер студенческого билета</label>
                    <input type="text" id="student_card_number" name="student_card_number" maxlength="20" required value="<?= e($values['student_card_number']) ?>">
                    <?php if (isset($errors['student_card_number'])): ?><span class="field-error"><?= e($errors['student_card_number']) ?></span><?php endif; ?>
                </div>
                <div class="buttons">
                    <button type="submit">Сохранить</button>
                    <a href="index.php">Отмена</a>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/../src/templates/footer.php'; ?>
