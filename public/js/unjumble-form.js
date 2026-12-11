document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('sentencesContainer');
    const addBtn = document.getElementById('addSentenceBtn');
    if (!container) return;

    function reindexRows() {
        const items = container.querySelectorAll('.sentence-row');
        items.forEach((item, i) => {
            item.dataset.index = String(i);
            const label = item.querySelector('.sentence-number');
            if (label) label.textContent = `Kalimat #${i + 1}`;
            item.querySelectorAll('input, select').forEach((el) => {
                if (el.name) {
                    el.name = el.name.replace(/sentences\[\d+\]/, `sentences[${i}]`);
                }
            });
        });
    }

    addBtn?.addEventListener('click', function () {
        const nextIdx = container.querySelectorAll('.sentence-row').length;
        const div = document.createElement('div');
        div.className = 'border rounded-3 p-3 bg-light sentence-row';
        div.dataset.index = String(nextIdx);
        div.innerHTML = `
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fw-semibold small text-dark sentence-number">Kalimat #${nextIdx + 1}</span>
                <button type="button" class="btn btn-sm btn-outline-danger remove-sentence-btn">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label small mb-1">Kalimat Urutan Benar <span class="text-danger">*</span></label>
                    <input type="text" name="sentences[${nextIdx}][sentence_text]" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Petunjuk / Clue</label>
                    <input type="text" name="sentences[${nextIdx}][clue_text]" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Mode Pemecahan Kata</label>
                    <select name="sentences[${nextIdx}][delimiter]" class="form-select form-select-sm">
                        <option value="auto" selected>Otomatis (Spasi / Karakter)</option>
                        <option value="pipe">Pemisah Tanda | (Frasa)</option>
                    </select>
                </div>
            </div>
        `;
        container.appendChild(div);
        reindexRows();
    });

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-sentence-btn');
        if (!btn) return;
        const rows = container.querySelectorAll('.sentence-row');
        if (rows.length <= 1) return;
        btn.closest('.sentence-row')?.remove();
        reindexRows();
    });
});