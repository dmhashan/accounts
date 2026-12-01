<?php

namespace App\Services;

use App\Models\FormSubmission;
use App\Models\FormTemplate;
use App\Models\Member;
use App\Models\MemberBodyMeasurement;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The welcome step shown right after a member is added: greeting, starting
 * weight and height, and the form templates marked "Show after a member is added".
 */
class MemberOnboardingService
{
    /** Staff who can only create members may finish onboarding within this window. */
    public const CREATE_ONLY_WINDOW_HOURS = 24;

    public function __construct(
        private readonly MemberBodyMeasurementService $measurements,
    ) {}

    public function canOnboard(?User $user, Member $member): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->hasPermission('members.edit') || $user->hasPermission('users.edit')) {
            return true;
        }

        $canCreate = $user->hasPermission('members.create') || $user->hasPermission('users.create');

        return $canCreate
            && $member->created_at !== null
            && $member->created_at->greaterThanOrEqualTo(now()->subHours(self::CREATE_ONLY_WINDOW_HOURS));
    }

    /** @return Collection<int, FormTemplate> */
    public function onboardingTemplates(): Collection
    {
        return FormTemplate::query()
            ->where('is_active', true)
            ->where('show_after_member_create', true)
            ->orderByRaw('CASE WHEN onboarding_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('onboarding_order')
            ->orderBy('id')
            ->get();
    }

    public function summary(Member $member, int $tenantId): array
    {
        $member->loadMissing('paymentPlan:id,name');

        $signed = $this->latestSubmissions($member);
        $latest = MemberBodyMeasurement::query()
            ->where('member_id', $member->id)
            ->orderByDesc('measurement_date')
            ->orderByDesc('id')
            ->first();

        $forms = $this->onboardingTemplates()->map(function (FormTemplate $t) use ($signed): array {
            $submission = $signed->get($t->id);

            return [
                'id' => $t->id,
                'title' => $t->title,
                'description' => $t->description,
                'fields' => $t->fields ?? [],
                'translations' => $t->translations ?? [],
                'signed' => $submission !== null,
                'signed_at' => $submission?->submitted_at?->toISOString(),
            ];
        })->values()->all();

        $name = trim((string) $member->name);

        return [
            'member' => [
                'id' => $member->id,
                'name' => $name,
                'first_name' => $name === '' ? '' : explode(' ', $name)[0],
                'member_id' => $member->biometric_member_id,
                'package' => $member->paymentPlan?->name ?? $member->payment_plan,
                'joined_date' => $member->joined_date?->toDateString(),
            ],
            'measurement' => $latest ? [
                'id' => $latest->id,
                'weight' => round((float) $latest->weight, 2),
                'height' => round((float) $latest->height, 2),
                'measurement_date' => optional($latest->measurement_date)->toDateString(),
            ] : null,
            'forms' => $forms,
            'pending_forms' => collect($forms)->where('signed', false)->count(),
        ];
    }

    public function pendingFormsCount(Member $member): int
    {
        $templateIds = $this->onboardingTemplates()->pluck('id');

        if ($templateIds->isEmpty()) {
            return 0;
        }

        $signedIds = FormSubmission::query()
            ->where('member_id', $member->id)
            ->whereIn('form_template_id', $templateIds)
            ->distinct()
            ->pluck('form_template_id');

        return $templateIds->diff($signedIds)->count();
    }

    /** One measurement per day: a second save on the same day updates it. */
    public function saveMeasurement(Member $member, int $tenantId, float $weight, float $height, ?int $userId): MemberBodyMeasurement
    {
        $today = now()->toDateString();
        $existing = MemberBodyMeasurement::query()
            ->where('member_id', $member->id)
            ->whereDate('measurement_date', $today)
            ->orderByDesc('id')
            ->first();

        $payload = ['weight' => $weight, 'height' => $height, 'measurement_date' => $today];

        if ($existing) {
            return $this->measurements->update($existing, $tenantId, $payload + [
                'measurements' => is_array($existing->measurements) ? $existing->measurements : [],
                'notes' => $existing->notes,
            ]);
        }

        return $this->measurements->store($member, $tenantId, $payload, $userId);
    }

    /** @return Collection<int, FormSubmission> keyed by template id */
    private function latestSubmissions(Member $member): Collection
    {
        return FormSubmission::query()
            ->where('member_id', $member->id)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get()
            ->unique('form_template_id')
            ->keyBy('form_template_id');
    }
}
