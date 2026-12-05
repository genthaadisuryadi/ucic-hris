export function formatRupiah(value) {
    const amount = Number(value) || 0;
    const sign = amount < 0 ? '-' : '';
    const formatted = Math.round(Math.abs(amount)).toLocaleString('id-ID');

    return `${sign}Rp ${formatted}`;
}

export function formatShortRupiah(value) {
    const amount = Number(value) || 0;

    if (amount >= 1_000_000_000) {
        return 'Rp ' + (amount / 1_000_000_000).toFixed(2).replace('.', ',') + ' M';
    }

    if (amount >= 1_000_000) {
        return 'Rp ' + (amount / 1_000_000).toFixed(1).replace('.', ',') + ' jt';
    }

    return formatRupiah(amount);
}