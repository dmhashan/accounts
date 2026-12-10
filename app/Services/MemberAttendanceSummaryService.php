<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberAttendance;
use Carbon\CarbonImmutable;

/**
 * Attendance data for the member portal's consistency views and share cards.
 *
 * A "visit" is a day with at least one attendance record, so several scans on
 * the same day count once.
 */
class MemberAttendanceSummaryService
{
    /** Rank badges need enough members visiting in the period to mean something. */
    public const MIN_RANKED_MEMBERS = 5;

    /**
     * @return array{dates: array<int, string>, ranks: array<string, array{visits:int, members:int, top_percent:int|null}>, today: string}
     */
    public function summary(Member $member, ?CarbonImmutable $today = null): array
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();

        $dates = $this->baseQuery()
            ->where('member_id', $member->id)
            ->whereNotNull('attended_date')
            ->distinct()
            ->orderBy('attended_date')
            ->pluck('attended_date')
            ->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())
            ->unique()
            ->values()
            ->all();

        $periods = [
            'week' => [$today->startOfWeek(CarbonImmutable::MONDAY), $today->endOfWeek(CarbonImmutable::SUNDAY)],
            'month' => [$today->startOfMonth(), $today->endOfMonth()],
            'year' => [$today->startOfYear(), $today->endOfYear()],
        ];

        $ranks = [];

        foreach ($periods as $key => [$start, $end]) {
            $ranks[$key] = $this->rank($member, $start, $end);
        }

        return [
            'dates' => $dates,
            'ranks' => $ranks,
            'today' => $today->toDateString(),
        ];
    }

    /**
     * Where the member stands among members who visited in the period.
     * top_percent is null when the member has no visits or too few members visited.
     *
     * @return array{visits:int, members:int, top_percent:int|null}
     */
    public function rank(Member $member, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $counts = $this->baseQuery()
            ->whereNotNull('member_id')
            ->whereBetween('attended_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('member_id, COUNT(DISTINCT attended_date) as visits')
            ->groupBy('member_id')
            ->pluck('visits', 'member_id')
            ->map(fn ($v) => (int) $v);

        $mine = (int) ($counts[$member->id] ?? 0);
        $members = $counts->count();

        if ($mine === 0 || $members < self::MIN_RANKED_MEMBERS) {
            return ['visits' => $mine, 'members' => $members, 'top_percent' => null];
        }

        $position = $counts->filter(fn (int $v) => $v > $mine)->count() + 1;

        return [
            'visits' => $mine,
            'members' => $members,
            'top_percent' => max(1, (int) ceil($position / $members * 100)),
        ];
    }

    private function baseQuery()
    {
        // Each tenant has its own database, so attendance rows need no tenant filter
        // (rows written by the biometric sync carry no tenant_id).
        return MemberAttendance::query();
    }
}
