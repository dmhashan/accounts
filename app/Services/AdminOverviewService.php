<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Expense;
use App\Models\Member;
use App\Models\MemberPayment;
use App\Models\PaymentMembership;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** The Admin app home: the month so far, members and people at a glance. */
class AdminOverviewService
{
    public function build(User $user): array
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $canMoney = collect(['accounts.manage', 'accounts.transactions', 'reports.daily_summary', 'reports.real_profit', 'reports.statistics', 'reports.view'])
            ->contains(fn (string $slug) => $user->hasPermission($slug));
        $canPeople = $user->hasPermission('employees.manage') || $user->hasPermission('employee_pay_sheets.manage');

        $activeMembers = Member::query()
            ->where('is_temp', false)
            ->whereExists(function ($query) use ($today) {
                $query->select(DB::raw(1))
                    ->from('payment_memberships')
                    ->join('member_payments', 'member_payments.id', '=', 'payment_memberships.member_payment_id')
                    ->whereColumn('member_payments.member_id', 'members.id')
                    ->where('payment_memberships.end_date', '>=', $today->toDateString());
            })
            ->count();

        return [
            'month_label' => $today->format('F Y'),
            'money' => $canMoney ? [
                'income' => $this->income($monthStart, $today),
                'expenses' => (float) Expense::query()->whereDate('expense_date', '>=', $monthStart)->whereDate('expense_date', '<=', $today)->sum('amount'),
                'today_income' => $this->income($today, $today),
                'months' => $this->months($today),
            ] : null,
            'members' => [
                'active' => $activeMembers,
                'new_this_month' => Member::query()->where('is_temp', false)->whereDate('joined_date', '>=', $monthStart)->whereDate('joined_date', '<=', $today)->count(),
                'visits_today' => DB::table('member_attendances')->whereDate('attended_date', $today)->distinct()->count('member_id'),
                'renewals_due' => $this->renewalsDue($today),
            ],
            'people' => $canPeople ? $this->people($today) : null,
        ];
    }

    private function income(Carbon $from, Carbon $to): float
    {
        $payments = (float) MemberPayment::query()->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)->sum('paid_amount');
        $sales = (float) Sale::query()->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('paid_amount');

        return round($payments + $sales, 2);
    }

    /** @return array<int, array{month: string, label: string, income: float, expenses: float}> */
    private function months(Carbon $today): array
    {
        $rows = [];

        for ($i = 5; $i >= 0; $i--) {
            $start = $today->copy()->startOfMonth()->subMonthsNoOverflow($i);
            $end = $i === 0 ? $today->copy() : $start->copy()->endOfMonth();
            $rows[] = [
                'month' => $start->format('Y-m'),
                'label' => $start->format('M'),
                'income' => $this->income($start, $end),
                'expenses' => round((float) Expense::query()->whereDate('expense_date', '>=', $start)->whereDate('expense_date', '<=', $end)->sum('amount'), 2),
            ];
        }

        return $rows;
    }

    private function renewalsDue(Carbon $today): int
    {
        $latestEnd = PaymentMembership::query()
            ->join('member_payments', 'member_payments.id', '=', 'payment_memberships.member_payment_id')
            ->select('member_payments.member_id', DB::raw('max(payment_memberships.end_date) as end_date'))
            ->groupBy('member_payments.member_id');

        return DB::query()
            ->fromSub($latestEnd, 'latest')
            ->whereDate('end_date', '>=', $today)
            ->whereDate('end_date', '<=', $today->copy()->addDays(7))
            ->count();
    }

    private function people(Carbon $today): array
    {
        $statuses = EmployeeAttendance::query()
            ->whereDate('attendance_date', $today)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'active' => Employee::query()->where('status', 'active')->count(),
            'present_today' => (int) ($statuses['present'] ?? 0) + (int) ($statuses['half_day'] ?? 0),
            'on_leave_today' => (int) ($statuses['leave'] ?? 0),
            'absent_today' => (int) ($statuses['absent'] ?? 0),
        ];
    }
}
