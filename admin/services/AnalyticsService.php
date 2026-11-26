<?php

declare(strict_types=1);

// ==========================================
// FCNFLS - Analytics Processing Service
// ==========================================

final class AnalyticsService
{
    private array $records;

    private DateTimeZone $timezone;

    public function __construct(array $records)
    {
        $this->records = $records;

        $this->timezone = new DateTimeZone(
            'Asia/Kuala_Lumpur'
        );
    }

    // Filter records by date range
    public function filterByDays(int $days): array
    {
        $days = max(1, min(90, $days));

        $today = new DateTimeImmutable(
            'today',
            $this->timezone
        );

        $start = $today
            ->modify('-' . ($days - 1) . ' days')
            ->format('Y-m-d 00:00:00');

        $end = $today
            ->format('Y-m-d 23:59:59');

        return array_values(

            array_filter(

                $this->records,

                static function (
                    array $record
                ) use ($start, $end): bool {

                    return
                        $record['searched_at'] >= $start
                        &&
                        $record['searched_at'] <= $end;
                }
            )
        );
    }

    // Dashboard statistics
    public function getSummary(array $records): array
    {
        $total = count($records);

        $successful = 0;

        foreach ($records as $record) {

            if ($record['status'] === 'success') {
                $successful++;
            }
        }

        $failed = $total - $successful;

        return [

            'total' => $total,

            'successful' => $successful,

            'failed' => $failed,

            'success_rate' => $total > 0

                ? round(
                    $successful / $total * 100,
                    1
                )

                : 0

        ];
    }

    // Daily search trend
    public function getDailyTrend(
        array $records,
        int $days
    ): array {

        $days = max(1, min(90, $days));

        $today = new DateTimeImmutable(
            'today',
            $this->timezone
        );

        $grouped = [];

        for ($i = $days - 1; $i >= 0; $i--) {

            $date = $today
                ->modify("-{$i} days")
                ->format('Y-m-d');

            $grouped[$date] = 0;
        }

        foreach ($records as $record) {

            $date = substr(
                $record['searched_at'],
                0,
                10
            );

            if (isset($grouped[$date])) {
                $grouped[$date]++;
            }
        }

        return [

            'labels' => array_keys($grouped),

            'values' => array_values($grouped)

        ];
    }

    // Most searched facilities
    public function getTopFacilities(
        array $records,
        int $limit = 5,
        string $language = 'en'
    ): array {

        $grouped = [];

        foreach ($records as $record) {

            if (
                $record['status'] !== 'success'
                ||
                empty($record['facility_id'])
            ) {
                continue;
            }

            $id = $record['facility_id'];

            $name = $language === 'ms'

                ? (
                    $record['facility_name_ms']
                    ?: $record['facility_name']
                )

                : $record['facility_name'];

            if (!isset($grouped[$id])) {

                $grouped[$id] = [

                    'facility_id' => $id,

                    'name' => $name,

                    'total' => 0

                ];
            }

            $grouped[$id]['total']++;
        }

        $result = array_values($grouped);

        usort(

            $result,

            static function (
                array $a,
                array $b
            ): int {

                return
                    ($b['total'] <=> $a['total'])
                    ?:
                    ($a['facility_id'] <=> $b['facility_id']);
            }
        );

        return array_slice(
            $result,
            0,
            max(1, $limit)
        );
    }

    // Peak usage hours
    public function getHourlyTrend(
        array $records
    ): array {

        $hours = array_fill(0, 24, 0);

        foreach ($records as $record) {

            $hour = (int) substr(
                $record['searched_at'],
                11,
                2
            );

            if (isset($hours[$hour])) {
                $hours[$hour]++;
            }
        }

        $labels = [];

        for ($i = 0; $i < 24; $i++) {

            $labels[] = sprintf(
                '%02d:00',
                $i
            );
        }

        return [

            'labels' => $labels,

            'values' => $hours

        ];
    }

    // Keyword versus filter searches
    public function getSearchMethods(
        array $records
    ): array {

        $methods = [

            'keyword' => 0,

            'filter' => 0

        ];

        foreach ($records as $record) {

            $type = $record['search_type'];

            if (isset($methods[$type])) {
                $methods[$type]++;
            }
        }

        return $methods;
    }
}