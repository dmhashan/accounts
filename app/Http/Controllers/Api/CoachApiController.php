<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberMealPlan;
use App\Services\CoachService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CoachApiController extends Controller
{
    public function __construct(private readonly CoachService $coach) {}

    public function overview(Request $request): JsonResponse
    {
        return response()->json($this->coach->overview($request->user()));
    }

    public function members(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['nullable', Rule::in(['mine', 'all', 'due'])],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json($this->coach->members(
            $request->user(),
            $validated['scope'] ?? 'mine',
            trim((string) ($validated['search'] ?? '')),
            (int) ($validated['per_page'] ?? 20),
        ));
    }

    public function show(Member $member): JsonResponse
    {
        return response()->json($this->coach->show($member, app('tenant')->id));
    }

    public function claim(Request $request, Member $member): JsonResponse
    {
        $member = $this->coach->setCoach($member, $request->user(), app('tenant')->id);

        return response()->json([
            'message' => 'You are now this member\'s coach.',
            'coach_user_id' => $member->coach_user_id,
        ]);
    }

    public function release(Request $request, Member $member): JsonResponse
    {
        if ((int) $member->coach_user_id !== (int) $request->user()->id && !$request->user()->hasPermission('settings.manage')) {
            abort(403, 'Only this member\'s coach can remove them.');
        }

        $this->coach->setCoach($member, null, app('tenant')->id);

        return response()->json(['message' => 'Member removed from your list.', 'coach_user_id' => null]);
    }

    public function storeCheckIn(Request $request, Member $member): JsonResponse
    {
        $validated = $request->validate([
            'weight' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'height' => ['required', 'numeric', 'min:0.01', 'max:300'],
            'measurement_date' => ['required', 'date', 'before_or_equal:today'],
            'measurements' => ['nullable', 'array'],
            'measurements.*' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'message' => 'Check-in saved.',
            'data' => $this->coach->storeCheckIn($member, app('tenant')->id, $validated, $request->user()),
        ], 201);
    }

    public function storeMealPlan(Request $request, Member $member): JsonResponse
    {
        return response()->json([
            'message' => 'Meal plan saved.',
            'data' => $this->coach->saveMealPlan($member, app('tenant')->id, $this->validatedMealPlan($request), $request->user()),
        ], 201);
    }

    public function updateMealPlan(Request $request, MemberMealPlan $mealPlan): JsonResponse
    {
        return response()->json([
            'message' => 'Meal plan updated.',
            'data' => $this->coach->saveMealPlan($mealPlan->member, app('tenant')->id, $this->validatedMealPlan($request), $request->user(), $mealPlan),
        ]);
    }

    public function endMealPlan(MemberMealPlan $mealPlan): JsonResponse
    {
        $this->coach->endMealPlan($mealPlan, app('tenant')->id);

        return response()->json(['message' => 'Meal plan ended.']);
    }

    private function validatedMealPlan(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'goal' => ['nullable', Rule::in(['fat_loss', 'muscle_gain', 'maintain', 'other'])],
            'daily_calories' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'protein_g' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'carbs_g' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'fat_g' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'start_date' => ['nullable', 'date'],
            'review_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'meals' => ['nullable', 'array', 'max:12'],
            'meals.*.time' => ['nullable', 'string', 'max:30'],
            'meals.*.name' => ['required', 'string', 'max:60'],
            'meals.*.items' => ['nullable', 'string', 'max:500'],
            'meals.*.calories' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
