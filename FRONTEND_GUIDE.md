# WW2 Map – Frontend Agent Guide (Next.js)

> **Target:** AI agent or developer building the Next.js frontend for the WW2 Interactive Map project.  
> **Backend:** Laravel 11 REST API running locally via Laragon.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Backend Base URL](#2-backend-base-url)
3. [API Reference](#3-api-reference)
4. [Multilingual (i18n) Support](#4-multilingual-i18n-support)
5. [Data Types & Shapes](#5-data-types--shapes)
6. [Recommended Next.js Project Structure](#6-recommended-nextjs-project-structure)
7. [Fetching Data](#7-fetching-data)
8. [Map Integration (Leaflet / Mapbox)](#8-map-integration-leaflet--mapbox)
9. [Filtering & Query Parameters](#9-filtering--query-parameters)
10. [Language Switcher](#10-language-switcher)
11. [UI Components Checklist](#11-ui-components-checklist)
12. [Environment Variables](#12-environment-variables)
13. [CORS Notes](#13-cors-notes)

---

## 1. Project Overview

This is an **interactive World War II events map**. The frontend renders geo-located WW2 events on a map, allows the user to filter by year, view event details, and browse the timeline.

The data is **bilingual (English / Indonesian)**. All user-facing text fields (`title`, `description`, `metadata.casualty_estimate`) are returned as already-localised strings based on the `lang` query parameter.

**Tech stack (frontend):**
- Next.js 14+ (App Router)
- TypeScript
- Leaflet.js or Mapbox GL JS (map rendering)
- Tailwind CSS (styling)
- `fetch` / `axios` / `@tanstack/react-query` (data fetching)

---

## 2. Backend Base URL

| Environment | URL |
|-------------|-----|
| Local (Laragon) | `http://ww2map.test/api` or `http://localhost/ww2map/backend/public/api` |

Set this in `.env.local`:

```env
NEXT_PUBLIC_API_URL=http://ww2map.test/api
```

---

## 3. API Reference

### `GET /api/events`

Returns all WW2 events, optionally filtered.

#### Query Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `lang` | `"en"` \| `"id"` | No | Response language. Default: `"en"` |
| `year` | `integer` | No | Filter by year (e.g. `1939`, `1944`) |
| `type` | `string` | No | Filter by event type (e.g. `"invasion"`, `"land_battle"`) |
| `side` | `string` | No | Filter by side: `"axis"` or `"allied"` |
| `importance_min` | `integer` | No | Minimum importance score 1–10 |

#### Example Requests

```
GET /api/events
GET /api/events?lang=id
GET /api/events?year=1944&lang=id
GET /api/events?side=axis&importance_min=8
GET /api/events?type=invasion&lang=en
```

#### Response Shape

```json
{
  "data": [
    {
      "id": "event_001",
      "title": "Invasion of Poland",
      "date": "1939-09-01",
      "coordinates": {
        "lat": 52.233374,
        "lng": 21.071149
      },
      "type": "invasion",
      "side": "axis",
      "importance": 10,
      "description": "Germany invaded Poland from the west on September 1, 1939...",
      "metadata": {
        "commander": "Gen. Fedor von Bock (Germany), Marshal Edward Rydz-Śmigły (Poland)",
        "casualty_estimate": "~200,000 killed or wounded (both sides)"
      }
    }
  ],
  "total": 20,
  "lang": "en"
}
```

> **Note:** `title`, `description`, and `metadata.casualty_estimate` are **already resolved** to the requested language. There is no language object in the response; the API handles localisation server-side.

---

### `GET /api/events/{id}`

Returns a single event by its string ID (e.g. `event_001`).

#### Query Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|--------------|
| `lang` | `"en"` \| `"id"` | No | Response language. Default: `"en"` |

#### Example

```
GET /api/events/event_001?lang=id
```

#### Response Shape

```json
{
  "data": {
    "id": "event_001",
    "title": "Invasi Polandia",
    "date": "1939-09-01",
    "coordinates": { "lat": 52.233374, "lng": 21.071149 },
    "type": "invasion",
    "side": "axis",
    "importance": 10,
    "description": "Jerman menginvasi Polandia dari barat pada 1 September 1939...",
    "metadata": {
      "commander": "Gen. Fedor von Bock (Germany), Marshal Edward Rydz-Śmigły (Poland)",
      "casualty_estimate": "~200.000 tewas atau terluka (kedua belah pihak)"
    }
  },
  "lang": "id"
}
```

#### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | Success |
| `404` | Event not found |
| `500` | Server error |

---

## 4. Multilingual (i18n) Support

### How it works

The backend stores `title`, `description`, and `metadata.casualty_estimate` as bilingual JSON objects internally:

```json
{
  "en": "Invasion of Poland",
  "id": "Invasi Polandia"
}
```

When the API responds, it **resolves** these to the plain string matching the requested `lang`. The frontend never sees the raw language object.

### Supported languages

| Code | Language |
|------|----------|
| `en` | English (default) |
| `id` | Indonesian (Bahasa Indonesia) |

### Passing the language in requests

Append `?lang=id` to any request URL:

```
GET /api/events?lang=id
GET /api/events/event_010?lang=id
```

If the language is omitted or invalid, the API defaults to `"en"`.

### Storing the selected language client-side

Use a React Context, Zustand store, or Next.js built-in `useParams`/`useRouter` to manage the current language.

The simplest approach is a query string parameter in the URL: `/map?lang=id`.

---

## 5. Data Types & Shapes

### TypeScript Interfaces

```typescript
// types/ww2.ts

export type SupportedLang = 'en' | 'id';

export type EventSide = 'axis' | 'allied';

export type EventType =
  | 'invasion'
  | 'land_battle'
  | 'naval_battle'
  | 'air_battle'
  | 'siege'
  | 'evacuation'
  | 'airborne_operation'
  | 'nuclear_strike'
  | 'treaty'
  | string; // backend may add more

export interface EventMetadata {
  commander?: string;
  casualty_estimate?: string; // already localised by the API
  [key: string]: string | undefined;
}

export interface Coordinates {
  lat: number;
  lng: number;
}

/** Shape returned by GET /api/events and GET /api/events/{id} */
export interface Ww2Event {
  id: string;            // e.g. "event_001"
  title: string;         // pre-localised string
  date: string;          // ISO "YYYY-MM-DD"
  coordinates: Coordinates;
  type: EventType;
  side: EventSide;
  importance: number;    // 1–10 (10 = most important)
  description: string;   // pre-localised string
  metadata: EventMetadata | null;
}

export interface EventsApiResponse {
  data: Ww2Event[];
  total: number;
  lang: SupportedLang;
}

export interface EventApiResponse {
  data: Ww2Event;
  lang: SupportedLang;
}
```

### `importance` Scale

| Value | Meaning |
|-------|---------|
| 10 | War-defining event (e.g. Invasion of Poland) |
| 7–9 | Major battle or campaign |
| 4–6 | Significant engagement |
| 1–3 | Minor skirmish or tactical event |

### `side` Values

| Value | Color suggestion | Label EN | Label ID |
|-------|-----------------|----------|-----------|
| `axis` | Red (`#DC2626`) | Axis | Poros |
| `allied` | Blue (`#2563EB`) | Allied | Sekutu |

### `type` Values (dataset)

| Value | Label EN | Label ID |
|-------|----------|----------|
| `invasion` | Invasion | Invasi |
| `land_battle` | Land Battle | Pertempuran Darat |
| `naval_battle` | Naval Battle | Pertempuran Laut |
| `air_battle` | Air Battle | Pertempuran Udara |
| `siege` | Siege | Pengepungan |
| `evacuation` | Evacuation | Evakuasi |
| `airborne_operation` | Airborne Operation | Operasi Lintas Udara |
| `nuclear_strike` | Nuclear Strike | Serangan Nuklir |
| `treaty` | Treaty / Surrender | Perjanjian / Penyerahan |

---

## 6. Recommended Next.js Project Structure

```
frontend/
├── app/
│   ├── layout.tsx              # Root layout
│   ├── page.tsx                # Home – full-screen map
│   └── events/
│       └── [id]/
│           └── page.tsx        # Event detail
├── components/
│   ├── Map/
│   │   ├── MapContainer.tsx    # Leaflet map wrapper (dynamic import)
│   │   ├── EventMarker.tsx     # Individual map marker
│   │   └── MarkerPopup.tsx     # Popup shown on marker click
│   ├── Sidebar/
│   │   ├── Sidebar.tsx         # Event list / filter panel
│   │   ├── EventCard.tsx       # Single event card
│   │   └── Filters.tsx         # Year, type, side, importance filters
│   └── UI/
│       ├── Badge.tsx           # Side / type badge
│       ├── LangSwitcher.tsx    # EN ↔ ID toggle
│       └── LoadingSpinner.tsx
├── context/
│   └── LangContext.tsx         # Global language state
├── hooks/
│   ├── useEvents.ts            # Data fetching hook (list)
│   └── useEvent.ts             # Data fetching hook (single)
├── lib/
│   └── api.ts                  # API client functions
├── types/
│   └── ww2.ts                  # TypeScript interfaces (see §5)
└── .env.local
```

---

## 7. Fetching Data

### API Client (`lib/api.ts`)

```typescript
import type {
  EventsApiResponse,
  EventApiResponse,
  SupportedLang,
} from '@/types/ww2';

const BASE_URL = process.env.NEXT_PUBLIC_API_URL;

export interface EventFilters {
  lang?: SupportedLang;
  year?: number;
  type?: string;
  side?: string;
  importance_min?: number;
}

export async function fetchEvents(
  filters: EventFilters = {}
): Promise<EventsApiResponse> {
  const url = new URL(`${BASE_URL}/events`);

  if (filters.lang)           url.searchParams.set('lang',           filters.lang);
  if (filters.year)           url.searchParams.set('year',           String(filters.year));
  if (filters.type)           url.searchParams.set('type',           filters.type);
  if (filters.side)           url.searchParams.set('side',           filters.side);
  if (filters.importance_min) url.searchParams.set('importance_min', String(filters.importance_min));

  const res = await fetch(url.toString(), {
    next: { revalidate: 60 }, // ISR: revalidate every 60s
  });

  if (!res.ok) throw new Error(`Failed to fetch events: ${res.status}`);
  return res.json();
}

export async function fetchEvent(
  id: string,
  lang: SupportedLang = 'en'
): Promise<EventApiResponse> {
  const url = new URL(`${BASE_URL}/events/${id}`);
  url.searchParams.set('lang', lang);

  const res = await fetch(url.toString(), { next: { revalidate: 60 } });
  if (!res.ok) throw new Error(`Event not found: ${id}`);
  return res.json();
}
```

### Custom Hook — list (`hooks/useEvents.ts`)

```typescript
import { useQuery } from '@tanstack/react-query';
import { fetchEvents, type EventFilters } from '@/lib/api';

export function useEvents(filters: EventFilters = {}) {
  return useQuery({
    queryKey: ['events', filters],
    queryFn: () => fetchEvents(filters),
    staleTime: 1000 * 60 * 5, // 5 minutes
  });
}
```

### Custom Hook — single event (`hooks/useEvent.ts`)

```typescript
import { useQuery } from '@tanstack/react-query';
import { fetchEvent } from '@/lib/api';
import type { SupportedLang } from '@/types/ww2';

export function useEvent(id: string, lang: SupportedLang = 'en') {
  return useQuery({
    queryKey: ['event', id, lang],
    queryFn: () => fetchEvent(id, lang),
    enabled: !!id,
  });
}
```

### Usage in a Server Component (App Router)

```typescript
// app/page.tsx
import { fetchEvents } from '@/lib/api';

export default async function HomePage({
  searchParams,
}: {
  searchParams: { lang?: string };
}) {
  const lang = searchParams.lang === 'id' ? 'id' : 'en';
  const { data: events } = await fetchEvents({ lang });
  // pass events to client map component
}
```

---

## 8. Map Integration (Leaflet / Mapbox)

### Leaflet Setup (recommended for open-source)

```bash
npm install leaflet react-leaflet
npm install -D @types/leaflet
```

> **Important:** Leaflet requires a client-side render. Use `dynamic` import in Next.js:

```typescript
// components/Map/MapContainer.tsx
'use client';

import { MapContainer, TileLayer, CircleMarker, Popup } from 'react-leaflet';
import type { Ww2Event } from '@/types/ww2';
import 'leaflet/dist/leaflet.css';

const SIDE_COLORS: Record<string, string> = {
  axis:   '#DC2626',
  allied: '#2563EB',
};

interface Props {
  events: Ww2Event[];
}

export default function Ww2Map({ events }: Props) {
  return (
    <MapContainer
      center={[50, 15]}
      zoom={4}
      style={{ height: '100vh', width: '100%' }}
    >
      <TileLayer
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        attribution='&copy; OpenStreetMap contributors'
      />

      {events.map((event) => (
        <CircleMarker
          key={event.id}
          center={[event.coordinates.lat, event.coordinates.lng]}
          radius={event.importance}           // importance drives marker size
          color={SIDE_COLORS[event.side] ?? '#6B7280'}
          fillOpacity={0.7}
        >
          <Popup>
            <h3 className="font-bold">{event.title}</h3>
            <p className="text-sm text-gray-500">{event.date}</p>
            <p className="mt-1 text-sm">{event.description}</p>
            {event.metadata?.commander && (
              <p className="mt-1 text-xs">
                <strong>Commander:</strong> {event.metadata.commander}
              </p>
            )}
            {event.metadata?.casualty_estimate && (
              <p className="mt-1 text-xs">
                <strong>Casualties:</strong> {event.metadata.casualty_estimate}
              </p>
            )}
          </Popup>
        </CircleMarker>
      ))}
    </MapContainer>
  );
}
```

**Dynamic import in page (prevents SSR crash):**

```typescript
import dynamic from 'next/dynamic';

const Ww2Map = dynamic(() => import('@/components/Map/MapContainer'), {
  ssr: false,
  loading: () => <p>Loading map…</p>,
});
```

---

## 9. Filtering & Query Parameters

### Available server-side filters

| Filter | Param | Example |
|--------|-------|---------|
| Language | `lang=id` | `?lang=id` |
| Year | `year=1944` | `?year=1944` |
| Event type | `type=invasion` | `?type=naval_battle` |
| Side | `side=axis` | `?side=allied` |
| Min importance | `importance_min=8` | `?importance_min=7` |

All filters can be combined:

```
GET /api/events?lang=id&year=1944&side=allied&importance_min=8
```

### Year Range

Based on the dataset, valid years are **1939 – 1945**.

### Client-side Filtering (additional, no extra API call)

```typescript
// Filter by importance after fetching
const majorEvents = events.filter(e => e.importance >= 7);

// Sort by date
const sorted = [...events].sort((a, b) => a.date.localeCompare(b.date));
```

---

## 10. Language Switcher

### Language Context (`context/LangContext.tsx`)

```typescript
'use client';

import { createContext, useContext, useState, type ReactNode } from 'react';
import type { SupportedLang } from '@/types/ww2';

interface LangContextType {
  lang: SupportedLang;
  setLang: (lang: SupportedLang) => void;
}

const LangContext = createContext<LangContextType>({
  lang: 'en',
  setLang: () => {},
});

export function LangProvider({ children }: { children: ReactNode }) {
  const [lang, setLang] = useState<SupportedLang>('en');
  return (
    <LangContext.Provider value={{ lang, setLang }}>
      {children}
    </LangContext.Provider>
  );
}

export function useLang() {
  return useContext(LangContext);
}
```

### Language Switcher Component (`components/UI/LangSwitcher.tsx`)

```typescript
'use client';

import { useLang } from '@/context/LangContext';

export default function LangSwitcher() {
  const { lang, setLang } = useLang();

  return (
    <div className="flex gap-1 rounded-md border border-gray-300 overflow-hidden text-sm">
      {(['en', 'id'] as const).map((l) => (
        <button
          key={l}
          onClick={() => setLang(l)}
          className={`px-3 py-1 uppercase ${
            lang === l
              ? 'bg-blue-600 text-white'
              : 'bg-white text-gray-700 hover:bg-gray-100'
          }`}
        >
          {l}
        </button>
      ))}
    </div>
  );
}
```

### Integrating the context with React Query

Wrap your root layout with `LangProvider` and pass `lang` into the `useEvents` hook:

```typescript
// app/layout.tsx
import { LangProvider } from '@/context/LangContext';

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body>
        <LangProvider>{children}</LangProvider>
      </body>
    </html>
  );
}
```

```typescript
// Usage in map page component
import { useLang } from '@/context/LangContext';
import { useEvents } from '@/hooks/useEvents';

function MapPage() {
  const { lang } = useLang();
  const { data, isLoading } = useEvents({ lang });

  // React Query re-fetches automatically when lang changes
}
```

---

## 11. UI Components Checklist

| Component | Description | Priority |
|-----------|-------------|----------|
| `Ww2Map` | Full-screen Leaflet map with event markers | High |
| `YearFilter` | Button group or range slider for year selection | High |
| `LangSwitcher` | EN ↔ ID toggle button | High |
| `EventCard` | Card showing title, date, type badge, importance | High |
| `MarkerPopup` | Popup on marker click: title, date, description, metadata | High |
| `SideBadge` | Colored badge: Axis / Poros — Allied / Sekutu | Medium |
| `TypeBadge` | Badge for event type with localised label | Medium |
| `ImportanceMeter` | Visual 1–10 scale (stars or bar) | Medium |
| `EventList` | Scrollable sidebar list of all events | Medium |
| `LoadingState` | Spinner or skeleton while fetching | Medium |
| `ErrorState` | User-friendly error message | Medium |
| `Timeline` | Horizontal or vertical timeline of events | Low |

---

## 12. Environment Variables

Create `.env.local` in the Next.js project root:

```env
# Backend API base URL (no trailing slash)
NEXT_PUBLIC_API_URL=http://ww2map.test/api

# Default language: "en" or "id"
NEXT_PUBLIC_DEFAULT_LANG=en
```

For production, update `NEXT_PUBLIC_API_URL` to the deployed backend URL.

---

## 13. CORS Notes

The Laravel backend must allow requests from the Next.js dev server (`http://localhost:3000`).

If you encounter CORS errors, ensure the backend has this in `config/cors.php`:

```php
'allowed_origins' => ['http://localhost:3000'],
// or for all origins during development:
'allowed_origins' => ['*'],
```

And that the `HandleCors` middleware is active (it is by default in Laravel 11).

---

## Quick Start Checklist for the Agent

- [ ] Create Next.js app: `npx create-next-app@latest frontend --typescript --tailwind --app`
- [ ] Install dependencies: `npm install leaflet react-leaflet @tanstack/react-query`
- [ ] Install dev types: `npm install -D @types/leaflet`
- [ ] Create `.env.local` with `NEXT_PUBLIC_API_URL`
- [ ] Create `types/ww2.ts` with the interfaces from §5
- [ ] Create `lib/api.ts` with `fetchEvents()` and `fetchEvent()`
- [ ] Create `hooks/useEvents.ts` and `hooks/useEvent.ts`
- [ ] Create `context/LangContext.tsx` with `useLang()` hook
- [ ] Build `MapContainer.tsx` with dynamic import
- [ ] Build `LangSwitcher.tsx` and wrap layout with `LangProvider`
- [ ] Build `YearFilter.tsx`
- [ ] Verify CORS on backend is open for `localhost:3000`
- [ ] Test: `GET /api/events?lang=id` returns Indonesian text
- [ ] Test: `GET /api/events/event_001?lang=id` returns single event in Indonesian
- [ ] Test: markers appear on map with correct side colours

---

## Backend Migration / Seed Commands

When setting up or re-seeding the database after the bilingual update:

```bash
php artisan migrate
php artisan db:seed --class=Ww2EventSeeder
```

Or to wipe and reseed from scratch:

```bash
php artisan migrate:fresh --seed
```

---

*Last updated: 2026-02-27 | Backend: Laravel 11 | Frontend target: Next.js 14+ | Languages: EN, ID*

---

## 1. Project Overview

This is an **interactive World War II events map**. The frontend renders geo-located WW2 events on a map, allows the user to filter by year, view event details, and browse the timeline.

**Tech stack (frontend):**
- Next.js 14+ (App Router)
- TypeScript
- Leaflet.js or Mapbox GL JS (map rendering)
- Tailwind CSS (styling)
- `fetch` / `axios` / `@tanstack/react-query` (data fetching)

---

## 2. Backend Base URL

| Environment | URL |
|-------------|-----|
| Local (Laragon) | `http://ww2map.test/api` or `http://localhost/ww2map/backend/public/api` |

Set this in `.env.local`:

```env
NEXT_PUBLIC_API_URL=http://ww2map.test/api
```

---

## 3. API Reference

### `GET /api/events`

Returns all WW2 events, optionally filtered by year.

#### Query Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `year` | `integer` | No | Filter events by a specific year (e.g. `1939`, `1944`) |

#### Example Requests

```
GET /api/events
GET /api/events?year=1944
```

#### Response Shape

```json
{
  "data": [
    {
      "id": "event_001",
      "title": "Invasion of Poland",
      "date": "1939-09-01",
      "coordinates": {
        "lat": 52.233374,
        "lng": 21.071149
      },
      "type": "invasion",
      "side": "axis",
      "importance": 10,
      "description": "Germany invaded Poland from the west...",
      "metadata": {
        "commander": "Gen. Fedor von Bock / Marshal Edward Rydz-Śmigły",
        "casualty_estimate": "~200,000 killed or wounded (both sides)"
      }
    }
  ],
  "total": 42
}
```

#### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | Success |
| `500` | Server error |

---

## 4. Data Types & Shapes

### TypeScript Interfaces

```typescript
// types/ww2.ts

export type EventSide = 'axis' | 'allies' | 'neutral';

export type EventType =
  | 'invasion'
  | 'battle'
  | 'bombing'
  | 'surrender'
  | 'liberation'
  | 'naval'
  | 'air'
  | string; // backend may have additional types

export interface EventMetadata {
  commander?: string;
  casualty_estimate?: string;
  [key: string]: string | undefined; // metadata is flexible
}

export interface Coordinates {
  lat: number;
  lng: number;
}

export interface Ww2Event {
  id: string;            // e.g. "event_001"
  title: string;
  date: string;          // ISO format "YYYY-MM-DD"
  coordinates: Coordinates;
  type: EventType;
  side: EventSide;
  importance: number;    // integer 1–10 (10 = most important)
  description: string;
  metadata: EventMetadata | null;
}

export interface EventsApiResponse {
  data: Ww2Event[];
  total: number;
}
```

### `importance` Scale

| Value | Meaning |
|-------|---------|
| 10 | War-defining event (e.g. Invasion of Poland) |
| 7–9 | Major battle or campaign |
| 4–6 | Significant engagement |
| 1–3 | Minor skirmish or tactical event |

### `side` Values

| Value | Color suggestion |
|-------|-----------------|
| `axis` | Red (`#DC2626`) |
| `allies` | Blue (`#2563EB`) |
| `neutral` | Gray (`#6B7280`) |

### `type` Values (known)

`invasion`, `battle`, `bombing`, `surrender`, `liberation`, `naval`, `air`

---

## 5. Recommended Next.js Project Structure

```
frontend/
├── app/
│   ├── layout.tsx           # Root layout
│   ├── page.tsx             # Home – full-screen map
│   └── events/
│       └── [id]/
│           └── page.tsx     # Event detail (optional)
├── components/
│   ├── Map/
│   │   ├── MapContainer.tsx # Leaflet map wrapper (dynamic import)
│   │   ├── EventMarker.tsx  # Individual map marker
│   │   └── MarkerPopup.tsx  # Popup shown on marker click
│   ├── Sidebar/
│   │   ├── Sidebar.tsx      # Event list / filter panel
│   │   ├── EventCard.tsx    # Single event card in list
│   │   └── YearFilter.tsx   # Year slider or select
│   └── UI/
│       ├── Badge.tsx        # Side / type badge
│       └── LoadingSpinner.tsx
├── hooks/
│   └── useEvents.ts         # Data fetching hook
├── lib/
│   └── api.ts               # API client functions
├── types/
│   └── ww2.ts               # TypeScript interfaces (see §4)
└── .env.local
```

---

## 6. Fetching Data

### API Client (`lib/api.ts`)

```typescript
import type { EventsApiResponse } from '@/types/ww2';

const BASE_URL = process.env.NEXT_PUBLIC_API_URL;

export async function fetchEvents(year?: number): Promise<EventsApiResponse> {
  const url = new URL(`${BASE_URL}/events`);
  if (year) url.searchParams.set('year', String(year));

  const res = await fetch(url.toString(), {
    next: { revalidate: 60 }, // ISR: revalidate every 60s (optional)
  });

  if (!res.ok) {
    throw new Error(`Failed to fetch events: ${res.status}`);
  }

  return res.json();
}
```

### Custom Hook with React Query (`hooks/useEvents.ts`)

```typescript
import { useQuery } from '@tanstack/react-query';
import { fetchEvents } from '@/lib/api';

export function useEvents(year?: number) {
  return useQuery({
    queryKey: ['events', year],
    queryFn: () => fetchEvents(year),
    staleTime: 1000 * 60 * 5, // 5 minutes
  });
}
```

### Usage in a Server Component (App Router)

```typescript
// app/page.tsx
import { fetchEvents } from '@/lib/api';

export default async function HomePage() {
  const { data: events, total } = await fetchEvents();
  // pass events to client map component
}
```

---

## 7. Map Integration (Leaflet / Mapbox)

### Leaflet Setup (recommended for open-source)

```bash
npm install leaflet react-leaflet
npm install -D @types/leaflet
```

> **Important:** Leaflet requires a client-side render. Use `dynamic` import in Next.js:

```typescript
// components/Map/MapContainer.tsx
'use client';

import { MapContainer, TileLayer, CircleMarker, Popup } from 'react-leaflet';
import type { Ww2Event } from '@/types/ww2';
import 'leaflet/dist/leaflet.css';

const SIDE_COLORS: Record<string, string> = {
  axis: '#DC2626',
  allies: '#2563EB',
  neutral: '#6B7280',
};

interface Props {
  events: Ww2Event[];
}

export default function Ww2Map({ events }: Props) {
  return (
    <MapContainer
      center={[50, 15]}
      zoom={4}
      style={{ height: '100vh', width: '100%' }}
    >
      <TileLayer
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        attribution='© OpenStreetMap contributors'
      />

      {events.map((event) => (
        <CircleMarker
          key={event.id}
          center={[event.coordinates.lat, event.coordinates.lng]}
          radius={event.importance}          // importance drives marker size
          color={SIDE_COLORS[event.side] ?? '#6B7280'}
          fillOpacity={0.7}
        >
          <Popup>
            <h3 className="font-bold">{event.title}</h3>
            <p className="text-sm text-gray-500">{event.date}</p>
            <p className="mt-1 text-sm">{event.description}</p>
            {event.metadata?.commander && (
              <p className="mt-1 text-xs">
                <strong>Commander:</strong> {event.metadata.commander}
              </p>
            )}
          </Popup>
        </CircleMarker>
      ))}
    </MapContainer>
  );
}
```

**Dynamic import in page (prevents SSR crash):**

```typescript
import dynamic from 'next/dynamic';

const Ww2Map = dynamic(() => import('@/components/Map/MapContainer'), {
  ssr: false,
  loading: () => <p>Loading map…</p>,
});
```

---

## 8. Filtering & Query Parameters

The only server-side filter currently supported is **year**.

### Year Range

Based on the dataset, valid years are **1939 – 1945**.

### Year Filter Component Example

```typescript
'use client';

interface Props {
  value: number | undefined;
  onChange: (year: number | undefined) => void;
}

const YEARS = [undefined, 1939, 1940, 1941, 1942, 1943, 1944, 1945];

export default function YearFilter({ value, onChange }: Props) {
  return (
    <div className="flex gap-2 flex-wrap">
      {YEARS.map((y) => (
        <button
          key={y ?? 'all'}
          onClick={() => onChange(y)}
          className={`px-3 py-1 rounded text-sm ${
            value === y
              ? 'bg-blue-600 text-white'
              : 'bg-gray-200 text-gray-800 hover:bg-gray-300'
          }`}
        >
          {y ?? 'All'}
        </button>
      ))}
    </div>
  );
}
```

### Client-side Filtering (additional, no extra API call)

You can also filter in the browser after fetching all events:

```typescript
// Filter by side
const axisEvents = events.filter(e => e.side === 'axis');

// Filter by type
const battles = events.filter(e => e.type === 'battle');

// Filter by importance (show only major events)
const majorEvents = events.filter(e => e.importance >= 7);

// Sort by date
const sorted = [...events].sort((a, b) => a.date.localeCompare(b.date));
```

---

## 9. UI Components Checklist

| Component | Description | Priority |
|-----------|-------------|----------|
| `Ww2Map` | Full-screen Leaflet map with event markers | High |
| `YearFilter` | Button group or range slider for year selection | High |
| `EventCard` | Card showing title, date, type badge, importance | High |
| `MarkerPopup` | Popup on marker click: title, date, description, metadata | High |
| `SideBadge` | Colored badge: Axis / Allies / Neutral | Medium |
| `TypeBadge` | Badge for event type: Battle, Invasion, etc. | Medium |
| `ImportanceMeter` | Visual 1–10 scale (stars or bar) | Medium |
| `EventList` | Scrollable sidebar list of all events | Medium |
| `LoadingState` | Spinner or skeleton while fetching | Medium |
| `ErrorState` | User-friendly error message | Medium |
| `Timeline` | Horizontal or vertical timeline of events | Low |

---

## 10. Environment Variables

Create `.env.local` in the Next.js project root:

```env
# Backend API base URL (no trailing slash)
NEXT_PUBLIC_API_URL=http://ww2map.test/api
```

For production, update to the deployed backend URL.

---

## 11. CORS Notes

The Laravel backend must allow requests from the Next.js dev server (`http://localhost:3000`).

If you encounter CORS errors, ensure the backend has this in `config/cors.php`:

```php
'allowed_origins' => ['http://localhost:3000'],
// or for all origins during development:
'allowed_origins' => ['*'],
```

And that the `HandleCors` middleware is active (it is by default in Laravel 11).

---

## Quick Start Checklist for the Agent

- [ ] Create Next.js app: `npx create-next-app@latest frontend --typescript --tailwind --app`
- [ ] Install dependencies: `npm install leaflet react-leaflet @tanstack/react-query`
- [ ] Install dev types: `npm install -D @types/leaflet`
- [ ] Create `.env.local` with `NEXT_PUBLIC_API_URL`
- [ ] Create `types/ww2.ts` with the interfaces from §4
- [ ] Create `lib/api.ts` with `fetchEvents()`
- [ ] Create `hooks/useEvents.ts`
- [ ] Build `MapContainer.tsx` with dynamic import
- [ ] Build `YearFilter.tsx`
- [ ] Verify CORS on backend is open for `localhost:3000`
- [ ] Test: `GET /api/events` returns data, markers appear on map

---

*Last updated: 2026-02-26 | Backend: Laravel 11 | Frontend target: Next.js 14+*
