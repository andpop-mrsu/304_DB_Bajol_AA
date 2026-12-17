<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/students.php';
require_once __DIR__ . '/../src/results.php';

$academicYear = getCurrentAcademicYear();
$resultId = getIntParam('id');
$isEdit = $resultId !== null;
$pageTitle = $isEdit ? 'Редактирование результата экзамена' : 'Новый результат экзамена';
$groups = [];
$errors = [];
$errorMessage = null;
$notFound = false;
$formDataJson = '{}';
$backUrl = 'index.php';
$values = [
    'group_id' => '',
    'student_id' => '',
    'curriculum_id' => '',
    'exam_date' => date('Y-m-d'),
    'points' => '',
    'grade' => '',
];

try {
    $pdo = getConnection();
    $groups = fetchGroups($pdo, $academicYear);

    if ($isEdit) {
        $result = fetchResult($pdo, $resultId);
        if ($result === null) {
            $notFound = true;
            http_response_code(404);
        } else {
            $values = [
                'group_id' => (string) $result['group_id'],
                'student_id' => (string) $result['student_id'],
                'curriculum_id' => (string) $result['curriculum_id'],
                'exam_date' => (string) $result['exam_date'],
                'points' => (string) $result['points'],
                'grade' => (string) ($result['grade'] ?? ''),
            ];
        }
    } else {
        $presetStudentId = getIntParam('student_id');
        if ($presetStudentId !== null) {
            $presetStudent = fetchStudent($pdo, $academicYear, $presetStudentId);
            if ($presetStudent !== null) {
                $values['student_id'] = (string) $presetStudent['id'];
                $values['group_id'] = (string) $presetStudent['group_id'];
            }
        }
    }

    if (!$notFound && isPostRequest()) {
        $values = readResultInput();
        $errors = validateResultInput($pdo, $values, $resultId);

        if (count($errors) === 0) {
            if ($isEdit) {
                updateResult($pdo, $resultId, $values);
            } else {
                insertResult($pdo, $values);
            }
            redirect('results.php?student_id=' . (int) $values['student_id'] . '&status=' . ($isEdit ? 'updated' : 'created'));
        }
    }

    if (intFromString($values['student_id']) !== null) {
        $backUrl = 'results.php?student_id=' . (int) $values['student_id'];
    }

    // Data for the dependent drop-down lists (see public/result_form.js).
    $formData = [
        'students' => array_map(static fn(array $row): array => [
            'id' => (int) $row['id'],
            'groupId' => (int) $row['group_id'],
            'directionId' => (int) $row['direction_id'],
            'admissionYear' => (int) $row['admission_year'],
            'durationYears' => (int) $row['duration_years'],
            'name' => formatFullName($row),
        ], fetchStudentsForResultForm($pdo)),
        'curriculum' => array_map(static fn(array $row): array => [
            'id' => (int) $row['id'],
            'directionId' => (int) $row['direction_id'],
            'semester' => (int) $row['semester'],
            'name' => (string) $row['name'],
        ], fetchExamCurriculum($pdo)),
    ];
    $formDataJson = json_encode(
        $formData,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    );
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
            <p class="message error">Результат экзамена не найден.</p>
            <p><a href="index.php">Вернуться к списку студентов</a></p>
        <?php elseif ($errorMessage === null): ?>
            <noscript><p class="message error">Для работы формы необходим JavaScript.</p></noscript>
            <form method="post" class="data-form">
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
                    <label for="student_id">Студент</label>
                    <select id="student_id" name="student_id" required data-selected="<?= e($values['student_id']) ?>">
                        <option value="">— выберите студента —</option>
                    </select>
                    <?php if (isset($errors['student_id'])): ?><span class="field-error"><?= e($errors['student_id']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="exam_date">Дата экзамена</label>
                    <input type="date" id="exam_date" name="exam_date" required max="<?= e(date('Y-m-d')) ?>" value="<?= e($values['exam_date']) ?>">
                    <?php if (isset($errors['exam_date'])): ?><span class="field-error"><?= e($errors['exam_date']) ?></span><?php endif; ?>
                    <span class="hint" id="course-hint"></span>
                </div>
                <div class="field">
                    <label for="curriculum_id">Дисциплина</label>
                    <select id="curriculum_id" name="curriculum_id" required data-selected="<?= e($values['curriculum_id']) ?>">
                        <option value="">— выберите дисциплину —</option>
                    </select>
                    <?php if (isset($errors['curriculum_id'])): ?><span class="field-error"><?= e($errors['curriculum_id']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="points">Баллы (0–100)</label>
                    <input type="number" id="points" name="points" min="0" max="100" step="1" required value="<?= e($values['points']) ?>">
                    <?php if (isset($errors['points'])): ?><span class="field-error"><?= e($errors['points']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="grade">Оценка</label>
                    <select id="grade" name="grade" required>
                        <option value="">— выберите оценку —</option>
                        <?php foreach ([5, 4, 3, 2] as $grade): ?>
                            <option value="<?= $grade ?>"<?php if ((string) $grade === $values['grade']): ?> selected<?php endif; ?>><?= $grade ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['grade'])): ?><span class="field-error"><?= e($errors['grade']) ?></span><?php endif; ?>
                </div>
                <div class="buttons">
                    <button type="submit">Сохранить</button>
                    <a href="<?= e($backUrl) ?>">Отмена</a>
                </div>
            </form>
            <script id="form-data" type="application/json"><?= $formDataJson ?></script>
            <script src="result_form.js"></script>
        <?php endif; ?>
<?php require __DIR__ . '/../src/templates/footer.php'; ?>
