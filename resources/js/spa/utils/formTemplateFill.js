// Shared helpers for filling a form template for a member
// (Documents tab and the welcome step after adding a member).

export const FORM_LANGUAGES = [
    { code: 'en', label: 'English' },
    { code: 'si', label: 'සිංහල' },
    { code: 'ta', label: 'தமிழ்' },
    { code: 'fr', label: 'Français' },
    { code: 'de', label: 'Deutsch' },
    { code: 'es', label: 'Español' },
    { code: 'pt', label: 'Português' },
    { code: 'zh', label: '中文' },
    { code: 'ja', label: '日本語' },
    { code: 'ar', label: 'العربية' },
];

export const RTL_LANGUAGES = ['ar'];

const DISPLAY_ONLY = ['heading', 'paragraph'];

/** A blank response for every input field of the template. */
export function emptyResponses(template) {
    const responses = {};
    (template?.fields ?? []).forEach((field) => {
        if (!DISPLAY_ONLY.includes(field.type)) {
            responses[field.id] = field.type === 'checkbox' ? false : '';
        }
    });
    return responses;
}

/** The first required field left empty, or null when everything required is filled. */
export function firstMissingRequired(template, responses) {
    for (const field of (template?.fields ?? [])) {
        if (DISPLAY_ONLY.includes(field.type) || !field.required) continue;
        const value = responses?.[field.id];
        if (value === '' || value === null || value === undefined || value === false) return field;
    }
    return null;
}
