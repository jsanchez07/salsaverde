<?php

/**
 * Minimal iCalendar (RFC 5545) builder — just enough for one-off "add this
 * match" / "add the whole schedule" downloads, not a general-purpose library.
 */

function ics_escape_text(string $s): string {
    return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s);
}

/** UTC is always unambiguous to every calendar app, so no VTIMEZONE block is needed. */
function ics_datetime_utc(DateTimeImmutable $dt): string {
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
}

function ics_build_event(
    string $uid,
    string $summary,
    DateTimeImmutable $start,
    DateTimeImmutable $end,
    string $location = '',
    string $description = ''
): string {
    $lines = [
        'BEGIN:VEVENT',
        'UID:' . $uid,
        'DTSTAMP:' . ics_datetime_utc(new DateTimeImmutable('now')),
        'DTSTART:' . ics_datetime_utc($start),
        'DTEND:' . ics_datetime_utc($end),
        'SUMMARY:' . ics_escape_text($summary),
    ];
    if ($location !== '') {
        $lines[] = 'LOCATION:' . ics_escape_text($location);
    }
    if ($description !== '') {
        $lines[] = 'DESCRIPTION:' . ics_escape_text($description);
    }
    $lines[] = 'END:VEVENT';

    return implode("\r\n", $lines);
}

/** @param list<string> $eventBlocks */
function ics_build_calendar(array $eventBlocks): string {
    $lines = array_merge(
        ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Salsa Verde FC//Schedule//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'],
        $eventBlocks,
        ['END:VCALENDAR']
    );

    return implode("\r\n", $lines) . "\r\n";
}
