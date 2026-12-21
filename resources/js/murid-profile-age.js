document.addEventListener('DOMContentLoaded', function () {
    const dobInput = document.getElementById('birth_date');
    const ageInput = document.getElementById('age_preview');
    if (!dobInput || !ageInput) return;

    const calcAge = () => {
        if (!dobInput.value) {
            ageInput.value = '';
            return;
        }
        const dob = new Date(dobInput.value + 'T00:00:00');
        if (Number.isNaN(dob.getTime())) return;
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const m = today.getMonth() - dob.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        ageInput.value = age >= 0 ? age : '';
    };

    dobInput.addEventListener('change', calcAge);
    calcAge();
});
