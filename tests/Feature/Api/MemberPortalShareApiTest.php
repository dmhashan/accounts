<?php

namespace Tests\Feature\Api;

use App\Models\Member;
use App\Models\MemberAttendance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MemberPortalShareApiTest extends ApiRouteTestCase
{
    private function tokenFor(Member $member): string
    {
        $token = Str::uuid()->toString();
        Cache::put('pp_token:' . $token, [
            'member_id' => $member->id,
            'tenant_uuid' => $this->tenant->tenant_uuid,
        ]);

        return $token;
    }

    private function visit(Member $member, string ...$dates): void
    {
        foreach ($dates as $date) {
            MemberAttendance::create(['member_id' => $member->id, 'attended_date' => $date]);
        }
    }

    public function testAttendanceRequiresMemberToken(): void
    {
        $this->getJson('/api/public/attendance')->assertUnauthorized();
    }

    public function testAttendanceReturnsDistinctVisitDaysAndRanks(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));

        $me = $this->createMember();
        // Two scans on Dec 7 count as one visit
        $this->visit($me, '2026-12-07', '2026-12-07', '2026-12-08', '2026-12-10', '2026-11-20', '2025-06-01');

        // Five other members with fewer visits this month, one with more
        $others = collect(range(1, 6))->map(fn () => $this->createMember());

        foreach ($others->take(5) as $other) {
            $this->visit($other, '2026-12-01');
        }
        $this->visit($others->last(), '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05');

        $response = $this->withHeader('X-PP-Token', $this->tokenFor($me))
            ->getJson('/api/public/attendance?today=2026-12-10')
            ->assertOk();

        $this->assertSame(
            ['2025-06-01', '2026-11-20', '2026-12-07', '2026-12-08', '2026-12-10'],
            $response->json('dates'),
        );
        $response->assertJsonPath('today', '2026-12-10');

        // Month: 7 members visited; I'm 2nd → top ceil(2/7*100) = 29%
        $response->assertJsonPath('ranks.month.visits', 3)
            ->assertJsonPath('ranks.month.members', 7)
            ->assertJsonPath('ranks.month.top_percent', 29);

        // Week (Dec 7-13): only I visited, too few members to rank
        $response->assertJsonPath('ranks.week.visits', 3)
            ->assertJsonPath('ranks.week.top_percent', null);
    }

    public function testAttendanceIgnoresAClientDateFarFromServerDate(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
        $me = $this->createMember();

        $this->withHeader('X-PP-Token', $this->tokenFor($me))
            ->getJson('/api/public/attendance?today=2020-01-01')
            ->assertOk()
            ->assertJsonPath('today', '2026-12-10');
    }

    public function testLogoReturnsNotFoundWithoutLogo(): void
    {
        $this->getJson('/api/public/share-assets/logo')->assertNotFound();
    }

    public function testLogoIsServedSameOriginAsAnImage(): void
    {
        $disk = (string) config('filesystems.media_disk', 'public');
        Storage::fake($disk);
        // 1x1 transparent PNG
        Storage::disk($disk)->put('logos/gym.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $this->tenant->update(['logo_path' => 'logos/gym.png']);

        $this->get('/api/public/share-assets/logo')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function testLogoRefusesNonImageFiles(): void
    {
        $disk = (string) config('filesystems.media_disk', 'public');
        Storage::fake($disk);
        Storage::disk($disk)->put('logos/notes.txt', 'hello');
        $this->tenant->update(['logo_path' => 'logos/notes.txt']);

        $this->get('/api/public/share-assets/logo')->assertNotFound();
    }
}
