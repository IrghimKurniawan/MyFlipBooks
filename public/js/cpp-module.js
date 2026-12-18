document.addEventListener('DOMContentLoaded', function () {

    // ==========================
    // PERHITUNGAN STOK BUKU
    // ==========================

    const stockForm = document.getElementById('cpp-stock-form');

    if (stockForm) {

        const fields = [
            'opening_stock',
            'stock_in',
            'stock_out',
            'selling_price'
        ];

        const endingPreview =
            document.getElementById('cpp-ending-preview');

        const totalPreview =
            document.getElementById('cpp-total-preview');

        const warning =
            document.getElementById('cpp-negative-warning');

        const stockOut =
            document.getElementById('stock_out');

        const numberFormatter = new Intl.NumberFormat('id-ID');

        const currencyFormatter = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 2
        });

        function calculateStock() {

            const values = fields.map(function (id) {
                return document.getElementById(id).valueAsNumber;
            });

            if (values.some(value => !Number.isFinite(value))) {

                endingPreview.textContent = '—';

                totalPreview.textContent = '—';

                warning.hidden = true;

                stockOut.setCustomValidity('');

                return;
            }

            const [opening, incoming, outgoing, price] = values;

            const endingStock = opening + incoming - outgoing;

            const totalPrice = endingStock * price;

            endingPreview.textContent =
                numberFormatter.format(endingStock);

            totalPreview.textContent =
                currencyFormatter.format(totalPrice);

            warning.hidden = endingStock >= 0;

            stockOut.setCustomValidity(
                endingStock < 0
                    ? 'Stok akhir tidak boleh negatif.'
                    : ''
            );

        }

        fields.forEach(function (id) {

            document.getElementById(id)
                .addEventListener('input', calculateStock);

        });

        calculateStock();

    }


    // ==========================
    // PREVIEW DATA PESERTA
    // ==========================

    const studentSelect =
        document.getElementById('student_id');

    if (studentSelect) {

        const emptyState =
            document.getElementById('cpp-participant-empty');

        const detail =
            document.getElementById('cpp-participant-detail');

        function showParticipant() {

            const selectedOption =
                studentSelect.selectedOptions[0];

            const selected = Boolean(
                selectedOption && selectedOption.value
            );

            emptyState.hidden = selected;

            detail.hidden = !selected;

            const fields = [
                'name',
                'email',
                'language',
                'status',
                'expiry'
            ];

            fields.forEach(function (key) {

                document.getElementById(
                    'cpp-preview-' + key
                ).textContent = selected
                        ? (selectedOption.dataset[key] || '-')
                        : '';

            });

        }

        studentSelect.addEventListener(
            'change',
            showParticipant
        );

        showParticipant();

    }

});