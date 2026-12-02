<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Member;
use App\Models\MemberAttendance;
use App\Models\MemberPayment;
use App\Models\PaymentMembership;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The Staff app home: what happened at the front desk today and who needs
 * attention. Money totals are shown only to people who can see that money.
 */
class StaffTodayService
{
    public function build(User $user): array
    {
        $today = Carbon::today();
        $canPayments = $user->hasPermission('payments.manage');
        $canSales = $user->hasPermission('sales.process') || $user->hasPermission('sales.paid.view') || $user->hasPermission('sales.create');
        $canExpenses = $user->hasPermission('expenses.manage') || $user->hasPermission('accounts.manage');

        $payments = $canPayments
            ? (float) MemberPayment::query()->whereDate('payment_date', $today)->sum('paid_amount')
            : null;
        $paymentCount = $canPayments
            ? MemberPayment::query()->whereDate('payment_date', $today)->count()
            : null;
        $sales = $canSales
            ? (float) Sale::query()->whereDate('created_at', $today)->sum('paid_amount')
            : null;
        $saleCount = $canSales
            ? Sale::query()->whereDate('created_at', $today)->count()
            : null;
        $expenses = $canExpenses
            ? (float) Expense::query()->whereDate('expense_date', $today)->sum('amount')
            : null;

        $latestEnd = PaymentMembership::query()
            ->join('member_payments', 'member_payments.id', '=', 'payment_memberships.member_payment_id')
            ->select('member_payments.member_id', DB::raw('max(payment_memberships.end_date) as end_date'))
            ->groupBy('member_payments.member_id');

        $expiring = Member::query()
            ->joinSub($latestEnd, 'latest', 'latest.member_id', '=', 'members.id')
            ->where('members.is_temp', false)
            ->where('members.is_active', true)
            ->whereDate('latest.end_date', '>=', $today->copy()->subDays(3))
            ->whereDate('latest.end_date', '<=', $today->copy()->addDays(7))
            ->orderBy('latest.end_date')
            ->limit(8)
            ->get(['members.id', 'members.name', 'members.phone_number', 'members.biometric_member_id', 'latest.end_date'])
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'phone_number' => $m->phone_number,
                'member_code' => $m->biometric_member_id,
                'end_date' => Carbon::parse($m->end_date)->toDateString(),
                'days_left' => (int) $today->diffInDays(Carbon::parse($m->end_date), false),
            ])
            ->all();

        return [
            'date' => $today->toDateString(),
            'totals' => [
                'payments' => $payments,
                'payment_count' => $paymentCount,
                'sales' => $sales,
                'sale_count' => $saleCount,
                'expenses' => $expenses,
                'collected' => $payments === null && $sales === null ? null : (float) ($payments ?? 0) + (float) ($sales ?? 0),
            ],
            'counts' => [
                'visits' => MemberAttendance::query()->whereDate('attended_date', $today)->distinct()->count('member_id'),
                'new_members' => Member::query()->where('is_temp', false)->whereDate('joined_date', $today)->count(),
                'expiring' => count($expiring),
            ],
            'expiring' => $expiring,
            'recent' => $this->recent($canPayments, $canSales, $canExpenses, $today),
        ];
    }

    private function recent(bool $canPayments, bool $canSales, bool $canExpenses, Carbon $today): array
    {
        $items = collect();

        if ($canPayments) {
            $items = $items->merge(MemberPayment::query()->with('member:id,name')->whereDate('payment_date', $today)
                ->latest('id')->limit(10)->get()
                ->map(fn (MemberPayment $p) => [
                    'type' => 'payment',
                    'id' => $p->id,
                    'title' => $p->member?->name ?? 'Payment',
                    'subtitle' => 'Membership payment',
                    'amount' => (float) $p->paid_amount,
                    'at' => optional($p->created_at)->toIso8601String(),
                ]));
        }

        if ($canSales) {
            $items = $items->merge(Sale::query()->whereDate('created_at', $today)->latest('id')->limit(10)->get()
                ->map(fn (Sale $s) => [
                    'type' => 'sale',
                    'id' => $s->id,
                    'title' => $s->customer_name ?: 'Walk-in',
                    'subtitle' => $s->is_paid ? 'Sale' : 'Sale, not fully paid',
                    'amount' => (float) $s->total_amount,
                    'at' => optional($s->created_at)->toIso8601String(),
                ]));
        }

        if ($canExpenses) {
            $items = $items->merge(Expense::query()->whereDate('expense_date', $today)->latest('id')->limit(10)->get()
                ->map(fn (Expense $e) => [
                    'type' => 'expense',
                    'id' => $e->id,
                    'title' => $e->category ?: 'Expense',
                    'subtitle' => $e->notes ?: 'Expense',
                    'amount' => -1 * (float) $e->amount,
                    'at' => optional($e->created_at)->toIso8601String(),
                ]));
        }

        return $items->sortByDesc('at')->take(12)->values()->all();
    }
}
