// Member list filters for the v2 apps, in the design's chip order. Each one maps
// to query parameters the existing /api/members endpoint already takes (see
// MemberApiController@index). `count: true` chips show how many match.
export const MEMBER_FILTERS = [
    { key: 'all', label: 'All', params: {}, count: true },
    { key: 'expiring', label: 'Expiring', params: { expiry_days_operator: 'lte', expiry_days: 7, active: 'active' }, count: true },
    { key: 'due', label: 'Due', params: { outstanding: 'with' }, count: true },
    { key: 'expired', label: 'Expired', params: { expiry_days_operator: 'lt', expiry_days: 0 } },
    { key: 'inactive', label: 'Inactive', params: { active: 'inactive' } },
    { key: 'away', label: 'Not seen 30 days', params: { attendance_preset: 'older_30' } },
    { key: 'temp', label: 'Temporary', params: { is_temp: true }, permission: 'membersTemp' },
];

// Older links used these names.
export const FILTER_ALIASES = { ending: 'expiring', owes: 'due' };

export function filtersFor(permissions = {}) {
    return MEMBER_FILTERS.filter((filter) => !filter.permission || permissions[filter.permission]);
}
