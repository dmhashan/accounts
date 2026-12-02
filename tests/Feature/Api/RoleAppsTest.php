<?php

namespace Tests\Feature\Api;

use App\Models\MemberBodyMeasurement;
use App\Models\MemberMealPlan;
use App\Models\MemberPayment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RoleAppsTest extends ApiRouteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function testGuestIsSentToLoginAndBackToTheAppAfterSignIn(): void
    {
        $this->get('/staff/members')->assertRedirect(route('login.form'));

        $user = $this->createUser(['app.staff']);

        $this->post('/login', ['login' => $user->username, 'password' => 'password'])
            ->assertRedirect('http://localhost/staff/members');
    }

    public function testSignInWithoutARequestedAppStillOpensTheCurrentApp(): void
    {
        $user = $this->createUser(['app.staff']);

        $this->post('/login', ['login' => $user->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    public function testEachAppOpensOnlyForRolesThatHaveIt(): void
    {
        $this->actingAsUser(['app.staff']);

        $this->get('/staff')->assertOk()->assertSee('role-app-root', false);
        $this->get('/staff/members/12')->assertOk();
        $this->get('/admin')->assertForbidden()->assertSee('You can')->assertSee('/staff');
        $this->get('/coach')->assertForbidden();
    }

    public function testOwnerRoleOpensEveryApp(): void
    {
        $this->actingAsUser([], [], $this->createRole('owner'));

        $this->get('/staff')->assertOk();
        $this->get('/admin')->assertOk();
        $this->get('/coach')->assertOk();
    }

    public function testCurrentAppIsUnchangedForSignedInStaff(): void
    {
        $this->actingAsUser(['app.staff']);

        $this->get('/dashboard')->assertRedirect('/#/dashboard');
    }

    public function testOldProfileLinksRedirectToTheMemberApp(): void
    {
        $this->get('/profile')->assertStatus(301)->assertRedirect('/member');
        $this->get('/profile/workout?from=sms')->assertStatus(301)->assertRedirect('/member/workout?from=sms');
        $this->get('/profile/event/summer-run')->assertRedirect('/member/event/summer-run');

        $this->get('/member')->assertOk()->assertSee('public-profile-app', false);
        $this->get('/member/wallet')->assertOk();
    }

    public function testContextListsTheAppsAUserCanOpen(): void
    {
        $this->actingAsUser(['app.staff', 'app.coach']);

        $apps = $this->getJson('/api/app/context')->assertOk()->json('apps');

        $this->assertSame(['staff', 'coach', 'classic'], array_column($apps, 'key'));
    }

    public function testStaffTodayShowsMoneyOnlyWithPermission(): void
    {
        $this->actingAsUser(['app.staff', 'members.view']);
        $member = $this->createMember();
        $account = $this->createCompanyAccount();
        MemberPayment::create([
            'member_id' => $member->id,
            'company_account_id' => $account->id,
            'payment_method' => 'cash',
            'amount' => 3000,
            'paid_amount' => 3000,
            'balance' => 0,
            'is_paid' => true,
            'payment_date' => now()->toDateString(),
        ]);

        $this->getJson('/api/staff/today')
            ->assertOk()
            ->assertJsonPath('totals.payments', null)
            ->assertJsonPath('counts.new_members', 1);

        $this->actingAsUser(['app.staff', 'payments.manage']);

        $this->getJson('/api/staff/today')
            ->assertOk()
            ->assertJsonPath('totals.payments', 3000)
            ->assertJsonPath('totals.payment_count', 1)
            ->assertJsonPath('recent.0.type', 'payment');
    }

    public function testStaffApiNeedsTheStaffApp(): void
    {
        $this->actingAsUser(['payments.manage']);

        $this->getJson('/api/staff/today')->assertForbidden();
    }

    public function testCoachTakesOnAMemberAndRecordsACheckIn(): void
    {
        $coach = $this->actingAsUser(['app.coach', 'coach.members']);
        $mine = $this->createMember();
        $other = $this->createMember();

        $this->getJson('/api/coach/members?scope=mine')->assertOk()->assertJsonCount(0, 'data');

        $this->postJson("/api/coach/members/{$mine->id}/claim")->assertOk()->assertJsonPath('coach_user_id', $coach->id);

        $this->getJson('/api/coach/members?scope=mine')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.check_in_due', true);
        $this->getJson('/api/coach/members?scope=all')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/coach/members?scope=all&search=' . urlencode($other->name))->assertOk()->assertJsonCount(1, 'data');

        $this->postJson("/api/coach/members/{$mine->id}/check-ins", [
            'weight' => 80.4,
            'height' => 175,
            'measurement_date' => now()->toDateString(),
            'notes' => 'Good week',
        ])->assertCreated()->assertJsonPath('data.weight', 80.4);

        $this->assertSame($coach->id, MemberBodyMeasurement::query()->where('member_id', $mine->id)->value('created_by'));

        $this->getJson("/api/coach/members/{$mine->id}")
            ->assertOk()
            ->assertJsonPath('member.coach.id', $coach->id)
            ->assertJsonPath('check_ins.0.notes', 'Good week');

        $this->getJson('/api/coach/overview')
            ->assertOk()
            ->assertJsonPath('counts.my_members', 1)
            ->assertJsonPath('counts.check_ins_due', 0)
            ->assertJsonCount(7, 'visits_by_day');

        $this->deleteJson("/api/coach/members/{$mine->id}/claim")->assertOk();
        $this->assertNull($mine->fresh()->coach_user_id);
    }

    public function testCoachCannotRemoveAnotherCoachsMember(): void
    {
        $otherCoach = $this->createUser(['app.coach', 'coach.members']);
        $member = $this->createMember();
        $member->forceFill(['coach_user_id' => $otherCoach->id])->save();

        $this->actingAsUser(['app.coach', 'coach.members']);

        $this->deleteJson("/api/coach/members/{$member->id}/claim")->assertForbidden();
    }

    public function testMealPlanLifecycleAndMemberAppCard(): void
    {
        $this->actingAsUser(['app.coach', 'coach.members', 'meal_plans.manage']);
        $member = $this->createMember();

        $payload = [
            'title' => 'Muscle gain',
            'goal' => 'muscle_gain',
            'daily_calories' => 2600,
            'protein_g' => 160,
            'carbs_g' => 325,
            'fat_g' => 72,
            'start_date' => now()->toDateString(),
            'review_date' => now()->addDays(28)->toDateString(),
            'meals' => [
                ['time' => '7:00 AM', 'name' => 'Breakfast', 'items' => 'Oats, eggs', 'calories' => 620],
                ['time' => '1:00 PM', 'name' => 'Lunch', 'items' => 'Rice and curry', 'calories' => 720],
            ],
        ];

        $first = $this->postJson("/api/coach/members/{$member->id}/meal-plans", $payload)
            ->assertCreated()
            ->assertJsonPath('data.meals_calories', 1340)
            ->json('data.id');

        // A new plan replaces the active one.
        $second = $this->postJson("/api/coach/members/{$member->id}/meal-plans", [...$payload, 'title' => 'Lean bulk'])
            ->assertCreated()
            ->json('data.id');

        $this->assertFalse(MemberMealPlan::find($first)->is_active);
        $this->assertTrue(MemberMealPlan::find($second)->is_active);

        $this->putJson("/api/coach/meal-plans/{$second}", [...$payload, 'title' => 'Lean bulk v2', 'meals' => []])
            ->assertOk()
            ->assertJsonPath('data.title', 'Lean bulk v2');

        $token = Str::uuid()->toString();
        Cache::put('pp_token:' . $token, ['member_id' => $member->id, 'tenant_uuid' => $this->tenant->tenant_uuid]);

        $this->withHeader('X-PP-Token', $token)
            ->getJson('/api/public/meal-plan')
            ->assertOk()
            ->assertJsonPath('data.title', 'Lean bulk v2');

        $this->deleteJson("/api/coach/meal-plans/{$second}")->assertOk();

        $this->withHeader('X-PP-Token', $token)
            ->getJson('/api/public/meal-plan')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function testMealPlansNeedTheirOwnPermission(): void
    {
        $this->actingAsUser(['app.coach', 'coach.members']);
        $member = $this->createMember();

        $this->postJson("/api/coach/members/{$member->id}/meal-plans", ['title' => 'Plan'])->assertForbidden();
    }

    public function testAdminTurnsAppsOnAndOffPerRole(): void
    {
        $this->createPermission('app.staff', 'Apps');
        $this->createPermission('app.coach', 'Apps');
        $this->createPermission('app.admin', 'Apps');
        $frontDesk = $this->createRole('front-desk');
        $owner = $this->createRole('owner');

        $this->actingAsUser(['app.admin', 'roles.view', 'roles.permissions']);

        $this->putJson("/api/admin/app-access/{$frontDesk->id}", ['app' => 'staff', 'enabled' => true])->assertOk();
        $this->assertTrue($frontDesk->fresh()->hasPermission('app.staff'));

        $roles = collect($this->getJson('/api/admin/app-access')->assertOk()->json('roles'))->keyBy('slug');
        $this->assertTrue($roles['front-desk']['apps']['staff']);
        $this->assertFalse($roles['front-desk']['apps']['coach']);
        $this->assertTrue($roles['owner']['locked']);

        $this->putJson("/api/admin/app-access/{$frontDesk->id}", ['app' => 'staff', 'enabled' => false])->assertOk();
        $this->assertFalse($frontDesk->fresh()->hasPermission('app.staff'));

        $this->putJson("/api/admin/app-access/{$owner->id}", ['app' => 'staff', 'enabled' => false])->assertUnprocessable();
    }

    public function testAdminOverviewHidesMoneyWithoutPermission(): void
    {
        $this->actingAsUser(['app.admin']);

        $this->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonPath('money', null)
            ->assertJsonPath('people', null)
            ->assertJsonStructure(['members' => ['active', 'new_this_month', 'visits_today', 'renewals_due']]);

        $member = $this->createMember();
        MemberPayment::create([
            'member_id' => $member->id,
            'company_account_id' => $this->createCompanyAccount()->id,
            'payment_method' => 'cash',
            'amount' => 1500,
            'paid_amount' => 1500,
            'balance' => 0,
            'is_paid' => true,
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAsUser(['app.admin', 'accounts.manage', 'employees.manage']);

        $this->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonPath('money.income', 1500)
            ->assertJsonPath('money.today_income', 1500)
            ->assertJsonPath('money.months.5.income', 1500)
            ->assertJsonCount(6, 'money.months')
            ->assertJsonStructure(['people' => ['active', 'present_today', 'on_leave_today', 'absent_today']]);
    }
}
