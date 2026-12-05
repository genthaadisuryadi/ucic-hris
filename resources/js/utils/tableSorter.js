const SKIP_HEADER_PATTERN = /^(aksi|tindakan|action|actions|#)$/i;

function parseSortValue(rawText) {
    const cleaned = (rawText || '').replace(/\s+/g, ' ').trim();
    if (!cleaned || cleaned === '-' || cleaned === '—') {
        return { type: 'text', value: '' };
    }

    // Deteksi nominal Rupiah (misal: Rp 10.041.520, -Rp 482.000, +Rp 500.000)
    const rupiahMatch = cleaned.match(/^([+-]?)\s*Rp\s*([\d.]+(?:,\d+)?)/i);
    if (rupiahMatch) {
        const sign = rupiahMatch[1] === '-' ? -1 : 1;
        const normalized = rupiahMatch[2].replace(/\./g, '').replace(',', '.');
        const num = Number(normalized);
        if (!Number.isNaN(num)) {
            return { type: 'number', value: sign * num };
        }
    }

    // Deteksi format periode YYYY-MM atau tanggal YYYY-MM-DD
    const isoMatch = cleaned.match(/\b(\d{4}-\d{2}(?:-\d{2})?)\b/);
    if (isoMatch && cleaned.startsWith(isoMatch[1])) {
        return { type: 'text', value: isoMatch[1] };
    }

    // Deteksi angka di awal sel (misal: "19 12 Dosen · 7 Tendik" atau "4 SKS" atau "+5,62%")
    const leadingNumMatch = cleaned.match(/^([+-]?\d+(?:\.\d{3})*(?:,\d+)?)(?:\s*%|\s|$)/);
    if (leadingNumMatch) {
        const rawNum = leadingNumMatch[1].replace(/\./g, '').replace(',', '.');
        const num = Number(rawNum);
        if (!Number.isNaN(num)) {
            return { type: 'number', value: num };
        }
    }

    return { type: 'text', value: cleaned.toLowerCase() };
}

function compareCells(aRaw, bRaw, direction) {
    const a = parseSortValue(aRaw);
    const b = parseSortValue(bRaw);
    let result = 0;

    if (a.type === 'number' && b.type === 'number') {
        result = a.value - b.value;
    } else {
        result = String(a.value).localeCompare(String(b.value), 'id-ID', {
            numeric: true,
            sensitivity: 'base',
        });
    }

    return direction === 'asc' ? result : -result;
}

function enhanceTable(table) {
    if (table.dataset.sortInitialized === '1' || table.hasAttribute('data-no-sort')) {
        return;
    }

    const thead = table.querySelector(':scope > thead');
    const tbody = table.querySelector(':scope > tbody');
    if (!thead || !tbody) return;

    const headerRows = thead.querySelectorAll(':scope > tr');
    if (headerRows.length !== 1) return;

    const headers = Array.from(headerRows[0].querySelectorAll(':scope > th'));
    if (headers.length === 0) return;

    table.dataset.sortInitialized = '1';

    headers.forEach((th, colIdx) => {
        const headerText = (th.textContent || '').trim();
        if (!headerText || SKIP_HEADER_PATTERN.test(headerText) || th.hasAttribute('data-no-sort')) {
            return;
        }

        th.classList.add('ucic-sortable');
        th.setAttribute('role', 'button');
        th.setAttribute('tabindex', '0');
        th.setAttribute('aria-sort', 'none');

        const icon = document.createElement('span');
        icon.className = 'ucic-sort-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = '↕';
        th.appendChild(icon);

        const handleSort = () => {
            const currentDir = th.dataset.sortDir === 'asc' ? 'asc' : (th.dataset.sortDir === 'desc' ? 'desc' : null);
            const nextDir = currentDir === 'asc' ? 'desc' : 'asc';

            headers.forEach((otherTh) => {
                delete otherTh.dataset.sortDir;
                otherTh.classList.remove('is-sorted');
                otherTh.setAttribute('aria-sort', 'none');
                const otherIcon = otherTh.querySelector('.ucic-sort-icon');
                if (otherIcon) otherIcon.textContent = '↕';
            });

            th.dataset.sortDir = nextDir;
            th.classList.add('is-sorted');
            th.setAttribute('aria-sort', nextDir === 'asc' ? 'ascending' : 'descending');
            icon.textContent = nextDir === 'asc' ? '↑' : '↓';

            const allRows = Array.from(tbody.querySelectorAll(':scope > tr'));
            const sortableRows = [];
            const fixedRows = [];

            allRows.forEach((row) => {
                const cells = row.querySelectorAll(':scope > td');
                const hasColspan = cells.length === 1 && cells[0].hasAttribute('colspan');
                if (hasColspan || cells.length <= colIdx) {
                    fixedRows.push(row);
                } else {
                    sortableRows.push(row);
                }
            });

            if (sortableRows.length <= 1) return;

            sortableRows.sort((rowA, rowB) => {
                const cellA = rowA.querySelectorAll(':scope > td')[colIdx];
                const cellB = rowB.querySelectorAll(':scope > td')[colIdx];
                const valA = cellA?.dataset.sortValue ?? cellA?.innerText ?? cellA?.textContent ?? '';
                const valB = cellB?.dataset.sortValue ?? cellB?.innerText ?? cellB?.textContent ?? '';
                return compareCells(valA, valB, nextDir);
            });

            const fragment = document.createDocumentFragment();
            sortableRows.forEach((row) => fragment.appendChild(row));
            fixedRows.forEach((row) => fragment.appendChild(row));
            tbody.appendChild(fragment);
        };

        th.addEventListener('click', handleSort);
        th.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleSort();
            }
        });
    });
}

export function initSortableTables() {
    document.querySelectorAll('table').forEach(enhanceTable);
}