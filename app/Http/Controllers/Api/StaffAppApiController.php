<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StaffTodayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffAppApiController extends Controller
{
    public function __construct(private readonly StaffTodayService $today) {}

    public function today(Request $request): JsonResponse
    {
        return response()->json($this->today->build($request->user()));
    }
}
