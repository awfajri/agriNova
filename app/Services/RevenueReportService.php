<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class RevenueReportService
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function report(string $period = 'daily'): array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);

        [$start, $end, $step, $format, $periodLabel] = match ($period) {
            'weekly' => [
                $now->startOfWeek(CarbonImmutable::MONDAY)->subWeeks(11),
                $now->startOfWeek(CarbonImmutable::MONDAY)->addWeek(),
                'week',
                'd M',
                '12 minggu terakhir',
            ],
            'monthly' => [
                $now->startOfMonth()->subMonths(11),
                $now->startOfMonth()->addMonth(),
                'month',
                'M Y',
                '12 bulan terakhir',
            ],
            default => [
                $now->startOfDay()->subDays(29),
                $now->startOfDay()->addDay(),
                'day',
                'd/m',
                '30 hari terakhir',
            ],
        };

        $orders = Order::query()
            ->where('payment_status', 'paid')
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $start->utc()->toDateTimeString())
            ->where('paid_at', '<', $end->utc()->toDateTimeString())
            ->orderBy('paid_at')
            ->get(['id', 'order_number', 'customer_name', 'total', 'paid_at', 'payment_method']);

        $pointStarts = $this->periodStarts($start, $end, $step);
        $totals = array_fill_keys(array_map(fn (CarbonImmutable $date) => $date->format('Y-m-d'), $pointStarts), 0);

        foreach ($orders as $order) {
            $paidAt = CarbonImmutable::parse($order->paid_at, 'UTC')->setTimezone(self::TIMEZONE);
            $bucket = match ($step) {
                'week' => $paidAt->startOfWeek(CarbonImmutable::MONDAY),
                'month' => $paidAt->startOfMonth(),
                default => $paidAt->startOfDay(),
            };
            $key = $bucket->format('Y-m-d');
            if (array_key_exists($key, $totals)) {
                $totals[$key] += (int) round((float) $order->total * 100);
            }
        }

        $points = array_map(function (CarbonImmutable $date) use ($totals, $format): array {
            $key = $date->format('Y-m-d');

            return [
                'key' => $key,
                'label' => $date->locale('id')->translatedFormat($format),
                'amount' => ($totals[$key] ?? 0) / 100,
            ];
        }, $pointStarts);

        return [
            'period' => $step === 'day' ? 'daily' : ($step === 'week' ? 'weekly' : 'monthly'),
            'periodLabel' => $periodLabel,
            'rangeStart' => $start,
            'rangeEnd' => $end->subSecond(),
            'total' => $orders->sum(fn (Order $order) => (float) $order->total),
            'transactionCount' => $orders->count(),
            'points' => $points,
            'orders' => $orders,
        ];
    }

    private function periodStarts(CarbonImmutable $start, CarbonImmutable $end, string $step): array
    {
        $dates = [];
        $cursor = $start;

        while ($cursor < $end) {
            $dates[] = $cursor;
            $cursor = match ($step) {
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        return $dates;
    }
}
