
document.addEventListener('DOMContentLoaded', function () {

    const container = document.getElementById(
        'questionContainer'
    );

    const template = document.getElementById(
        'questionTemplate'
    );

    const addButton = document.getElementById(
        'addQuestion'
    );

    const totalQuestions = document.getElementById(
        'totalQuestions'
    );

    const totalPoints = document.getElementById(
        'totalPoints'
    );

    if (!container || !template || !addButton) return;

    const MAX_QUESTIONS = 100;


    // ==========================
    // ADD QUESTION
    // ==========================

    function addQuestion(data = {}) {

        if (container.children.length >= MAX_QUESTIONS) {
            return;
        }

        const fragment = template.content.cloneNode(true);

        const card = fragment.querySelector('.question-card');
        // INITIAL QUESTION TYPE

        card.querySelector('[data-field="type"]').value =
            data.type ?? 'multiple_choice';

        card.querySelector('[data-field="answer_guide"]').value =
            data.answer_guide ?? '';

        card.querySelector('[data-field="question"]').value =
            data.question ?? '';

        card.querySelector('[data-field="points"]').value =
            data.points ?? 10;

        card.querySelector('[data-field="time_limit"]').value =
            data.time_limit ?? 30;

        card.querySelector('[data-field="correct_option"]').value =
            String(data.correct_option ?? 0);

        const options = Object.values(data.options ?? {});

        card.querySelectorAll('[data-option]')
            .forEach(function (input, index) {

                input.value = options[index] ?? '';

            });
        // CHANGE QUESTION TYPE

        card.querySelector('[data-field="type"]')
            .addEventListener('change', function () {

                updateQuestionType(card);

            });


        // DELETE QUESTION

        card.querySelector('.remove-question')
            .addEventListener('click', function () {

                if (container.children.length <= 1) {

                    alert('Quiz minimal memiliki satu pertanyaan.');

                    return;
                }

                if (!confirm('Hapus pertanyaan ini?')) {
                    return;
                }

                card.remove();

                reindexQuestions();
            });


        // UPDATE CORRECT ANSWER STYLE

        card.querySelector('[data-field="correct_option"]')
            .addEventListener('change', function () {

                highlightCorrectOption(card);

            });


        // UPDATE TOTAL POINTS

        card.querySelector('[data-field="points"]')
            .addEventListener('input', updateSummary);


        container.appendChild(fragment);

        updateQuestionType(card);

        reindexQuestions();
    }
    // ==========================
    // QUESTION TYPE
    // ==========================

    function updateQuestionType(card) {

        const type = card.querySelector(
            '[data-field="type"]'
        ).value;

        const isEssay = type === 'essay';

        const multipleChoiceSection = card.querySelector(
            '.multiple-choice-section'
        );

        const essaySection = card.querySelector(
            '.essay-section'
        );

        // Tampilkan section berdasarkan tipe soal
        multipleChoiceSection.classList.toggle(
            'd-none',
            isEssay
        );

        essaySection.classList.toggle(
            'd-none',
            !isEssay
        );

        // Aktifkan atau nonaktifkan pilihan jawaban
        multipleChoiceSection.querySelectorAll(
            'input, select, textarea'
        ).forEach(function (input) {

            input.disabled = isEssay;

            input.required = !isEssay;

        });

        // Aktifkan pedoman jawaban khusus Essay
        const answerGuide = card.querySelector(
            '[data-field="answer_guide"]'
        );

        answerGuide.disabled = !isEssay;

        answerGuide.required = false;

        // Highlight khusus pilihan ganda
        if (!isEssay) {

            highlightCorrectOption(card);

        }
    }


    // ==========================
    // CORRECT ANSWER HIGHLIGHT
    // ==========================

    function highlightCorrectOption(card) {

        const correct = card.querySelector(
            '[data-field="correct_option"]'
        ).value;

        card.querySelectorAll('.quiz-option-input')
            .forEach(function (row, index) {

                row.classList.toggle(
                    'correct-option',
                    String(index) === correct
                );

            });
    }


    // ==========================
    // REINDEX FORM INPUT
    // ==========================

    function reindexQuestions() {

        const cards = container.querySelectorAll(
            '.question-card'
        );

        cards.forEach(function (card, index) {

            card.querySelector('.question-number')
                .textContent = `Pertanyaan ${index + 1}`;

            card.querySelectorAll('[data-field]')
                .forEach(function (input) {

                    input.name =
                        `questions[${index}][${input.dataset.field}]`;

                });

            card.querySelectorAll('[data-option]')
                .forEach(function (input, optionIndex) {

                    input.name =
                        `questions[${index}][options][${optionIndex}]`;

                });

            card.querySelector('.remove-question').disabled =
                cards.length === 1;

        });

        addButton.disabled = cards.length >= MAX_QUESTIONS;

        updateSummary();
    }


    // ==========================
    // SUMMARY
    // ==========================

    function updateSummary() {

        const cards = container.querySelectorAll(
            '.question-card'
        );

        let points = 0;

        cards.forEach(function (card) {

            const value = Number(
                card.querySelector('[data-field="points"]').value
            );

            points += Number.isFinite(value)
                ? Math.max(0, value)
                : 0;

        });

        totalQuestions.textContent =
            `${cards.length} Soal`;

        totalPoints.textContent =
            `${points} Total Poin`;
    }


    // ==========================
    // ADD QUESTION BUTTON
    // ==========================

    addButton.addEventListener('click', function () {

        addQuestion();

        container.lastElementChild?.scrollIntoView({

            behavior: 'smooth',

            block: 'center',

        });

    });


    // ==========================
    // INITIAL DATA
    // ==========================

    const initial = Object.values(
        window.quizEditorInitial ?? {}
    );

    if (initial.length > 0) {

        initial.forEach(function (question) {

            addQuestion(question);

        });

    } else {

        addQuestion();

    }

});
