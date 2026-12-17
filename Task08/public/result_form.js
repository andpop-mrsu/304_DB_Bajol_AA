// Dependent drop-down lists of the exam result form:
// group -> students of the group; student + exam date -> disciplines of the student's curriculum
// for the course the student studied in on the date of the exam.
(function () {
    'use strict';

    var dataElement = document.getElementById('form-data');
    if (!dataElement) {
        return;
    }

    var data = JSON.parse(dataElement.textContent);
    var groupSelect = document.getElementById('group_id');
    var studentSelect = document.getElementById('student_id');
    var curriculumSelect = document.getElementById('curriculum_id');
    var dateInput = document.getElementById('exam_date');
    var courseHint = document.getElementById('course-hint');

    function clearOptions(select, placeholder) {
        select.innerHTML = '';
        var option = document.createElement('option');
        option.value = '';
        option.textContent = placeholder;
        select.appendChild(option);
    }

    function addOption(select, value, text, isSelected) {
        var option = document.createElement('option');
        option.value = String(value);
        option.textContent = text;
        option.selected = isSelected;
        select.appendChild(option);
    }

    function findStudent(id) {
        for (var i = 0; i < data.students.length; i++) {
            if (String(data.students[i].id) === String(id)) {
                return data.students[i];
            }
        }
        return null;
    }

    // The academic year starts on 1 September.
    function academicStartYear(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        if (!match) {
            return null;
        }
        var year = parseInt(match[1], 10);
        var month = parseInt(match[2], 10);
        return month >= 9 ? year : year - 1;
    }

    function fillStudents(preferred) {
        clearOptions(studentSelect, '— выберите студента —');
        var groupId = groupSelect.value;
        if (groupId === '') {
            return;
        }
        data.students.forEach(function (student) {
            if (String(student.groupId) === groupId) {
                addOption(studentSelect, student.id, student.name, String(student.id) === String(preferred));
            }
        });
    }

    function fillCurriculum(preferred) {
        clearOptions(curriculumSelect, '— выберите дисциплину —');
        courseHint.textContent = '';

        var student = findStudent(studentSelect.value);
        var startYear = academicStartYear(dateInput.value);
        if (!student || startYear === null) {
            return;
        }

        var course = startYear - student.admissionYear + 1;
        if (course < 1 || course > student.durationYears) {
            courseHint.textContent = 'На эту дату студент еще не учился или уже закончил обучение.';
            return;
        }
        courseHint.textContent = 'На эту дату студент учился на ' + course + ' курсе.';

        var firstSemester = (course - 1) * 2 + 1;
        var lastSemester = course * 2;
        data.curriculum.forEach(function (item) {
            if (item.directionId === student.directionId &&
                item.semester >= firstSemester && item.semester <= lastSemester) {
                addOption(
                    curriculumSelect,
                    item.id,
                    item.name + ' (семестр ' + item.semester + ')',
                    String(item.id) === String(preferred)
                );
            }
        });
    }

    groupSelect.addEventListener('change', function () {
        fillStudents('');
        fillCurriculum('');
    });

    studentSelect.addEventListener('change', function () {
        fillCurriculum(curriculumSelect.value);
    });

    dateInput.addEventListener('change', function () {
        fillCurriculum(curriculumSelect.value);
    });

    // Initial state (editing, preselected student or the form re-displayed after an error).
    fillStudents(studentSelect.getAttribute('data-selected'));
    fillCurriculum(curriculumSelect.getAttribute('data-selected'));
})();
