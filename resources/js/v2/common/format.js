// v2 copy of resources/js/apps/shared/format.js, with helpers the v2 screens add at the end.

const moneyFormatter = new Intl.NumberFormat('en-LK', { maximumFractionDigits: 0 });

export function money(value) {
    if (value === null || value === undefined || Number.isNaN(Number(value))) return '—';
    const amount = Number(value);
    return `${amount < 0 ? '−' : ''}Rs ${moneyFormatter.format(Math.abs(amount))}`;
}

export function initials(name = '') {
    return String(name)
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('') || '?';
}

export function shortDate(value) {
    if (!value) return '—';
    const date = new Date(String(value).length <= 10 ? `${value}T00:00:00` : value);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}

export function time(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
}

export function todayIso() {
    const now = new Date();
    const offset = now.getTimezoneOffset() * 60000;
    return new Date(now.getTime() - offset).toISOString().slice(0, 10);
}

export function greeting() {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 17) return 'Good afternoon';
    return 'Good evening';
}

export function errorMessage(error, fallback = 'Something went wrong. Please try again.') {
    const data = error?.response?.data;
    if (data?.errors) {
        const first = Object.values(data.errors)[0];
        if (Array.isArray(first) && first[0]) return first[0];
    }
    return data?.message || fallback;
}

// ── Added in v2 ─────────────────────────────────────────────────────────────

export function plural(count, word) {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

export function longDate(value = new Date()) {
    const date = value instanceof Date ? value : new Date(String(value).length <= 10 ? `${value}T00:00:00` : value);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
}

/** Days left on a membership, in words: "Ends today", "4 days left", "Ended 2 days ago". */
export function expiryLabel(days) {
    if (days === null || days === undefined) return 'No plan yet';
    if (days < 0) return `Ended ${plural(Math.abs(days), 'day')} ago`;
    if (days === 0) return 'Ends today';
    return `${plural(days, 'day')} left`;
}

/** Badge tone for days left: bad when ended, warn within a week, ok after. */
export function expiryTone(days) {
    if (days === null || days === undefined || days < 0) return 'bad';
    if (days <= 7) return 'warn';
    return 'ok';
}
