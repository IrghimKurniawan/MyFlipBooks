document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('essayGradingForm');

    if (!form) return;

    const pointInputs = form.querySelectorAll(
        '.essay-point-input'
    );

    const essayTotalPoints = document.getElementById(
        'essayTotalPoints'
    );

    const finalEarnedPoints = document.getElementById(
        'finalEarnedPoints'
    );

    const finalScore = document.getElementById(
        'finalScore'
    );

    const publishButton = document.getElementById(
        'publishGradeButton'
    );

    const earnedPoints = Number(
        form.dataset.earnedPoints || 0
    );

    const maxPoints = Number(
        form.dataset.maxPoints || 0
    );

    let submitting = false;


    // ==========================
    // CALCULATE FINAL SCORE
    // ==========================

    function calculateScore() {

        let essayPoints = 0;

        let allValid = pointInputs.length > 0;

        pointInputs.forEach(function (input) {

            const rawValue = input.value.trim();

            const value = Number(rawValue);

            const max = Number(input.max);

            const isValid =
                rawValue !== '' &&
                Number.isInteger(value) &&
                value >= 0 &&
                value <= max;

            input.classList.toggle(
                'is-invalid',
                rawValue !== '' && !isValid
            );

            input.setAttribute(
                'aria-invalid',
                String(!isValid)
            );

            if (!isValid) {

                allValid = false;

                return;

            }

            essayPoints += value;

        });


        // Total seluruh poin

        const totalPoints = earnedPoints + essayPoints;


        // Normalisasi nilai ke skala 100

        const score = maxPoints > 0
            ? (totalPoints / maxPoints) * 100
            : 0;


        // Update tampilan

        essayTotalPoints.textContent = essayPoints;

        finalEarnedPoints.textContent = totalPoints;

        finalScore.textContent = allValid
            ? score.toFixed(2)
            : '-';


        // Tombol hanya aktif jika semua poin valid

        publishButton.disabled =
            !allValid || submitting;

        return allValid;

    }


    // ==========================
    // REALTIME POINT INPUT
    // ==========================

    pointInputs.forEach(function (input) {

        input.addEventListener(
            'input',
            calculateScore
        );

        input.addEventListener(
            'change',
            calculateScore
        );

    });


    // ==========================
    // SUBMIT GRADING
    // ==========================

    form.addEventListener('submit', function (event) {

        // Hindari double submit

        if (submitting) {

            event.preventDefault();

            return;

        }


        // Validasi seluruh poin

        if (!calculateScore()) {

            event.preventDefault();

            alert(
                'Pastikan seluruh poin essay sudah diisi dengan benar.'
            );

            return;

        }


        // Konfirmasi penerbitan nilai

        const confirmed = confirm(

            'Apakah seluruh jawaban essay sudah dikoreksi?\n\n' +

            'Nilai akan diterbitkan ke Rekapitulasi Nilai ' +

            'dan koreksi essay tidak dapat dilakukan ulang.'

        );

        if (!confirmed) {

            event.preventDefault();

            return;

        }


        // Lock tombol submit

        submitting = true;

        publishButton.disabled = true;

        publishButton.innerHTML = `
            <span class="spinner-border spinner-border-sm me-2"
                aria-hidden="true">
            </span>

            Menyimpan Koreksi...
        `;

    });


    // ==========================
    // INITIAL CALCULATION
    // ==========================

    calculateScore();

});