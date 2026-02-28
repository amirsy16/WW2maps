<?php

namespace App\Http\Controllers;

use App\Models\Ww2Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class Ww2EventController extends Controller
{
    /**
     * GET /api/events
     *
     * Query parameters:
     *   lang            string   "en" | "id"  (default: "en")
     *   year            integer  Filter by year, e.g. 1944
     *   type            string   Filter by event type, e.g. "invasion"
     *   side            string   Filter by side: "axis" | "allied"
     *   importance_min  integer  Minimum importance (1–10)
     */
    public function index(Request $request): JsonResponse
    {
        $lang  = $this->resolveLang($request);
        $query = Ww2Event::query();

        if ($request->filled('year')) {
            $query->whereYear('date', (int) $request->input('year'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('side')) {
            $query->where('side', $request->input('side'));
        }

        if ($request->filled('importance_min')) {
            $query->where('importance', '>=', (int) $request->input('importance_min'));
        }

        $events = $query
            ->orderBy('date')
            ->get()
            ->map(fn (Ww2Event $event) => $this->formatEvent($event, $lang));

        return response()->json([
            'data'  => $events,
            'total' => $events->count(),
            'lang'  => $lang,
        ]);
    }

    /**
     * GET /api/events/{id}
     *
     * Query parameters:
     *   lang  string  "en" | "id"  (default: "en")
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $event = Ww2Event::where('event_id', $id)->firstOrFail();
        $lang  = $this->resolveLang($request);

        return response()->json([
            'data' => $this->formatEvent($event, $lang),
            'lang' => $lang,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────

    /** Resolve and validate the `lang` query param. Defaults to "en". */
    private function resolveLang(Request $request): string
    {
        $lang = strtolower((string) $request->input('lang', 'en'));
        return in_array($lang, ['en', 'id'], true) ? $lang : 'en';
    }

    /**
     * Serialize one event, returning localised strings for the given lang.
     *
     * `title` and `description` are stored as { "en": "...", "id": "..." }.
     * `metadata.casualty_estimate` follows the same pattern.
     *
     * @param  string  $lang  "en" | "id"
     * @return array<string, mixed>
     */
    private function formatEvent(Ww2Event $event, string $lang): array
    {
        $metadata = $event->metadata;

        if (is_array($metadata) && isset($metadata['casualty_estimate'])) {
            $ce = $metadata['casualty_estimate'];
            $metadata['casualty_estimate'] = is_array($ce)
                ? ($ce[$lang] ?? $ce['en'] ?? '')
                : $ce;
        }

        return [
            'id'          => $event->event_id,
            'title'       => $this->localise($event->title, $lang),
            'date'        => $event->date->toDateString(),
            'coordinates' => [
                'lat' => $event->lat,
                'lng' => $event->lng,
            ],
            'type'        => $event->type,
            'side'        => $event->side,
            'importance'  => $event->importance,
            'description' => $this->localise($event->description, $lang),
            'metadata'    => $metadata,
        ];
    }

    /**
     * Return the localised string from a multilingual array.
     * Falls back to "en" if the requested language is missing.
     *
     * @param  mixed   $value  Either a string or { "en": "...", "id": "..." }
     * @param  string  $lang
     */
    private function localise(mixed $value, string $lang): string
    {
        if (is_array($value)) {
            return $value[$lang] ?? $value['en'] ?? '';
        }

        return (string) $value;
    }
}
