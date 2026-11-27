@php
    $props = [
        ['name', 'string|null', 'null', 'Sortable: each item submits its value as name[] in the order shown. Under Livewire use wire:model instead.'],
        ['group', 'string|null', 'null', 'Sortable: lists sharing a group trade items, which makes a kanban board. A moved item takes its new list\'s name.'],
        ['handle', 'bool', 'false', 'Sortable: only a grip button on each item starts a drag, so the rest of the item can hold links and buttons.'],
        ['horizontal', 'bool', 'false', 'Sortable: lays the items out in a row; the left and right arrow keys move them (up and down cross to other lists of the group).'],
        ['disabled', 'bool', 'false', 'Sortable: stops dragging and greys the items out.'],
        ['empty', 'string|null', 'null', 'Sortable: text shown while the list has no items, e.g. a drop hint on an empty kanban column.'],
        ['value', 'string|int|null', 'null', 'Item: the value submitted (and reported in aui-sort) for this item, usually its id.'],
        ['label', 'string|null', 'null', 'Item: accessible name, also used in the handle\'s "Move …" label. Set it when the slot holds more than plain text.'],
    ];

    $examples = [
        [
            'title' => 'Reorder and save',
            'text' => 'The ids arrive in their new order, so the position is simply the array index.',
            'code' => <<<'BLADE'
                <form method="POST" action="{{ route('categories.reorder') }}">
                    @csrf
                    <x-avian::sortable name="order">
                        @foreach ($categories as $category)
                            <x-avian::sortable.item :value="$category->id">{{ $category->name }}</x-avian::sortable.item>
                        @endforeach
                    </x-avian::sortable>

                    <x-avian::button type="submit">Save order</x-avian::button>
                </form>

                // Controller
                foreach ($request->input('order', []) as $position => $id) {
                    Category::whereKey($id)->update(['position' => $position]);
                }
                BLADE,
        ],
        [
            'title' => 'Drag handles',
            'text' => 'With handle, only the grip starts a drag, so links and buttons inside the item work as usual.',
            'code' => <<<'BLADE'
                <x-avian::sortable name="steps" handle>
                    @foreach ($steps as $step)
                        <x-avian::sortable.item :value="$step->id" :label="$step->name">
                            <div class="aui-row aui-row-between">
                                <span>{{ $step->name }}</span>
                                <a href="{{ route('steps.edit', $step) }}">Edit</a>
                            </div>
                        </x-avian::sortable.item>
                    @endforeach
                </x-avian::sortable>
                BLADE,
        ],
        [
            'title' => 'Kanban board',
            'text' => 'Lists of one group trade items. Wrap them in .aui-kanban and .aui-kanban-column for the board layout. Every drop dispatches aui-sort from the list it landed in.',
            'code' => <<<'BLADE'
                <div class="aui-kanban">
                    @foreach (['new' => 'New', 'mixing' => 'Mixing', 'shipped' => 'Shipped'] as $status => $title)
                        <div class="aui-kanban-column">
                            <h3 class="aui-kanban-title">{{ $title }}</h3>

                            <x-avian::sortable
                                group="orders"
                                :name="$status"
                                empty="Drop orders here"
                                x-on:aui-sort="fetch('/orders/move', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                    body: JSON.stringify($event.detail),
                                })"
                            >
                                @foreach ($orders->where('status', $status) as $order)
                                    <x-avian::sortable.item :value="$order->id">{{ $order->number }}</x-avian::sortable.item>
                                @endforeach
                            </x-avian::sortable>
                        </div>
                    @endforeach
                </div>
                BLADE,
        ],
        [
            'title' => 'The aui-sort event',
            'text' => 'value is the full order of the list the item landed in; from and to are the lists\' names (or ids), equal for a move within one list.',
            'code' => <<<'BLADE'
                // $event.detail
                {
                    value: ['12', '7', '31'],   // ids of the target list, in order
                    item: '7',                  // the item that moved
                    from: 'new',                // name of the list it left
                    to: 'mixing',               // name of the list it landed in
                    fromIndex: 0,
                    toIndex: 1,
                }
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'wire:model binds the array of values. Give the items a wire:key. For a board, handle aui-sort instead and save the move.',
            'code' => <<<'BLADE'
                public array $order = [];

                public function updatedOrder(array $ids): void
                {
                    foreach ($ids as $position => $id) {
                        Category::whereKey($id)->update(['position' => $position]);
                    }
                }

                <x-avian::sortable wire:model.live="order">
                    @foreach ($categories as $category)
                        <x-avian::sortable.item :value="$category->id" wire:key="category-{{ $category->id }}">{{ $category->name }}</x-avian::sortable.item>
                    @endforeach
                </x-avian::sortable>

                {{-- Kanban --}}
                public function move(array $move): void
                {
                    Order::whereKey($move['item'])->update(['status' => $move['to']]);

                    foreach ($move['value'] as $position => $id) {
                        Order::whereKey($id)->update(['position' => $position]);
                    }
                }

                <x-avian::sortable group="orders" name="mixing" x-on:aui-sort="$wire.move($event.detail)">...</x-avian::sortable>
                BLADE,
        ],
        [
            'title' => 'Horizontal',
            'code' => <<<'BLADE'
                <x-avian::sortable name="tabs" horizontal>
                    @foreach ($tabs as $tab)
                        <x-avian::sortable.item :value="$tab->key">{{ $tab->label }}</x-avian::sortable.item>
                    @endforeach
                </x-avian::sortable>
                BLADE,
        ],
    ];

    $sortableBoard = [
        'sortable_backlog' => ['Backlog', [
            ['ORD-1051', 'Toko Sinar Jaya', 'Wall paint 5L × 24'],
            ['ORD-1052', 'CV Maju Bangun', 'Roof coating 4L × 10'],
            ['ORD-1053', 'UD Sumber Rejeki', 'Primer 2.5L × 16'],
        ]],
        'sortable_tinting' => ['Tinting', [
            ['ORD-1047', 'PT Graha Karya', 'Exterior emulsion 20L × 6'],
        ]],
        'sortable_shipped' => ['Shipped', [
            ['ORD-1041', 'Toko Bangunan Abadi', 'Wood varnish 1L × 48'],
            ['ORD-1043', 'CV Cahaya Baru', 'Anti-rust enamel 1L × 30'],
        ]],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Sortable & kanban', 'subtitle' => 'Drag items into a new order'])
<p class="aui-showcase-lead">
    A list whose items can be dragged into a new order with the mouse, a finger or the keyboard: the steps of a
    process, the categories in a menu, the stages of an order. Lists that share a <code>group</code> trade items,
    which turns a few of them into a kanban board.
</p>

<div class="aui-showcase-demo">
    <div class="aui-stack" style="gap: 24px">
        <div
            class="aui-kanban"
            x-data
            x-on:aui-sort="AvianUI.toast($event.detail.from === $event.detail.to
                ? $event.detail.item + ' reordered.'
                : $event.detail.item + ' moved to ' + $event.detail.to.replace('sortable_', '') + '.', 'success')"
        >
            @foreach ($sortableBoard as $sortableName => [$sortableTitle, $sortableOrders])
                <div class="aui-kanban-column">
                    <h3 class="aui-kanban-title">{{ $sortableTitle }}</h3>

                    <x-avian::sortable group="sortable_orders" :name="$sortableName" empty="Drop orders here">
                        @foreach ($sortableOrders as [$sortableNumber, $sortableCustomer, $sortableLine])
                            <x-avian::sortable.item :value="$sortableNumber" :label="$sortableNumber.', '.$sortableCustomer">
                                <strong>{{ $sortableNumber }}</strong>
                                <div>{{ $sortableCustomer }}</div>
                                <div class="aui-hint">{{ $sortableLine }}</div>
                            </x-avian::sortable.item>
                        @endforeach
                    </x-avian::sortable>
                </div>
            @endforeach
        </div>

        <div class="aui-form-grid">
            <x-avian::sortable name="sortable_steps" handle>
                @foreach (['Surface cleaning', 'Crack filling', 'Primer coat', 'First top coat', 'Second top coat'] as $sortableStep)
                    <x-avian::sortable.item :value="$loop->index + 1" :label="$sortableStep">
                        <div class="aui-row aui-row-between">
                            <span>{{ $sortableStep }}</span>
                            <a href="#" x-data x-on:click.prevent="AvianUI.toast(@js('Editing "'.$sortableStep.'".'), 'info')">Edit</a>
                        </div>
                    </x-avian::sortable.item>
                @endforeach
            </x-avian::sortable>

            <x-avian::sortable name="sortable_locked" disabled>
                @foreach (['Jakarta warehouse', 'Surabaya warehouse', 'Medan warehouse'] as $sortableWarehouse)
                    <x-avian::sortable.item :value="$loop->index + 1">{{ $sortableWarehouse }} (locked)</x-avian::sortable.item>
                @endforeach
            </x-avian::sortable>
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>Each item holds a hidden <code>name[]</code> input with its value, in the order shown, so a form around the list posts the ids in their new order.</li>
        <li>Lists sharing a <code>group</code> accept each other's items; a moved item takes the name of the list it lands in. Each list keeps its own <code>name</code> (or <code>wire:model</code>).</li>
        <li>Every drop dispatches a bubbling <code>aui-sort</code> event from the target list with <code>{ value, item, from, to, fromIndex, toIndex }</code>. In the demo, the board listens for it and raises a toast.</li>
        <li>From the keyboard: focus an item (or its handle), press Space to pick it up, the arrow keys to move it (left and right across lists of the same group), Space to drop it, or Escape to put it back. Each step is announced to screen readers.</li>
        <li>Without <code>handle</code> the whole item is dragged, but its own links and buttons still click as usual.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
