<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;

/**
 * Writes out the codes the analytics service returns, in the reader's language. Applied
 * after reading the cache, which people with different languages share.
 */
class AnalyticsTexts
{
    /**
     * Reasons from an older service version are sentences already and stay as they are.
     *
     * @return list<string>
     */
    public static function reasons(mixed $reasons): array
    {
        return array_values(array_map(fn (mixed $reason): string => is_array($reason)
            ? self::reason((string) ($reason['code'] ?? ''), (float) ($reason['value'] ?? 0))
            : (string) $reason, is_array($reasons) ? $reasons : []));
    }

    public static function agingBucket(string $code): string
    {
        return match ($code) {
            'not_due' => __('Not yet due'),
            '1_30' => __('1–30 days'),
            '31_60' => __('31–60 days'),
            '61_90' => __('61–90 days'),
            'over_90' => __('90+ days'),
            default => $code,
        };
    }

    /**
     * Short name of an ISO weekday (1 = Monday).
     */
    public static function weekday(int|string $day): string
    {
        return is_int($day)
            ? CarbonImmutable::now()->startOfWeek()->addDays($day - 1)->isoFormat('ddd')
            : mb_substr($day, 0, 3);
    }

    /**
     * @return array<string, string>
     */
    public static function reportLabels(): array
    {
        return [
            'daily_rate' => __('Daily rate'),
            'weekly_average' => __('7-day average'),
            'attendance_rate' => __('Attendance rate (%)'),
            'attendance_summary' => __('Overall attendance: {rate}% over {days} school days. Trend: {trend}.', ['rate' => '{rate}', 'days' => '{days}', 'trend' => '{trend}']),
            'improving' => __('improving'),
            'declining' => __('declining'),
            'steady' => __('steady'),
            'unknown' => __('not enough data'),
            'collected' => __('Collected'),
            'expenses' => __('Expenses'),
            'forecast' => __('Forecast (collected)'),
            'finance' => __('Collections, expenses and forecast'),
            'no_data' => __('No data.'),
        ];
    }

    private static function reason(string $code, float $value): string
    {
        return match ($code) {
            'low_attendance' => __('Attendance below {percent}%', ['percent' => $value]),
            'recent_absences' => __('{count, plural, one {# absence in the last two weeks} other {# absences in the last two weeks}}', ['count' => $value]),
            'often_late' => __('Frequently late'),
            'few_lessons' => __('few lessons completed'),
            'low_quiz_scores' => __('low quiz scores'),
            'missing_homework' => __('missing homework'),
            'not_active' => __('not active recently'),
            default => $code,
        };
    }
}
