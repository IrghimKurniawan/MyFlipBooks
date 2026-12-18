document.addEventListener('DOMContentLoaded', function () {
    const branch = document.getElementById('branch');
    const language = document.getElementById('language');
    const classType = document.getElementById('class_type');
    const startDate = document.getElementById('start_date');
    const teacher = document.getElementById('teacher_id');
    const student = document.getElementById('student_id');
    const groupName = document.getElementById('cpp-group-name');

    if (!branch || !language || !classType || !startDate ||
        !teacher || !student || !groupName) {
        return;
    }

    const languageCodes = {
        en: 'ENG',
        ja: 'JPN',
        ko: 'KOR',
        zh: 'CHN',
        ar: 'ARB',
        de: 'GER',
        fr: 'FRE',
        id: 'IDN',
        bipa: 'BIPA',
        ru: 'RUS',
        es: 'SPA',
        it: 'ITA',
        nl: 'DUT',
        ref: 'REF'
    };

    function shortName(name) {
        const words = name.trim().split(/\s+/);

        const suffixes = [
            'JR', 'JUNIOR', 'SR', 'SENIOR', 'II', 'III', 'IV'
        ];

        while (
            words.length > 1 &&
            suffixes.includes(
                words[words.length - 1]
                    .toUpperCase()
                    .replace(/\.+$/, '')
            )
        ) {
            words.pop();
        }

        return words[words.length - 1];
    }

    function formatDate(value) {
        if (!value) return '';

        const [year, month, day] = value.split('-');

        return year.slice(-2) + month + day;
    }

    function generateGroupName() {
        const teacherName =
            teacher.selectedOptions[0]?.dataset.name || '';

        const studentName =
            student.selectedOptions[0]?.dataset.name || '';

        const parts = [
            branch.value.trim(),
            languageCodes[language.value] || language.value,
            classType.value.trim().charAt(0),
            formatDate(startDate.value),
            shortName(teacherName),
            shortName(studentName)
        ];

        if (parts.some(part => !part)) {
            groupName.value = '';
            return;
        }

        groupName.value = parts
            .map(part => part.trim()
                .replace(/\s+/g, ' ')
                .replace(/\//g, '-')
                .toUpperCase())
            .join('/');
    }

    const fields = [
        branch,
        language,
        classType,
        startDate,
        teacher,
        student
    ];

    fields.forEach(field => {
        field.addEventListener('input', generateGroupName);
        field.addEventListener('change', generateGroupName);
    });

    generateGroupName();
});