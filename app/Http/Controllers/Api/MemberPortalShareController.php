<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\MediaStorageService;
use App\Services\MemberAttendanceSummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Member portal: attendance history for the consistency views, and same-origin
 * copies of the gym logo and member photo so share images drawn on a canvas
 * can be exported (images from another origin would taint the canvas).
 */
class MemberPortalShareController extends Controller
{
    public function __construct(
        private readonly MemberAttendanceSummaryService $attendance,
        private readonly MediaStorageService $media,
    ) {}

    public function attendance(Request $request)
    {
        // The phone sends its local date so week/month/year match what the member
        // sees; anything more than a day away from the server's date is ignored.
        $today = CarbonImmutable::now();
        $sent = $request->query('today');

        if (is_string($sent) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sent)) {
            try {
                $candidate = CarbonImmutable::createFromFormat('Y-m-d', $sent)->startOfDay();

                if (abs($candidate->diffInDays($today->startOfDay())) <= 1) {
                    $today = $candidate;
                }
            } catch (\Throwable) {
                // keep server date
            }
        }

        return response()->json($this->attendance->summary($this->member($request), $today));
    }

    public function logo()
    {
        $path = app('tenant')->logo_path;

        return $this->imageResponse($path, 'public, max-age=3600');
    }

    public function photo(Request $request)
    {
        return $this->imageResponse($this->member($request)->profile_photo_path, 'private, max-age=600');
    }

    private function member(Request $request): Member
    {
        return Member::query()
            ->where('id', $request->input('_pp_member_id'))
            ->where('is_active', true)
            ->firstOrFail();
    }

    private function imageResponse(?string $path, string $cache): Response
    {
        if (!$path) {
            abort(404);
        }

        try {
            $content = $this->media->getContent($path);
        } catch (\Throwable) {
            $content = null;
        }

        if ($content === null || $content === '') {
            abort(404);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: 'application/octet-stream';

        if (!str_starts_with($mime, 'image/')) {
            abort(404);
        }

        return response($content, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => $cache,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
