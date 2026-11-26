<?php

declare(strict_types=1);

// ==========================================
// FCNFLS - Demo Data Provider
// ==========================================

final class DemoDataProvider
{
    private PDO $pdo;

    private DateTimeZone $timezone;

    private ?array $records = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;

        $this->timezone = new DateTimeZone(
            'Asia/Kuala_Lumpur'
        );
    }

    // Generate a repeatable number
    private function number(
        string $seed,
        int $min,
        int $max
    ): int {

        $hash = hexdec(
            substr(hash('sha256', $seed), 0, 7)
        );

        return $min + (
            (int) $hash % ($max - $min + 1)
        );
    }

    // Retrieve actual facilities
    private function getFacilities(): array
    {
        $sql = "
            SELECT
                f.facility_id,
                f.facility_name,
                f.facility_name_ms,
                f.facility_type,
                f.block_code,
                fl.floor_no

            FROM facilities f

            INNER JOIN floors fl
                ON f.floor_id = fl.floor_id

            ORDER BY f.facility_id ASC
        ";

        return $this->pdo
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate 90 days of simulated search data
    public function getSearchRecords(): array
    {
        if ($this->records !== null) {
            return $this->records;
        }

        $facilities = $this->getFacilities();

        if (empty($facilities)) {
            return $this->records = [];
        }

        $records = [];

        $today = new DateTimeImmutable(
            'today',
            $this->timezone
        );

        $now = new DateTimeImmutable(
            'now',
            $this->timezone
        );

        $facilityCount = count($facilities);

        $failedKeywords = [
            'unknown room',
            'computer room',
            'lecture hall 99',
            'unlisted laboratory',
            'meeting hall'
        ];

        $weightedHours = [
            7, 8, 8, 9, 9,
            10, 10, 10,
            11, 11, 12, 13,
            14, 14, 14,
            15, 15, 16, 16,
            17, 18, 19, 20, 21
        ];

        for ($day = 89; $day >= 0; $day--) {

            $date = $today->modify(
                "-{$day} days"
            );

            $dateKey = $date->format('Y-m-d');

            $isWeekend = (int) $date->format('N') >= 6;

            $dailySearches = $isWeekend

                ? $this->number(
                    $dateKey . '-count',
                    15,
                    45
                )

                : $this->number(
                    $dateKey . '-count',
                    65,
                    145
                );

            for ($i = 0; $i < $dailySearches; $i++) {

                $seed = $dateKey . '-' . $i;

                $facilityIndex = $this->number(
                    $seed . '-facility',
                    0,
                    $facilityCount - 1
                );

                $facility = $facilities[
                    $facilityIndex
                ];

                $successful = $this->number(
                    $seed . '-success',
                    1,
                    100
                ) <= 87;

                $searchType = $this->number(
                    $seed . '-method',
                    1,
                    100
                ) <= 75

                    ? 'keyword'
                    : 'filter';

                $hour = $weightedHours[
                    $this->number(
                        $seed . '-hour',
                        0,
                        count($weightedHours) - 1
                    )
                ];

                $minute = $this->number(
                    $seed . '-minute',
                    0,
                    59
                );

                $second = $this->number(
                    $seed . '-second',
                    0,
                    59
                );

                $searchedAt = $date->setTime(
                    $hour,
                    $minute,
                    $second
                );

                // Do not generate future searches
                if ($searchedAt > $now) {
                    continue;
                }

                $keyword = $successful

                    ? $facility['facility_name']

                    : $failedKeywords[
                        $this->number(
                            $seed . '-keyword',
                            0,
                            count($failedKeywords) - 1
                        )
                    ];

                $records[] = [

                    'search_id' =>
                        'DEMO-' .
                        $date->format('Ymd') .
                        '-' . $i,

                    'facility_id' => $successful

                        ? (int) $facility['facility_id']
                        : null,

                    'facility_name' => $successful

                        ? $facility['facility_name']
                        : null,

                    'facility_name_ms' => $successful

                        ? $facility['facility_name_ms']
                        : null,

                    'facility_type' => $successful

                        ? $facility['facility_type']
                        : null,

                    'floor_no' => $successful

                        ? (int) $facility['floor_no']
                        : null,

                    'block_code' => $successful

                        ? $facility['block_code']
                        : null,

                    'search_keyword' => $searchType === 'keyword'

                        ? $keyword
                        : null,

                    'search_type' => $searchType,

                    'status' => $successful

                        ? 'success'
                        : 'failed',

                    'searched_at' =>
                        $searchedAt->format(
                            'Y-m-d H:i:s'
                        ),

                    'source' => 'demo'

                ];
            }
        }

        usort(
            $records,
            static fn(array $a, array $b): int =>
                strcmp(
                    $b['searched_at'],
                    $a['searched_at']
                )
        );

        return $this->records = $records;
    }
}