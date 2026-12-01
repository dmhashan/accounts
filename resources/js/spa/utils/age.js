/**
 * Whole years since `dateOfBirth` (YYYY-MM-DD), or null when it is missing or invalid.
 * Age is never stored or asked for; it is shown only when the birthday is known.
 */
export function ageFromBirthday(dateOfBirth, today = new Date()) {
    if (!dateOfBirth) return null;
    const born = new Date(`${String(dateOfBirth).slice(0, 10)}T00:00:00`);
    if (Number.isNaN(born.getTime())) return null;
    let years = today.getFullYear() - born.getFullYear();
    const beforeBirthday = today.getMonth() < born.getMonth()
        || (today.getMonth() === born.getMonth() && today.getDate() < born.getDate());
    if (beforeBirthday) years -= 1;
    return years >= 0 ? years : null;
}
