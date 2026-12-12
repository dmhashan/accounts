// Member list filters for the v2 apps. Each one maps to query parameters the
// existing /api/members endpoint already takes (see MemberApiController@index).
export const MEMBER_FILTERS = [
    { key: 'all', label: 'All', params: {} },
    { key: 'active', label: 'Active', params: { active: 'active' } },
    { key: 'ending', label: 'Ending this week', params: { expiry_days_operator: 'lte', expiry_days: 7, active: 'active' } },
    { key: 'expired', label: 'Expired', params: { expiry_days_operator: 'lt', expiry_days: 0 } },
    { key: 'owes', label: 'Owes money', params: { outstanding: 'with' } },
    { key: 'away', label: 'Not seen 30 days', params: { attendance_preset: 'older_30' } },
    { key: 'temp', label: 'Temporary', params: { is_temp: true }, permission: 'membersTemp' },
];

export function filtersFor(permissions = {}) {
    return MEMBER_FILTERS.filter((filter) => !filter.permission || permissions[filter.permission]);
}
