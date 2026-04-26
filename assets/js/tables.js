// ============================================================
//  assets/js/tables.js
//  Table Search, Sort, Pagination na Form Validation
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // -------------------------------------------------------
    //  Combined filter engine — search + selects zinafanya
    //  kazi pamoja bila kufuta matokeo ya filter nyingine
    // -------------------------------------------------------
    function applyAllFilters(tableWrap) {
        const searchInput = tableWrap.querySelector('.table-search input');
        const query       = searchInput ? searchInput.value.toLowerCase().trim() : '';

        // Kusanya filters zote za select zilizochaguliwa
        const activeFilters = [];
        tableWrap.querySelectorAll('.table-filter').forEach(function (sel) {
            const val = sel.value.toLowerCase();
            const col = parseInt(sel.getAttribute('data-col') || '-1');
            if (val !== '' && col >= 0) {
                activeFilters.push({ col: col, val: val });
            }
        });

        const rows    = tableWrap.querySelectorAll('.data-table tbody tr');
        let   visible = 0;

        rows.forEach(function (row) {
            const cells   = row.querySelectorAll('td');
            const rowText = row.textContent.toLowerCase();

            // Angalia search query
            const matchesSearch = !query || rowText.includes(query);

            // Angalia kila filter — zote lazima zifanane
           const matchesFilters = activeFilters.every(function (f) {
                 const cell = cells[f.col];
                  if (!cell) return true;
                 return cell.textContent.trim().toLowerCase() === f.val;
            });

            const show = matchesSearch && matchesFilters;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        // Sasisha counter
        const countEl = tableWrap.querySelector('.table-count');
        if (countEl) {
            countEl.textContent = `Showing ${visible} record${visible !== 1 ? 's' : ''}`;
        }
    }

    // -------------------------------------------------------
    //  Live Search
    // -------------------------------------------------------
    document.querySelectorAll('.table-search input').forEach(function (input) {
        input.addEventListener('input', function () {
            applyAllFilters(this.closest('.data-table-wrap'));
        });
    });

    // -------------------------------------------------------
    //  Filter by select (gender, status, n.k)
    // -------------------------------------------------------
    document.querySelectorAll('.table-filter').forEach(function (select) {
        select.addEventListener('change', function () {
            applyAllFilters(this.closest('.data-table-wrap'));
        });
    });

    // -------------------------------------------------------
    //  Reset filters button (kama ipo)
    // -------------------------------------------------------
    document.querySelectorAll('.table-reset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const wrap = this.closest('.data-table-wrap');
            wrap.querySelectorAll('.table-filter').forEach(s => s.value = '');
            const searchInput = wrap.querySelector('.table-search input');
            if (searchInput) searchInput.value = '';
            applyAllFilters(wrap);
        });
    });

    // -------------------------------------------------------
    //  Table column sorting
    // -------------------------------------------------------
    document.querySelectorAll('.data-table thead th[data-sort]').forEach(function (th) {
        th.style.cursor = 'pointer';
        th.addEventListener('click', function () {
            const table  = this.closest('.data-table');
            const colIdx = Array.from(this.parentNode.children).indexOf(this);
            const asc    = this.classList.toggle('sorted-asc');

            table.querySelectorAll('thead th').forEach(h => {
                if (h !== this) h.classList.remove('sorted', 'sorted-asc');
            });
            this.classList.add('sorted');

            const tbody = table.querySelector('tbody');
            const rows  = Array.from(tbody.querySelectorAll('tr'));

            rows.sort(function (a, b) {
                const aText = a.querySelectorAll('td')[colIdx]?.textContent.trim() || '';
                const bText = b.querySelectorAll('td')[colIdx]?.textContent.trim() || '';
                return asc
                    ? aText.localeCompare(bText, undefined, { numeric: true })
                    : bText.localeCompare(aText, undefined, { numeric: true });
            });

            rows.forEach(row => tbody.appendChild(row));
        });
    });

    // -------------------------------------------------------
    //  Delete confirmation modal
    // -------------------------------------------------------
    document.querySelectorAll('[data-confirm-delete]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const url  = this.getAttribute('href') || this.getAttribute('data-url');
            const name = this.getAttribute('data-name') || 'this record';
            showConfirmModal(
                'Confirm Delete',
                `Are you sure you want to delete <strong>${name}</strong>? This action cannot be undone.`,
                function () { window.location.href = url; }
            );
        });
    });

    // -------------------------------------------------------
    //  Toggle status bila reload
    // -------------------------------------------------------
    document.querySelectorAll('[data-toggle-status]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url = this.getAttribute('data-url');
            const row = this.closest('tr');

            fetch(url, { method: 'POST' })
                .then(r => r.json())
                .then(function (data) {
                    if (data.success) {
                        const badge = row.querySelector('.badge-custom');
                        if (badge) {
                            badge.className = `badge-custom ${data.status === 'active' ? 'badge-success' : 'badge-secondary'}`;
                            badge.textContent = data.status === 'active' ? 'Active' : 'Inactive';
                        }
                        showToast(data.message, 'success');
                    }
                })
                .catch(() => showToast('An error occurred', 'error'));
        });
    });

});

// -------------------------------------------------------
//  Confirm delete modal
// -------------------------------------------------------
function showConfirmModal(title, body, onConfirm) {
    const existing = document.getElementById('confirmModal');
    if (existing) existing.remove();

    const modal = document.createElement('div');
    modal.id        = 'confirmModal';
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered modal-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" style="font-family:'Sora',sans-serif;font-size:1rem;font-weight:700;">
                        <i class="bi bi-exclamation-triangle text-danger me-2"></i>${title}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="font-size:0.9rem;">${body}</div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-primary-custom" style="background:#dc2626;" id="confirmDeleteBtn">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>`;

    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();

    document.getElementById('confirmDeleteBtn').addEventListener('click', function () {
        bsModal.hide();
        if (onConfirm) onConfirm();
    });
}

// -------------------------------------------------------
//  Toast notification
// -------------------------------------------------------
function showToast(message, type = 'success') {
    const colors = {
        success: { bg: '#f0fdf4', color: '#166534', icon: 'check-circle-fill' },
        error:   { bg: '#fef2f2', color: '#991b1b', icon: 'exclamation-circle-fill' },
        warning: { bg: '#fefce8', color: '#854d0e', icon: 'exclamation-triangle-fill' },
        info:    { bg: '#eff6ff', color: '#1e40af', icon: 'info-circle-fill' }
    };

    const c = colors[type] || colors.success;

    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = `
            position: fixed; bottom: 24px; right: 24px;
            z-index: 9999; display: flex; flex-direction: column; gap: 8px;
        `;
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.style.cssText = `
        background: ${c.bg}; color: ${c.color};
        border: 1px solid currentColor; border-radius: 10px;
        padding: 12px 18px; font-size: 0.875rem; font-weight: 500;
        display: flex; align-items: center; gap: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        min-width: 260px; max-width: 360px;
        animation: slideInToast 0.3s ease;
        font-family: 'Plus Jakarta Sans', sans-serif;
    `;
    toast.innerHTML = `<i class="bi bi-${c.icon}" style="font-size:16px;flex-shrink:0;"></i>${message}`;
    container.appendChild(toast);

    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// Toast animation
const toastStyle = document.createElement('style');
toastStyle.textContent = `
    @keyframes slideInToast {
        from { transform: translateX(100%); opacity: 0; }
        to   { transform: translateX(0);   opacity: 1; }
    }
`;
document.head.appendChild(toastStyle);