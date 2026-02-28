<?php

namespace Database\Seeders;

use App\Models\Ww2Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class Ww2EventSeeder extends Seeder
{
    public function run(): void
    {
        // ww2_events_extended.json is the canonical multilingual source.
        // ww2_events.json uses the old flat-string format; we normalise it
        // so that every record stored in the DB has the same shape:
        //   title:       { "en": "...", "id": "..." }
        //   description: { "en": "...", "id": "..." }
        //   metadata.casualty_estimate: { "en": "...", "id": "..." }
        $sources = [
            'ww2_events.json',            // old flat format (event_001–020)
            'ww2_events_extended.json',   // multilingual format (event_001–020)
            'ww2_events_additional.json', // additional events (event_021–080)
        ];

        $events = [];
        foreach ($sources as $file) {
            $path = base_path($file);
            if (! file_exists($path)) {
                continue;
            }
            $decoded = json_decode(file_get_contents($path), true);
            if (is_array($decoded)) {
                $events = array_merge($events, $decoded);
            }
        }

        foreach ($events as $event) {
            Ww2Event::updateOrCreate(
                ['event_id' => $event['id']],
                [
                    'title'       => $this->multilingual($event['title']),
                    'date'        => $event['date'],
                    'lat'         => $event['coordinates']['lat'],
                    'lng'         => $event['coordinates']['lng'],
                    'type'        => $event['type'],
                    'side'        => $event['side'],
                    'importance'  => $event['importance'],
                    'description' => $this->multilingual($event['description']),
                    'metadata'    => $this->normaliseMetadata($event['metadata'] ?? null),
                ]
            );
        }
    }

    /**
     * If a value is already an array (multilingual object) return it as-is;
     * if it is a plain string, wrap it as { "en": ..., "id": ... }.
     *
     * @param  mixed  $value
     * @return array<string, string>
     */
    private function multilingual(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        $text = (string) $value;
        return ['en' => $text, 'id' => $text];
    }

    /**
     * Normalise metadata so that `casualty_estimate` is always a
     * multilingual object, even when coming from the old flat JSON.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, mixed>|null
     */
    private function normaliseMetadata(?array $metadata): ?array
    {
        if ($metadata === null) {
            return null;
        }

        if (isset($metadata['casualty_estimate'])) {
            $metadata['casualty_estimate'] = $this->multilingual($metadata['casualty_estimate']);
        }

        return $metadata;
    }
}
