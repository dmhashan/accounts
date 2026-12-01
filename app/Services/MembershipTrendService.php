<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberPayment;
use Carbon\CarbonImmutable;

/**
 * Monthly new joins and paid membership payments for one year, for the
 * dashboard "Joins & membership payments" chart.
 */
class MembershipTrendService
{
    /**
     * @return array{year: int, months: array<int, array{month: int, joins: ?int, membership_payments: ?int, membership_amount: ?float}>, totals: array{joins: int, membership_payments: int, membership_amount: float}}
     */
    public function forYear(int $year, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $start = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $end = $start->endOfYear();

        $joins = array_fill(1, 12, 0);
        Member::query()
            ->where('is_temp', false)
            ->whereBetween('joined_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('joined_date')
            ->each(function ($date) use (&$joins) {
                $joins[(int) CarbonImmutable::parse($date)->month]++;
            });

        $payments = array_fill(1, 12, 0);
        $amounts = array_fill(1, 12, 0.0);
        MemberPayment::query()
            ->whereHas('membership')
            ->where('is_paid', true)
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->get(['payment_date', 'amount'])
            ->each(function (MemberPayment $payment) use (&$payments, &$amounts) {
                $month = (int) $payment->payment_date->month;
                $payments[$month]++;
                $amounts[$month] += (float) $payment->amount;
            });

        $months = [];

        foreach (range(1, 12) as $month) {
            // Months that have not started yet are null, so the chart leaves them blank instead of drawing zero.
            $isFuture = $start->month($month)->startOfMonth()->greaterThan($today);
            $months[] = [
                'month' => $month,
                'joins' => $isFuture ? null : $joins[$month],
                'membership_payments' => $isFuture ? null : $payments[$month],
                'membership_amount' => $isFuture ? null : round($amounts[$month], 2),
            ];
        }

        return [
            'year' => $year,
            'months' => $months,
            'totals' => [
                'joins' => array_sum($joins),
                'membership_payments' => array_sum($payments),
                'membership_amount' => round(array_sum($amounts), 2),
            ],
        ];
    }
}
