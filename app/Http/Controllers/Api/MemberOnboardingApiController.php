<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use App\Models\Member;
use App\Services\FormBuilderService;
use App\Services\MemberOnboardingService;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Welcome step after a member is added. Front-desk staff who can only create
 * members can use it for members added in the last 24 hours, without needing
 * forms.manage or members.edit.
 */
class MemberOnboardingApiController extends Controller
{
    public function __construct(
        private readonly MemberOnboardingService $onboarding,
        private readonly MemberService $memberService,
        private readonly FormBuilderService $forms,
    ) {}

    public function show(Request $request, Member $member): JsonResponse
    {
        $tenantId = $this->authorizeMember($request, $member);

        return response()->json(['data' => $this->onboarding->summary($member, $tenantId)]);
    }

    public function storeMeasurement(Request $request, Member $member): JsonResponse
    {
        $tenantId = $this->authorizeMember($request, $member);

        $validated = $request->validate([
            'weight' => ['required', 'numeric', 'min:1', 'max:500'],
            'height' => ['required', 'numeric', 'min:30', 'max:300'],
        ], [
            'weight.required' => 'Enter weight as well as height.',
            'height.required' => 'Enter height as well as weight.',
        ]);

        $record = $this->onboarding->saveMeasurement(
            $member,
            $tenantId,
            (float) $validated['weight'],
            (float) $validated['height'],
            $request->user()?->id,
        );

        return response()->json([
            'message' => 'Measurements saved.',
            'data' => [
                'id' => $record->id,
                'weight' => round((float) $record->weight, 2),
                'height' => round((float) $record->height, 2),
                'measurement_date' => optional($record->measurement_date)->toDateString(),
            ],
        ], 201);
    }

    public function submitForm(Request $request, Member $member, FormTemplate $template): JsonResponse
    {
        $tenantId = $this->authorizeMember($request, $member);

        abort_unless($template->is_active && $template->show_after_member_create, 404);

        $validated = $request->validate([
            'responses' => ['required', 'array'],
            'responses.*' => ['nullable'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        $submission = $this->forms->submitForm(
            $template,
            $member,
            $tenantId,
            $request->user()?->id,
            $validated['responses'],
            $validated['language'] ?? 'en',
        );

        return response()->json([
            'message' => 'Form signed.',
            'data' => [
                'id' => $submission->id,
                'template_id' => $template->id,
                'signed_at' => $submission->submitted_at?->toISOString(),
            ],
        ], 201);
    }

    private function authorizeMember(Request $request, Member $member): int
    {
        $tenantId = (int) app('tenant')->id;
        $this->memberService->ensureTenantMember($member, $tenantId);

        abort_unless(
            $this->onboarding->canOnboard($request->user(), $member),
            403,
            'You can only finish onboarding for members added in the last 24 hours.',
        );

        return $tenantId;
    }
}
