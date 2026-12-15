export function cents(value) {
    if (!/^\d+(\.\d{1,2})?$/.test(String(value))) return null;
    const [whole, fraction = ''] = String(value).split('.');
    return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
}

export function money(value) {
    const negative = value < 0n;
    const absolute = negative ? -value : value;
    return '৳' + (negative ? '-' : '') + (absolute / 100n).toLocaleString('en-BD') + '.' + (absolute % 100n).toString().padStart(2, '0');
}
