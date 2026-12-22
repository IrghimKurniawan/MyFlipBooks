document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('mktSearchInput');
    const branchFilter = document.getElementById('mktBranchFilter');
    const rows = document.querySelectorAll('#mktPesertaTable tbody tr');

    function applyFilter() {
        const kw = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const br = (branchFilter ? branchFilter.value : '').toLowerCase().trim();

        rows.forEach((tr) => {
            if (tr.querySelector('td[colspan]')) return;
            const text = tr.textContent.toLowerCase();
            const matchKw = !kw || text.includes(kw);
            const matchBr = !br || text.includes(br);
            tr.style.display = (matchKw && matchBr) ? '' : 'none';
        });
    }

    if (searchInput) searchInput.addEventListener('input', applyFilter);
    if (branchFilter) branchFilter.addEventListener('change', applyFilter);
});