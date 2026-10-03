<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Services;

use App\Plugins\SeasonHubPlugin\Infrastructure\Persistence\SeasonHubRepository;

final class ScheduleExportService
{
    private SeasonHubRepository $repository;

    public function __construct(?SeasonHubRepository $repository = null)
    {
        $this->repository = $repository ?? new SeasonHubRepository();
    }

    public function exportIcsCalendar(int $seasonId, ?int $userId = null, string $tenantId = 'default'): string
    {
        if ($userId !== null && $userId > 0) {
            $schedules = $this->repository->getUserWatchlistSchedules($seasonId, $userId, $tenantId);
        } else {
            $schedules = $this->repository->getSeasonSchedules($seasonId, $tenantId);
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Anime Forum//Season Hub Calendar//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Anime Airing Schedule',
            'X-WR-TIMEZONE:UTC',
        ];

        $dayMap = [
            'monday' => 'MO',
            'tuesday' => 'TU',
            'wednesday' => 'WE',
            'thursday' => 'TH',
            'friday' => 'FR',
            'saturday' => 'SA',
            'sunday' => 'SU',
        ];

        foreach ($schedules as $item) {
            $title = preg_replace('/[^\w\s\-.,]/u', '', (string)$item['title']);
            $time = str_replace(':', '', (string)$item['broadcast_time']);
            if (strlen($time) === 4) {
                $time .= '00';
            } else {
                $time = '000000';
            }

            $dateBase = date('Ymd');
            $dayCode = $dayMap[strtolower((string)$item['broadcast_day'])] ?? 'SU';
            $uid = 'anime_' . $item['id'] . '_' . md5((string)$item['title']) . '@animeforum';

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $uid;
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART:' . $dateBase . 'T' . $time . 'Z';
            $lines[] = 'DURATION:PT30M';
            $lines[] = 'RRULE:FREQ=WEEKLY;BYDAY=' . $dayCode;
            $lines[] = 'SUMMARY:' . $title;
            if (!empty($item['synopsis'])) {
                $cleanSynopsis = (string)preg_replace('/[\r\n]+/', ' ', (string)$item['synopsis']);
                $lines[] = 'DESCRIPTION:' . substr($cleanSynopsis, 0, 200);
            }
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }
}
