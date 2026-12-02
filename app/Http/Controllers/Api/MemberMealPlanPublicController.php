<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\CoachService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The member's own active meal plan, for the member app (/member). */
class MemberMealPlanPublicController extends Controller
{
    public function __construct(private readonly CoachService $coach) {}

    public function show(Request $request): JsonResponse
    {
        $member = Member::query()->findOrFail((int) $request->input('_pp_member_id'));

        return response()->json(['data' => $this->coach->activeMealPlan($member)]);
    }
}
