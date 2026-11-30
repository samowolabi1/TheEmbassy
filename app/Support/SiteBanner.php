<?php

namespace App\Support;

use App\Models\EmpowermentProgramme;
use App\Models\Event;
use App\Models\Setting;
use Throwable;

/**
 * The gold bar above the site header. The office chooses in Content & announcements whether it
 * shows and what it points to: an event, an empowerment programme or any link. Until they save
 * a choice, the bar from config/church.php shows.
 *
 * It hides itself once the chosen event is over or the programme closes, so it never points
 * people at something they can no longer join.
 */
class SiteBanner
{
    public const SOURCES = ['event' => 'An event', 'empowerment' => 'Empowerment registration', 'custom' => 'Any link'];

    /** Setting keys, saved in the settings table. */
    public const KEYS = ['banner.enabled', 'banner.source', 'banner.event_id', 'banner.programme_id', 'banner.text', 'banner.cta', 'banner.url'];

    /**
     * What the office saved, with defaults.
     *
     * @return array{saved: bool, enabled: bool, source: string, event_id: ?int, programme_id: ?int, text: ?string, cta: ?string, url: ?string}
     */
    public static function settings(): array
    {
        try {
            $s = Setting::values();
        } catch (Throwable) {
            $s = [];
        }

        return [
            'saved' => array_key_exists('banner.enabled', $s),
            'enabled' => ($s['banner.enabled'] ?? '1') === '1',
            'source' => array_key_exists($s['banner.source'] ?? '', self::SOURCES) ? $s['banner.source'] : 'event',
            'event_id' => isset($s['banner.event_id']) && $s['banner.event_id'] !== '' ? (int) $s['banner.event_id'] : null,
            'programme_id' => isset($s['banner.programme_id']) && $s['banner.programme_id'] !== '' ? (int) $s['banner.programme_id'] : null,
            'text' => ($s['banner.text'] ?? '') !== '' ? $s['banner.text'] : null,
            'cta' => ($s['banner.cta'] ?? '') !== '' ? $s['banner.cta'] : null,
            'url' => ($s['banner.url'] ?? '') !== '' ? $s['banner.url'] : null,
        ];
    }

    /**
     * The bar to show now, or null when it's off or what it points to is over.
     *
     * @return array{text: string, cta: string, href: string}|null
     */
    public static function current(): ?array
    {
        $s = self::settings();

        if (! $s['saved']) {
            $fallback = config('church.banner');

            return $fallback ? ['text' => $fallback['text'], 'cta' => $fallback['cta'], 'href' => route($fallback['route'])] : null;
        }

        if (! $s['enabled']) {
            return null;
        }

        $bar = match ($s['source']) {
            'event' => self::forEvent($s['event_id']),
            'empowerment' => self::forProgramme($s['programme_id']),
            default => $s['text'] && $s['url'] ? ['text' => $s['text'], 'cta' => 'Learn more', 'href' => $s['url']] : null,
        };

        if (! $bar) {
            return null;
        }

        return [
            'text' => $s['text'] ?? $bar['text'],
            'cta' => $s['cta'] ?? $bar['cta'],
            'href' => $bar['href'],
        ];
    }

    /**
     * @return array{text: string, cta: string, href: string}|null
     */
    private static function forEvent(?int $id): ?array
    {
        $event = $id ? Event::query()->upcoming()->find($id) : null;
        if (! $event) {
            return null;
        }

        return [
            'text' => $event->title.' · '.$event->starts_at->format('D j M'),
            'cta' => $event->ticketTypes()->exists() ? 'Register now' : 'See details',
            'href' => route('events.show', $event),
        ];
    }

    /**
     * @return array{text: string, cta: string, href: string}|null
     */
    private static function forProgramme(?int $id): ?array
    {
        $programme = $id ? EmpowermentProgramme::find($id) : null;
        if (! $programme || ! $programme->is_published || ($programme->closes_on && $programme->closes_on->lt(today()))) {
            return null;
        }

        $opensLater = $programme->opens_on && $programme->opens_on->gt(today());

        return [
            'text' => $programme->title.($opensLater ? ': applications open '.$programme->opens_on->format('j M') : ': applications are open'),
            'cta' => $opensLater ? 'Find out more' : 'Apply now',
            'href' => route('empowerment.show', $programme),
        ];
    }
}
