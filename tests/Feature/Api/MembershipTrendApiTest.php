<?php

namespace Tests\Feature\Api;

use App\Models\MemberPayment;
use App\Models\PaymentMembership;
use Illuminate\Support\Carbon;

class MembershipTrendApiTest extends ApiRouteTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testReturnsMonthlyJoinsAndPaidMembershipPaymentsForTheYear(): void
    {
        Carbon::setTestNow('2026-06-15 10:00:00');
        $this->actingAsUser(['dashboard.widget.membership_trend']);

        $plan = $this->createPaymentPlan();
        $member = $this->createMember(null, ['joined_date' => '2026-01-10']);
        $this->createMember(null, ['joined_date' => '2026-01-20']);
        $this->createMember(null, ['joined_date' => '2026-03-05']);
        // Not counted: walk-in temp member, and a join from another year.
        $this->createMember(null, ['joined_date' => '2026-03-06', 'is_temp' => true]);
        $this->createMember(null, ['joined_date' => '2025-12-31']);

        $this->membershipPayment($member, $plan, '2026-01-12', 3500);
        $this->membershipPayment($member, $plan, '2026-02-12', 3500);
        $this->membershipPayment($member, $plan, '2026-02-20', 2000);
        // Not counted: unpaid (outstanding) membership payment, and a non-membership payment.
        $this->membershipPayment($member, $plan, '2026-02-25', 3500, false);
        MemberPayment::create([
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'amount' => 999,
            'payment_date' => '2026-02-26',
            'is_paid' => true,
        ]);

        $response = $this->getJson('/api/dashboard/membership-trend?year=2026')->assertOk();

        $response
            ->assertJsonPath('year', 2026)
            ->assertJsonPath('totals.joins', 3)
            ->assertJsonPath('totals.membership_payments', 3)
            ->assertJsonPath('months.0.joins', 2)
            ->assertJsonPath('months.0.membership_payments', 1)
            ->assertJsonPath('months.1.membership_payments', 2)
            ->assertJsonPath('months.2.joins', 1)
            ->assertJsonPath('months.5.joins', 0)
            // Months after the current one stay empty rather than zero.
            ->assertJsonPath('months.6.joins', null)
            ->assertJsonPath('months.11.membership_payments', null);

        $this->assertEquals(5500, $response->json('months.1.membership_amount'));
        $this->assertCount(12, $response->json('months'));
    }

    public function testRequiresTheWidgetPermission(): void
    {
        $this->actingAsUser(['dashboard.view']);

        $this->getJson('/api/dashboard/membership-trend')->assertForbidden();
    }

    private function membershipPayment($member, $plan, string $date, float $amount, bool $paid = true): void
    {
        $payment = MemberPayment::create([
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'amount' => $amount,
            'payment_date' => $date,
            'is_paid' => $paid,
        ]);

        PaymentMembership::create([
            'member_payment_id' => $payment->id,
            'payment_plan_id' => $plan->id,
            'start_date' => $date,
            'end_date' => Carbon::parse($date)->addMonth()->toDateString(),
        ]);
    }
}
