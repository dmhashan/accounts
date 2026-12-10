// Small display helpers shared by the member portal views.

const FILE_LIKE = /(\.(jpe?g|png|gif|webp|heic|pdf|docx?)$)|(^(img|dsc|pxl|scan|photo|screenshot)[_\- ]?\d)/i;

export function formatShortDate(iso) {
    if (!iso) return '';
    const [y, m, d] = String(iso).slice(0, 10).split('-').map(Number);
    if (!y || !m || !d) return String(iso);
    return new Date(y, m - 1, d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

/** Coaches often upload a photo whose title is the camera file name; show something readable instead. */
export function planTitle(plan) {
    const title = (plan?.title || '').trim();
    if (title && !FILE_LIKE.test(title)) return title;
    const kind = plan?.type === 'file' ? (isPdf(plan) ? 'Coach plan (PDF)' : 'Coach plan') : 'Workout plan';
    return plan?.effective_date ? `${kind} · ${formatShortDate(plan.effective_date).replace(/, \d{4}$/, '')}` : kind;
}

export function isPdf(plan) {
    return plan?.mime_type === 'application/pdf' || /\.pdf$/i.test(plan?.file_name || '');
}

export function planKind(plan) {
    if (plan?.type === 'file') return isPdf(plan) ? 'PDF' : 'Image';
    if (plan?.type === 'text') return 'Notes';
    return 'Program';
}

export function exerciseCount(day) {
    return Array.isArray(day?.exercises) ? day.exercises.length : 0;
}

export function parseMoney(val) {
    return parseFloat(String(val ?? 0).replace(/,/g, '')) || 0;
}

export function formatMoney(val) {
    return parseMoney(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/** Latest membership end date across the member's membership payments. */
export function membershipEndDate(payments = []) {
    return payments
        .filter(p => (p.type === 'membership' || p.plan_name) && p.end_date)
        .map(p => p.end_date)
        .sort()
        .pop() || null;
}
