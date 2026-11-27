@php
    $props = [
        ['events', 'iterable', '[]', 'Events: arrays or objects (an Eloquent collection works) with a title, a start date and optionally an inclusive end, a color, a url and an id.'],
        ['month', 'string|DateTimeInterface|null', 'null', 'Month to show, as "2026-11" or any date in it. Falls back to the ?month= query parameter, then to the current month.'],
        ['month-param', 'string', "'month'", 'Query parameter read for the month and set by the previous / today / next links.'],
        ['month-model', 'string|null', 'null', 'Livewire property holding the month as "Y-m". The arrows become buttons that set it instead of links.'],
        ['week-start', 'int', '1', 'First day of the week: 1 for Monday, 0 for Sunday.'],
        ['max-events', 'int', '3', 'Events shown per day before the rest collapse behind a "+N more" button.'],
        ['selectable', 'bool', 'false', 'Turns each day number into a button that dispatches aui-calendar-day with { date } ("Y-m-d").'],
        ['title', 'string|null', 'null', 'Heading above the grid. Defaults to the month and year in the app locale, e.g. "November 2026".'],
    ];

    $examples = [
        [
            'title' => 'Events from a query',
            'text' => 'Load only the visible month (plus the overflow days around it) and hand the models over as they are: the calendar reads title, start, end, color, url and id from each one.',
            'code' => <<<'BLADE'
                {{-- Controller:
                    $month = Carbon::parse($request->query('month', now()->format('Y-m')).'-01');
                    $from = $month->copy()->startOfWeek();
                    $to = $month->copy()->endOfMonth()->endOfWeek();

                    $events = Schedule::query()
                        ->where('start', '<=', $to)
                        ->where(fn ($query) => $query->where('end', '>=', $from)->orWhereNull('end')->where('start', '>=', $from))
                        ->get();
                --}}

                <x-avian::calendar :events="$events" />
                BLADE,
        ],
        [
            'title' => 'Event shapes',
            'text' => 'A bare date is an all-day event; a start with a time shows the time in front of the title. An end makes it span several days. An event with a url is a link.',
            'code' => <<<'BLADE'
                <x-avian::calendar :events="[
                    ['title' => 'Stock take', 'start' => '2026-11-03'],
                    ['title' => 'Sales visit, Surabaya', 'start' => '2026-11-10 09:30', 'color' => 'info', 'url' => route('visits.show', 4)],
                    ['title' => 'Annual leave', 'start' => '2026-11-16', 'end' => '2026-11-20', 'color' => 'warning'],
                    ['title' => 'Delivery to Bandung', 'start' => '2026-11-24 13:00', 'color' => 'success', 'id' => 812],
                ]" />
                BLADE,
        ],
        [
            'title' => 'Mapping your own columns',
            'code' => <<<'BLADE'
                <x-avian::calendar :events="$deliveries->map(fn ($delivery) => [
                    'id' => $delivery->id,
                    'title' => $delivery->customer->name,
                    'start' => $delivery->scheduled_at,
                    'color' => $delivery->is_late ? 'danger' : 'primary',
                    'url' => route('deliveries.show', $delivery),
                ])" />
                BLADE,
        ],
        [
            'title' => 'Clicking days and events',
            'text' => 'With selectable, a day number dispatches aui-calendar-day. An event without a url dispatches aui-calendar-event with its id, title and the clicked date.',
            'code' => <<<'BLADE'
                <x-avian::calendar
                    :events="$events"
                    selectable
                    x-on:aui-calendar-day="window.location = '/schedules/create?date=' + $event.detail.date"
                    x-on:aui-calendar-event="window.location = '/schedules/' + $event.detail.id"
                />
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'month-model keeps the month in a property, so the arrows update the component instead of reloading the page. Re-query the events for the new month in render().',
            'code' => <<<'BLADE'
                public string $month;

                public function mount(): void
                {
                    $this->month = now()->format('Y-m');
                }

                public function create(string $date): void
                {
                    $this->redirectRoute('schedules.create', ['date' => $date]);
                }

                <x-avian::calendar
                    :events="$events"
                    :month="$month"
                    month-model="month"
                    selectable
                    x-on:aui-calendar-day="$wire.create($event.detail.date)"
                    x-on:aui-calendar-event="$wire.edit($event.detail.id)"
                />
                BLADE,
        ],
        [
            'title' => 'Sunday first, more per day',
            'code' => <<<'BLADE'
                <x-avian::calendar :events="$events" :week-start="0" :max-events="5" title="Warehouse schedule" />
                BLADE,
        ],
    ];

    $calendarMonth = now()->startOfMonth();
    $calendarDay = fn (int $day, ?string $time = null): string => $calendarMonth->copy()->addDays($day - 1)->format('Y-m-d').($time ? ' '.$time : '');

    $calendarEvents = [
        ['title' => 'Monthly stock take', 'start' => $calendarDay(2), 'color' => 'neutral'],
        ['title' => 'Sales visit, Toko Bangunan Jaya', 'start' => $calendarDay(4, '09:30'), 'color' => 'info', 'url' => '#'],
        ['title' => 'Jakarta Build Expo', 'start' => $calendarDay(6), 'end' => $calendarDay(8), 'color' => 'purple'],
        ['title' => 'Delivery to Bandung', 'start' => $calendarDay(10, '13:00'), 'color' => 'success', 'id' => 'delivery-812'],
        ['title' => 'Supplier pigment audit', 'start' => $calendarDay(12, '10:00'), 'color' => 'warning'],
        ['title' => 'Annual leave: R. Santoso', 'start' => $calendarDay(14), 'end' => $calendarDay(18), 'color' => 'orange'],
        ['title' => 'Dealer training, Semarang', 'start' => $calendarDay(16, '08:00'), 'color' => 'teal', 'url' => '#'],
        ['title' => 'Price list review', 'start' => $calendarDay(20, '09:00'), 'color' => 'primary'],
        ['title' => 'Truck service', 'start' => $calendarDay(20, '11:00'), 'color' => 'neutral'],
        ['title' => 'Delivery to Surabaya', 'start' => $calendarDay(20, '13:30'), 'color' => 'success'],
        ['title' => 'Colour-mixing demo', 'start' => $calendarDay(20, '15:00'), 'color' => 'pink'],
        ['title' => 'Overdue invoice follow-up', 'start' => $calendarDay(20, '16:30'), 'color' => 'danger'],
        ['title' => 'Month-end closing', 'start' => $calendarMonth->copy()->endOfMonth()->format('Y-m-d'), 'color' => 'dark'],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Calendar', 'subtitle' => 'A month of events at a glance'])
<p class="aui-showcase-lead">
    A month grid for schedules: deliveries, sales visits, leave, stock takes. Hand it a list of events and it
    lays them out by day, spans multi-day events across the week, and collapses busy days behind a
    "+N more" button. Use a datepicker instead when someone only needs to pick a date.
</p>

<div class="aui-showcase-demo">
    <x-avian::calendar
        :events="$calendarEvents"
        month-param="calendar_month"
        selectable
        x-on:aui-calendar-day="AvianUI.toast('New schedule on ' + $event.detail.date + '.', 'info')"
        x-on:aui-calendar-event="AvianUI.toast({ title: $event.detail.title, message: 'Opened on ' + $event.detail.date + '.', variant: 'success' })"
    />
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The month comes from <code>month</code>, else the <code>?month=</code> query parameter, else today. The previous, today and next controls are plain links that change that parameter and keep the rest of the query string.</li>
        <li>A start without a time (or with <code>all_day</code> set) is an all-day event; a start with a time shows it in front of the title, and timed events on the same day are ordered by it. Multi-day events come first.</li>
        <li>An event with a <code>url</code> renders as a link. Without one it is a button that dispatches <code>aui-calendar-event</code> with <code>{ id, title, date }</code>; the id falls back to the event's index.</li>
        <li>With <code>selectable</code>, clicking a day number dispatches <code>aui-calendar-day</code> with <code>{ date }</code> as "Y-m-d". In the demo, both events raise a toast.</li>
        <li>Weekday and month names follow the app locale, and each day carries an accessible label with its full date and number of events. Today is marked with <code>aria-current="date"</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
