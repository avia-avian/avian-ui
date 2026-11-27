{{--
    A month calendar with events.

        <x-avian::calendar :events="$events" />

        $events = [
            ['title' => 'Stock take', 'start' => '2026-11-03'],
            ['title' => 'Sales visit', 'start' => '2026-11-10 09:30', 'color' => 'info', 'url' => route('visits.show', 4)],
            ['title' => 'Annual leave', 'start' => '2026-11-16', 'end' => '2026-11-20', 'color' => 'warning'],
        ];

    An event is an array or an object (an Eloquent model works) with a
    `title`, a `start` date and optionally an inclusive `end`, a `color`
    (any shared tone), a `url` and an `id`. A start with a time shows it in
    front of the title. A day with more than `max-events` collapses the rest
    behind a "+N more" button.

    The month comes from `month` ("2026-11" or a date), else the `?month=`
    query parameter, else today; the arrows link to the next and previous
    month. Under Livewire, `month-model` names a property holding "Y-m" and
    the arrows set it instead.

    Clicking an event without a `url` dispatches `aui-calendar-event` with
    `{ id, title, date }`; with `selectable`, clicking a day's number
    dispatches `aui-calendar-day` with `{ date }` ("Y-m-d"):

        <x-avian::calendar :events="$events" selectable x-on:aui-calendar-day="$wire.create($event.detail.date)" />

    Weekday and month names follow the app locale. `week-start` is 1 for
    Monday (the default) or 0 for Sunday.
--}}
@props([
    'events' => [],
    'month' => null,
    'monthParam' => 'month',
    'monthModel' => null,
    'weekStart' => 1,
    'maxEvents' => 3,
    'selectable' => false,
    'title' => null,
])

@php
    $locale = app()->getLocale();

    $parse = function (mixed $date): ?\Illuminate\Support\Carbon {
        if ($date instanceof \DateTimeInterface) {
            return \Illuminate\Support\Carbon::instance($date);
        }

        if (! is_string($date) || $date === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($date);
        } catch (\Throwable) {
            return null;
        }
    };

    $month ??= request()->query($monthParam);
    $monthDate = is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)
        ? \Illuminate\Support\Carbon::createFromFormat('!Y-m', $month)
        : $parse($month);
    $monthDate = ($monthDate ?? now())->copy()->startOfMonth()->locale($locale);

    $weekStart = (int) $weekStart === 0 ? 0 : 1;
    $gridStart = $monthDate->copy()->startOfWeek($weekStart === 0 ? \Carbon\CarbonInterface::SUNDAY : \Carbon\CarbonInterface::MONDAY);
    $gridEnd = $monthDate->copy()->endOfMonth()->endOfWeek($weekStart === 0 ? \Carbon\CarbonInterface::SATURDAY : \Carbon\CarbonInterface::SUNDAY)->startOfDay();

    // Events by day, sorted with timed ones by their start.
    $byDay = [];

    foreach ($events instanceof \Illuminate\Support\Enumerable ? $events->all() : (array) $events as $index => $event) {
        $start = $parse(data_get($event, 'start'));

        if ($start === null) {
            continue;
        }

        $end = $parse(data_get($event, 'end')) ?? $start;
        $end = $end->lt($start) ? $start : $end;
        // A bare "Y-m-d" (or `all_day`) is an all-day event; a time shows in front.
        $rawStart = data_get($event, 'start');
        $timed = ! data_get($event, 'all_day', false)
            && ! (is_string($rawStart) && strlen($rawStart) <= 10)
            && $start->format('H:i:s') !== '00:00:00';

        $item = [
            'id' => data_get($event, 'id', $index),
            'title' => (string) data_get($event, 'title', ''),
            'color' => (string) (data_get($event, 'color') ?: 'primary'),
            'url' => data_get($event, 'url'),
            'time' => $timed ? $start->format('H:i') : null,
            'sort' => $timed ? $start->format('H:i') : '00:00',
            'multi' => ! $start->isSameDay($end),
        ];

        $day = $start->copy()->startOfDay()->max($gridStart);
        $last = $end->copy()->startOfDay()->min($gridEnd);

        while ($day->lte($last)) {
            $byDay[$day->toDateString()][] = $item + ['first' => $day->isSameDay($start)];
            $day->addDay();
        }
    }

    foreach ($byDay as $date => $items) {
        usort($items, fn ($a, $b) => [! $a['multi'], $a['sort']] <=> [! $b['multi'], $b['sort']]);
        $byDay[$date] = $items;
    }

    $previous = $monthDate->copy()->subMonthNoOverflow()->format('Y-m');
    $next = $monthDate->copy()->addMonthNoOverflow()->format('Y-m');
    $current = now()->format('Y-m');

    $monthUrl = fn (string $value): string => request()->fullUrlWithQuery([$monthParam => $value]);

    $weekdays = [];

    for ($day = $gridStart->copy()->locale($locale), $i = 0; $i < 7; $i++, $day->addDay()) {
        $weekdays[] = ['short' => $day->isoFormat('ddd'), 'min' => $day->isoFormat('dd')];
    }

    $maxEvents = max(1, (int) $maxEvents);
    $heading = $title ?? $monthDate->isoFormat('MMMM YYYY');
@endphp

<div
    {{ $attributes->class(['aui-calendar']) }}
    x-data="{ expanded: null }"
>
    <div class="aui-calendar-header">
        <h2 class="aui-calendar-title">{{ $heading }}</h2>

        <div class="aui-calendar-nav">
            @foreach ([['previous', $previous, 'fas fa-chevron-left', __('avian-ui::messages.calendar_previous')], ['today', $current, null, __('avian-ui::messages.calendar_today')], ['next', $next, 'fas fa-chevron-right', __('avian-ui::messages.calendar_next')]] as [$key, $target, $icon, $text])
                @if ($monthModel)
                    <button
                        type="button"
                        @class(['aui-calendar-nav-button', 'aui-calendar-today-button' => $key === 'today'])
                        wire:click="$set('{{ $monthModel }}', '{{ $target }}')"
                        @if ($icon) aria-label="{{ $text }}" @endif
                    >
                        @if ($icon) <i class="{{ $icon }}" aria-hidden="true"></i> @else {{ $text }} @endif
                    </button>
                @else
                    <a
                        href="{{ $monthUrl($target) }}"
                        @class(['aui-calendar-nav-button', 'aui-calendar-today-button' => $key === 'today'])
                        @if ($icon) aria-label="{{ $text }}" @endif
                    >
                        @if ($icon) <i class="{{ $icon }}" aria-hidden="true"></i> @else {{ $text }} @endif
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    <div class="aui-calendar-weekdays" aria-hidden="true">
        @foreach ($weekdays as $weekday)
            <span><span class="aui-calendar-weekday-long">{{ $weekday['short'] }}</span><span class="aui-calendar-weekday-short">{{ $weekday['min'] }}</span></span>
        @endforeach
    </div>

    <ol class="aui-calendar-grid">
        @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
            @php
                $date = $day->toDateString();
                $dayEvents = $byDay[$date] ?? [];
                $outside = $day->month !== $monthDate->month;
            @endphp

            <li
                @class([
                    'aui-calendar-day',
                    'is-outside' => $outside,
                    'is-today' => $day->isToday(),
                    'is-weekend' => $day->isWeekend(),
                ])
                aria-label="{{ $day->copy()->locale($locale)->isoFormat('dddd, D MMMM YYYY') }}{{ count($dayEvents) ? ', '.trans_choice('avian-ui::messages.calendar_events', count($dayEvents), ['count' => count($dayEvents)]) : '' }}"
                @if ($day->isToday()) aria-current="date" @endif
            >
                @if ($selectable)
                    <button type="button" class="aui-calendar-date" x-on:click="$dispatch('aui-calendar-day', { date: @js($date) })">{{ $day->day }}</button>
                @else
                    <span class="aui-calendar-date">{{ $day->day }}</span>
                @endif

                @if (count($dayEvents) > 0)
                    <ul class="aui-calendar-events">
                        @foreach ($dayEvents as $index => $event)
                            <li
                                @if ($index >= $maxEvents) x-show="expanded === @js($date)" x-cloak @endif
                                @class(['aui-calendar-event-item', 'is-continued' => ! $event['first']])
                            >
                                @if (filled($event['url']))
                                    <a href="{{ $event['url'] }}" class="aui-calendar-event aui-tone-{{ $event['color'] }}" title="{{ $event['title'] }}">
                                @else
                                    <button
                                        type="button"
                                        class="aui-calendar-event aui-tone-{{ $event['color'] }}"
                                        title="{{ $event['title'] }}"
                                        x-on:click="$dispatch('aui-calendar-event', { id: @js($event['id']), title: @js($event['title']), date: @js($date) })"
                                    >
                                @endif
                                    @if ($event['time'])
                                        <span class="aui-calendar-event-time">{{ $event['time'] }}</span>
                                    @endif
                                    <span class="aui-calendar-event-title">{{ $event['title'] }}</span>
                                @if (filled($event['url']))
                                    </a>
                                @else
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if (count($dayEvents) > $maxEvents)
                        <button
                            type="button"
                            class="aui-calendar-more"
                            x-on:click="expanded = expanded === @js($date) ? null : @js($date)"
                            x-bind:aria-expanded="expanded === @js($date)"
                        >
                            <span x-show="expanded !== @js($date)">{{ __('avian-ui::messages.calendar_more', ['count' => count($dayEvents) - $maxEvents]) }}</span>
                            <span x-show="expanded === @js($date)" x-cloak>{{ __('avian-ui::messages.calendar_less') }}</span>
                        </button>
                    @endif
                @endif
            </li>
        @endfor
    </ol>
</div>
