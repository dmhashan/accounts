<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberAttendance;
use App\Models\MemberBodyMeasurement;
use App\Models\MemberMealPlan;
use App\Models\User;
use App\Models\WorkoutProgramAssignment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read and write model for the Coach app (/coach): the members a coach looks
 * after, their check-ins (body measurements) and their meal plans.
 */
class CoachService
{
    /** A member is due a check-in when the last one is older than this. */
    public const CHECK_IN_DUE_DAYS = 30;

    public function __construct(
        private readonly MediaStorageService $media,
        private readonly MemberBodyMeasurementService $measurements,
        private readonly TenantConfigurationService $configuration,
        private readonly AuditService $audit,
    ) {}

    public function overview(User $coach): array
    {
        $today = Carbon::today();
        $mine = Member::query()->where('coach_user_id', $coach->id)->where('is_temp', false);
        $myIds = (clone $mine)->pluck('id');

        $checkInCutoff = $today->copy()->subDays(self::CHECK_IN_DUE_DAYS);
        $recentlyMeasured = MemberBodyMeasurement::query()
            ->whereIn('member_id', $myIds)
            ->where('measurement_date', '>=', $checkInCutoff->toDateString())
            ->distinct()
            ->pluck('member_id');

        $withMealPlan = MemberMealPlan::query()
            ->whereIn('member_id', $myIds)
            ->where('is_active', true)
            ->distinct()
            ->pluck('member_id');

        $visitsThisWeek = MemberAttendance::query()
            ->whereIn('member_id', $myIds)
            ->where('attended_date', '>=', $today->copy()->subDays(6)->toDateString())
            ->distinct()
            ->count('member_id');

        $daily = MemberAttendance::query()
            ->whereIn('member_id', $myIds)
            ->where('attended_date', '>=', $today->copy()->subDays(6)->toDateString())
            ->select('attended_date', DB::raw('count(distinct member_id) as visits'))
            ->groupBy('attended_date')
            ->pluck('visits', 'attended_date');

        $visitsByDay = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $visitsByDay[] = [
                'date' => $date->toDateString(),
                'visits' => (int) ($daily[$date->toDateString()] ?? $daily[$date->toDateTimeString()] ?? 0),
            ];
        }

        $todayIds = MemberAttendance::query()
            ->whereIn('member_id', $myIds)
            ->whereDate('attended_date', $today)
            ->pluck('member_id')
            ->unique();

        return [
            'counts' => [
                'my_members' => $myIds->count(),
                'trained_this_week' => $visitsThisWeek,
                'check_ins_due' => $myIds->diff($recentlyMeasured)->count(),
                'without_meal_plan' => $myIds->diff($withMealPlan)->count(),
            ],
            'visits_by_day' => $visitsByDay,
            'in_today' => $this->listQuery()
                ->whereIn('members.id', $todayIds)
                ->limit(20)
                ->get()
                ->map(fn (Member $member) => $this->serializeListItem($member, $today))
                ->values()
                ->all(),
        ];
    }

    public function members(User $coach, string $scope, string $search, int $perPage): array
    {
        $today = Carbon::today();

        $query = $this->listQuery()
            ->where('members.is_temp', false)
            ->when($scope === 'mine', fn (Builder $q) => $q->where('members.coach_user_id', $coach->id))
            ->when($scope === 'due', fn (Builder $q) => $q
                ->where('members.coach_user_id', $coach->id)
                ->where(function (Builder $inner) use ($today) {
                    $inner->whereNull('last_measurement.measurement_date')
                        ->orWhere('last_measurement.measurement_date', '<', $today->copy()->subDays(self::CHECK_IN_DUE_DAYS)->toDateString());
                }))
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('members.name', 'like', "%{$search}%")
                        ->orWhere('members.phone_number', 'like', "%{$search}%")
                        ->orWhere('members.biometric_member_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('members.name');

        $page = $query->paginate($perPage);

        return [
            'data' => collect($page->items())->map(fn (Member $m) => $this->serializeListItem($m, $today))->values()->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ];
    }

    public function show(Member $member, int $tenantId): array
    {
        $member->loadMissing('coach:id,name');
        $fields = $this->configuration->bodyMeasurementFields($tenantId, true);

        $checkIns = MemberBodyMeasurement::query()
            ->where('member_id', $member->id)
            ->orderByDesc('measurement_date')
            ->orderByDesc('id')
            ->limit(24)
            ->get()
            ->map(fn (MemberBodyMeasurement $record) => $this->measurements->serialize($record, $fields))
            ->values()
            ->all();

        $workouts = WorkoutProgramAssignment::query()
            ->where('member_id', $member->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'title', 'type', 'effective_date', 'assigned_program_id', 'source_program_id'])
            ->map(fn (WorkoutProgramAssignment $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'type' => $a->type,
                'effective_date' => optional($a->effective_date)->toDateString(),
                'program_id' => $a->assigned_program_id ?? $a->source_program_id,
            ])
            ->all();

        $today = Carbon::today();
        $visits30 = MemberAttendance::query()
            ->where('member_id', $member->id)
            ->where('attended_date', '>=', $today->copy()->subDays(29)->toDateString())
            ->distinct()
            ->count('attended_date');
        $lastVisit = MemberAttendance::query()->where('member_id', $member->id)->max('attended_date');

        return [
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'member_code' => $member->biometric_member_id,
                'phone_number' => $member->phone_number,
                'gender' => $member->gender,
                'joined_date' => $member->joined_date ? Carbon::parse($member->joined_date)->toDateString() : null,
                'photo_url' => $member->profile_photo_path ? $this->media->url($member->profile_photo_path) : null,
                'coach' => $member->coach ? ['id' => $member->coach->id, 'name' => $member->coach->name] : null,
                'is_active' => (bool) $member->is_active,
            ],
            'stats' => [
                'visits_30_days' => $visits30,
                'last_visit' => $lastVisit ? Carbon::parse($lastVisit)->toDateString() : null,
            ],
            'measurement_fields' => $fields,
            'check_ins' => $checkIns,
            'workouts' => $workouts,
            'meal_plan' => $this->activeMealPlan($member),
        ];
    }

    public function setCoach(Member $member, ?User $coach, int $tenantId): Member
    {
        $before = ['coach_user_id' => $member->coach_user_id];
        $member->timestamps = false;
        $member->forceFill(['coach_user_id' => $coach?->id])->save();
        $member->timestamps = true;

        $this->audit->log($tenantId, $coach ? 'member.coach_assigned' : 'member.coach_removed', $member, $before, [
            'coach_user_id' => $coach?->id,
        ]);

        return $member->refresh();
    }

    public function storeCheckIn(Member $member, int $tenantId, array $validated, User $coach): array
    {
        $record = $this->measurements->store($member, $tenantId, $validated, $coach->id);

        return $this->measurements->serialize($record, $this->configuration->bodyMeasurementFields($tenantId, true));
    }

    public function activeMealPlan(Member $member): ?array
    {
        $plan = MemberMealPlan::query()
            ->with('creator:id,name')
            ->where('member_id', $member->id)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        return $plan ? $this->serializeMealPlan($plan) : null;
    }

    public function saveMealPlan(Member $member, int $tenantId, array $data, User $coach, ?MemberMealPlan $plan = null): array
    {
        $payload = [
            'title' => $data['title'],
            'goal' => $data['goal'] ?? null,
            'daily_calories' => $data['daily_calories'] ?? null,
            'protein_g' => $data['protein_g'] ?? null,
            'carbs_g' => $data['carbs_g'] ?? null,
            'fat_g' => $data['fat_g'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'review_date' => $data['review_date'] ?? null,
            'meals' => array_values(array_map(fn (array $meal) => [
                'time' => trim((string) ($meal['time'] ?? '')),
                'name' => trim((string) ($meal['name'] ?? '')),
                'items' => trim((string) ($meal['items'] ?? '')),
                'calories' => isset($meal['calories']) && $meal['calories'] !== '' ? (int) $meal['calories'] : null,
            ], $data['meals'] ?? [])),
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        ];

        return DB::transaction(function () use ($member, $tenantId, $payload, $coach, $plan) {
            if ($plan) {
                $before = $plan->only(array_keys($payload));
                $plan->update($payload);
                $this->audit->log($tenantId, 'meal_plan.updated', $plan, $before, $payload);
            } else {
                // One active plan per member: the new plan replaces the old one.
                MemberMealPlan::query()
                    ->where('member_id', $member->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                $plan = MemberMealPlan::create([
                    ...$payload,
                    'tenant_id' => $tenantId,
                    'member_id' => $member->id,
                    'is_active' => true,
                    'created_by' => $coach->id,
                ]);
                $this->audit->log($tenantId, 'meal_plan.created', $plan, null, $payload);
            }

            return $this->serializeMealPlan($plan->fresh('creator:id,name'));
        });
    }

    public function endMealPlan(MemberMealPlan $plan, int $tenantId): void
    {
        $plan->update(['is_active' => false]);
        $this->audit->log($tenantId, 'meal_plan.ended', $plan, ['is_active' => true], ['is_active' => false]);
    }

    public function serializeMealPlan(MemberMealPlan $plan): array
    {
        $meals = is_array($plan->meals) ? $plan->meals : [];

        return [
            'id' => $plan->id,
            'member_id' => $plan->member_id,
            'title' => $plan->title,
            'goal' => $plan->goal,
            'daily_calories' => $plan->daily_calories,
            'protein_g' => $plan->protein_g,
            'carbs_g' => $plan->carbs_g,
            'fat_g' => $plan->fat_g,
            'start_date' => optional($plan->start_date)->toDateString(),
            'review_date' => optional($plan->review_date)->toDateString(),
            'meals' => $meals,
            'meals_calories' => array_sum(array_map(fn ($meal) => (int) ($meal['calories'] ?? 0), $meals)),
            'notes' => $plan->notes,
            'is_active' => (bool) $plan->is_active,
            'coach_name' => $plan->creator?->name,
            'updated_at' => optional($plan->updated_at)->toIso8601String(),
        ];
    }

    private function listQuery(): Builder
    {
        $latestMeasurement = MemberBodyMeasurement::query()
            ->select('member_id', DB::raw('max(measurement_date) as measurement_date'))
            ->groupBy('member_id');

        return Member::query()
            ->leftJoinSub($latestMeasurement, 'last_measurement', 'last_measurement.member_id', '=', 'members.id')
            ->leftJoin('users as coach', 'coach.id', '=', 'members.coach_user_id')
            ->select('members.*')
            ->selectRaw('last_measurement.measurement_date as last_check_in_date')
            ->selectRaw('coach.name as coach_name')
            ->selectSub(
                MemberAttendance::query()->selectRaw('max(attended_date)')->whereColumn('member_attendances.member_id', 'members.id'),
                'last_visit_date',
            )
            ->selectSub(
                MemberMealPlan::query()->selectRaw('count(*)')->whereColumn('member_meal_plans.member_id', 'members.id')->where('is_active', true),
                'active_meal_plans',
            )
            ->selectSub(
                MemberBodyMeasurement::query()->select('weight')->whereColumn('member_body_measurements.member_id', 'members.id')
                    ->orderByDesc('measurement_date')->orderByDesc('id')->limit(1),
                'last_weight',
            );
    }

    private function serializeListItem(Member $member, Carbon $today): array
    {
        $lastCheckIn = $member->last_check_in_date ? Carbon::parse($member->last_check_in_date) : null;
        $lastVisit = $member->last_visit_date ? Carbon::parse($member->last_visit_date) : null;

        return [
            'id' => $member->id,
            'name' => $member->name,
            'member_code' => $member->biometric_member_id,
            'phone_number' => $member->phone_number,
            'photo_url' => $member->profile_photo_path ? $this->media->url($member->profile_photo_path) : null,
            'coach_user_id' => $member->coach_user_id,
            'coach_name' => $member->coach_name,
            'last_weight' => $member->last_weight !== null ? round((float) $member->last_weight, 1) : null,
            'last_check_in_date' => $lastCheckIn?->toDateString(),
            'check_in_due' => !$lastCheckIn || $lastCheckIn->lt($today->copy()->subDays(self::CHECK_IN_DUE_DAYS)),
            'last_visit_date' => $lastVisit?->toDateString(),
            'days_since_visit' => $lastVisit ? (int) $lastVisit->diffInDays($today) : null,
            'has_meal_plan' => (int) ($member->active_meal_plans ?? 0) > 0,
        ];
    }
}
