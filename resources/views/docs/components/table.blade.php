@php
    $tableUsers = new \Illuminate\Pagination\LengthAwarePaginator(
        items: [
            ['Ada Lovelace', 'Administrator', 'success', 'Active'],
            ['Grace Hopper', 'Editor', 'warning', 'Pending'],
        ],
        total: 42,
        perPage: 2,
        currentPage: 2,
        options: ['path' => '/', 'pageName' => 'page'],
    );

    $sortColumn = in_array(request('sort'), ['name', 'qty', 'price'], true) ? request('sort') : 'name';
    $sortDirection = request('direction') === 'desc' ? 'desc' : 'asc';
    $sortedItems = collect([
        ['name' => 'Wall paint 5L', 'qty' => 2, 'price' => 450000],
        ['name' => 'Wood varnish 1L', 'qty' => 1, 'price' => 120000],
        ['name' => 'Primer 2.5L', 'qty' => 3, 'price' => 270000],
    ])->sortBy($sortColumn, descending: $sortDirection === 'desc');

    $tableOrders = [
        ['INV-1042', 'Ada Lovelace', 'success', 'Paid', 'Rp 1.250.000', [['Wall paint 5L', 2], ['Roller set', 1]]],
        ['INV-1043', 'Grace Hopper', 'warning', 'Pending', 'Rp 480.000', [['Wood varnish 1L', 4]]],
        ['INV-1044', 'Alan Turing', 'danger', 'Overdue', 'Rp 2.900.000', [['Primer 2.5L', 6], ['Masking tape', 10], ['Drop cloth', 2]]],
    ];

    $stickyProducts = collect([
        'Wall paint 5L', 'Wood varnish 1L', 'Primer 2.5L', 'Roof coating 4L', 'Anti-rust enamel 1L',
        'Exterior emulsion 20L', 'Waterproofing 4kg', 'Thinner 1L', 'Wood filler 500g', 'Floor coating 5L',
        'Masking tape 24mm', 'Roller set 9in',
    ])->map(fn (string $product, int $index): array => [
        'AV-'.(1001 + $index),
        $product,
        array_map(fn (int $month): int => (($index + 3) * 137 + $month * 89) % 900 + 100, range(1, 6)),
    ])->all();

    $tableSearch = trim((string) request('table_search', ''));
    $tablePerPage = in_array(request()->integer('table_per_page', 5), [5, 10, 25], true) ? request()->integer('table_per_page', 5) : 5;
    $tablePage = max(1, request()->integer('table_page', 1));
    $tableStockRows = collect([
        ['SO-2026-0412', 'Toko Sinar Jaya', 'Jakarta', 'success', 'Paid', 12450000, 'Deliver before noon'],
        ['SO-2026-0413', 'CV Maju Bangun', 'Bekasi', 'warning', 'Pending', 4780000, ''],
        ['SO-2026-0414', 'UD Sumber Rejeki', 'Bandung', 'danger', 'Overdue', 8900000, 'Second reminder sent'],
        ['SO-2026-0415', 'PT Graha Karya', 'Surabaya', 'success', 'Paid', 21300000, 'Project order, tower B'],
        ['SO-2026-0416', 'Toko Bangunan Abadi', 'Semarang', 'info', 'Shipped', 3150000, ''],
        ['SO-2026-0417', 'CV Cahaya Baru', 'Medan', 'warning', 'Pending', 6620000, 'Call before delivery'],
        ['SO-2026-0418', 'Toko Makmur Sentosa', 'Makassar', 'success', 'Paid', 9875000, ''],
        ['SO-2026-0419', 'UD Karya Mandiri', 'Malang', 'info', 'Shipped', 2440000, 'Partial shipment'],
    ])->filter(fn (array $row): bool => $tableSearch === '' || str_contains(strtolower($row[0].' '.$row[1].' '.$row[2]), strtolower($tableSearch)))->values();
    $tableSalesOrders = (new \Illuminate\Pagination\LengthAwarePaginator(
        items: $tableStockRows->forPage($tablePage, $tablePerPage)->values(),
        total: $tableStockRows->count(),
        perPage: $tablePerPage,
        currentPage: $tablePage,
        options: ['path' => url()->current(), 'pageName' => 'table_page'],
    ))->withQueryString();

    $selectProps = [
        ['value', 'mixed', 'null', 'Row checkbox: the value this row adds to the selection, usually the record id.'],
        ['all', 'bool', 'false', 'Renders the select-all <th> instead. A table built from headers adds it itself; with a custom head slot, put it there.'],
        ['label', 'string|null', "'Select row' / 'Select all'", 'Accessible name of the checkbox.'],
        ['disabled', 'bool', 'false', 'Row checkbox: shows it but keeps the row from being ticked.'],
    ];

    $rowProps = [
        ['details (slot)', 'slot', '—', 'Content of the hidden detail row. Without it the row is a plain row (with an empty toggle cell).'],
        ['expanded', 'bool', 'false', 'Starts the row open.'],
        ['toggle', "'start'|'end'", "'start'", 'Which end of the row the toggle button sits at. Give the table an empty heading there.'],
        ['clickable', 'bool', 'false', 'Clicking anywhere on the row toggles it too. Clicks on links, buttons and form controls inside it are ignored.'],
        ['colspan', 'int|null', 'null', 'Columns the detail cell spans. Defaults to the number of the table\'s headers (or its columns prop).'],
        ['label', 'string|null', "'Show details'", 'Accessible name of the toggle button.'],
    ];

    $props = [
        ['headers', 'array', '[]', "Column headings, in order. Use an empty string for a column without a heading (e.g. actions). An entry can also be ['label' => ..., 'sort' => ..., 'align' => ..., 'hidden' => ..., 'hideable' => ...] for a sortable or aligned column, one that starts hidden (with column-toggle), or one left out of the column menu."],
        ['sort-by', 'string|null', 'null', 'Column currently sorted by. Defaults to the ?sort= query parameter.'],
        ['sort-direction', "'asc'|'desc'|null", 'null', 'Direction of the current sort. Defaults to the ?direction= query parameter.'],
        ['sort-param', 'string', "'sort'", 'Query parameter sort links set to the column key.'],
        ['direction-param', 'string', "'direction'", 'Query parameter sort links set to asc / desc.'],
        ['livewire', 'bool|null', 'null', 'Render sort headings and page links as Livewire buttons. Detected automatically.'],
        ['paginator', 'Paginator|null', 'null', 'A paginate() / simplePaginate() result. Renders <x-avian::pagination> under the table.'],
        ['hover', 'bool', 'true', 'Highlights the row under the mouse.'],
        ['striped', 'bool', 'false', 'Alternating row backgrounds.'],
        ['size', "'sm'|null", 'null', 'Compact rows for dense data.'],
        ['empty', 'string|false|slot|null', 'null', 'Title of the empty state shown when the body slot is empty. false disables it; a named slot replaces it.'],
        ['empty-text', 'string|null', 'null', 'Extra line under the empty-state title.'],
        ['empty-icon', 'string', "'fas fa-inbox'", 'Icon of the empty state.'],
        ['columns', 'int|null', 'null', 'colspan of the empty row. Defaults to the number of headers — set it when you use the head slot.'],
        ['sticky-header', 'bool', 'false', 'Freezes the header row(s) at the top while the rows scroll under them.'],
        ['sticky-footer', 'bool', 'false', 'Freezes the foot slot at the bottom, e.g. a totals row.'],
        ['sticky-columns', 'int', '0', 'Freezes this many columns on the left while the table scrolls sideways.'],
        ['sticky-columns-end', 'int', '0', 'Freezes this many columns on the right, e.g. row actions.'],
        ['max-height', 'string|int|null', 'null', "Height the table scrolls in. An int is pixels; any CSS length works. Defaults to '70vh' with a sticky header or footer."],
        ['search', 'bool|string', 'false', 'Adds a search box above the table. true uses ?search=; a string names the query parameter. It submits a GET form that keeps the other query parameters and starts again from page 1.'],
        ['search-model', 'string|null', 'null', 'Livewire property the search box binds to (wire:model.live, debounced 300 ms) instead of the GET form. Shows the box on its own.'],
        ['search-placeholder', 'string|null', "'Search'", 'Placeholder and accessible name of the search box.'],
        ['per-page', 'array|null', 'null', 'Page sizes for a "Per page" picker, e.g. [10, 25, 50]. The current size is read from the paginator. Picking one submits the GET form.'],
        ['per-page-param', 'string', "'per_page'", 'Query parameter the page-size picker sets.'],
        ['per-page-model', 'string|null', 'null', 'Livewire property the page-size picker binds to (wire:model.live) instead of the GET form.'],
        ['selectable', 'bool', 'false', 'Adds a checkbox column (put <x-avian::table.select> in each row) and a bar with the bulk slot while rows are chosen. Alpine\'s selected holds the chosen values.'],
        ['selection-name', 'string', "'selected'", 'Name the row checkboxes submit as (selected[]), so a form around the table posts the chosen ids.'],
        ['selection-model', 'string|null', 'null', 'Livewire property bound to the chosen values. The row checkboxes then submit nothing.'],
        ['column-toggle', 'bool', 'false', 'Adds a "Columns" menu to show and hide columns, remembered in the browser.'],
        ['column-storage', 'string|null', 'null', 'localStorage key the hidden columns are kept under. Defaults to one built from the page path and the column labels.'],
        ['head (slot)', 'slot', '—', 'Replaces the generated header row with your own <tr>(s).'],
        ['foot (slot)', 'slot', '—', 'Rows for a <tfoot>, e.g. totals.'],
        ['toolbar (slot)', 'slot', '—', 'Your own controls (filters, an export button) at the end of the toolbar row above the table.'],
        ['bulk (slot)', 'slot', '—', 'Actions in the bar that shows while rows are selected, next to the count and a "Clear selection" button. Alpine\'s selected is in scope.'],
    ];

    $livewireSorting = [
        [
            'title' => '1. Keep the sort in component properties',
            'text' => "Inside a Livewire component, sortable headings render as buttons that call sortBy('<column>') instead of links, so nothing goes into the URL. Add a sortBy() method that flips the direction when the same column is clicked again. The column name comes from the browser, so check it against an allowlist.",
            'code' => <<<'PHP'
                use Livewire\Component;
                use Livewire\WithPagination;
                use Livewire\WithoutUrlPagination;

                class UsersTable extends Component
                {
                    use WithPagination, WithoutUrlPagination;

                    public string $sort = 'name';
                    public string $direction = 'asc';

                    public function sortBy(string $column): void
                    {
                        if (! in_array($column, ['name', 'email', 'created_at'], true)) {
                            return;
                        }

                        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
                        $this->sort = $column;
                        $this->resetPage();
                    }
                }
                PHP,
        ],
        [
            'title' => '2. Apply the sort to the query',
            'text' => 'The table only draws the sort state. Your query does the ordering.',
            'code' => <<<'PHP'
                public function render()
                {
                    return view('livewire.users-table', [
                        'users' => User::orderBy($this->sort, $this->direction)->paginate(15),
                    ]);
                }
                PHP,
        ],
        [
            'title' => '3. Pass the state to the table',
            'text' => 'Always pass sort-by and sort-direction. Otherwise the headings look for ?sort= in the URL, which is empty during a Livewire update, and no column shows as sorted.',
            'code' => <<<'BLADE'
                {{-- resources/views/livewire/users-table.blade.php --}}
                <div>
                    <x-avian::table
                        :headers="[
                            ['label' => 'Name', 'sort' => 'name'],
                            ['label' => 'Email', 'sort' => 'email'],
                            ['label' => 'Joined', 'sort' => 'created_at', 'align' => 'right'],
                        ]"
                        :sort-by="$sort"
                        :sort-direction="$direction"
                        :paginator="$users"
                    >
                        @foreach ($users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td class="aui-table-align-right">{{ $user->created_at->toDateString() }}</td>
                            </tr>
                        @endforeach
                    </x-avian::table>
                </div>
                BLADE,
        ],
        [
            'title' => 'Optional: keep the sort in the URL',
            'text' => 'Add the #[Url] attribute if a reload or a shared link should keep the sort. The headings stay Livewire buttons either way.',
            'code' => <<<'PHP'
                use Livewire\Attributes\Url;

                #[Url]
                public string $sort = 'name';

                #[Url]
                public string $direction = 'asc';
                PHP,
        ],
    ];

    $examples = [
        [
            'title' => 'Basic table from a query',
            'text' => 'You write the <tr> rows yourself, so each cell can contain anything: badges, avatars, dropdowns.',
            'code' => <<<'BLADE'
                {{-- Controller: $users = User::latest()->paginate(15); --}}

                <x-avian::table :headers="['Name', 'Email', 'Status']" :paginator="$users">
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td><x-avian::badge variant="success" dot>{{ $user->status }}</x-avian::badge></td>
                        </tr>
                    @endforeach
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Row actions',
            'text' => 'Give the actions column an empty heading and align it right with .aui-table-align-right (.aui-table-align-center also exists).',
            'code' => <<<'BLADE'
                <x-avian::table :headers="['Name', '']">
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td class="aui-table-align-right">
                                <x-avian::dropdown align="right" size="sm" label="Actions">
                                    <x-avian::dropdown.item :href="route('users.edit', $user)" icon="fas fa-pen">Edit</x-avian::dropdown.item>
                                </x-avian::dropdown>
                            </td>
                        </tr>
                    @endforeach
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Sortable columns',
            'text' => 'Give a header a sort key and it becomes a link that sets ?sort= and ?direction=, flipping the direction on the next click. Apply the sort to your query yourself, allowing only known columns.',
            'code' => <<<'BLADE'
                {{-- Controller:
                    $sort = in_array($request->query('sort'), ['name', 'created_at'], true) ? $request->query('sort') : 'name';
                    $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';
                    $users = User::orderBy($sort, $direction)->paginate(15)->withQueryString();
                --}}

                <x-avian::table
                    :headers="[
                        ['label' => 'Name', 'sort' => 'name'],
                        ['label' => 'Joined', 'sort' => 'created_at', 'align' => 'right'],
                    ]"
                    :paginator="$users"
                >
                    ...
                </x-avian::table>

                {{-- In a head slot --}}
                <x-slot:head>
                    <tr>
                        <x-avian::table.heading sort="name">Name</x-avian::table.heading>
                        <x-avian::table.heading align="right">Total</x-avian::table.heading>
                    </tr>
                </x-slot:head>

                {{-- Using Livewire? See "Sorting with Livewire" below. --}}
                BLADE,
        ],
        [
            'title' => 'Empty state',
            'text' => 'When the loop renders no rows, the table shows an empty state across all columns automatically. Customise it with empty / empty-text / empty-icon, or pass a named slot.',
            'code' => <<<'BLADE'
                <x-avian::table
                    :headers="['Name', 'Email']"
                    empty="No users found"
                    empty-text="Try a different search."
                    empty-icon="fas fa-user-slash"
                >
                    @foreach ($users as $user) ... @endforeach
                </x-avian::table>

                {{-- Full control over the empty row --}}
                <x-avian::table :headers="['Name', 'Email']">
                    <x-slot:empty>
                        <x-avian::empty title="No users yet">
                            <x-avian::button :href="route('users.create')">Invite someone</x-avian::button>
                        </x-avian::empty>
                    </x-slot:empty>
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Custom header and totals footer',
            'code' => <<<'BLADE'
                <x-avian::table :columns="3" striped size="sm">
                    <x-slot:head>
                        <tr>
                            <th>Item</th>
                            <th class="aui-table-align-right">Qty</th>
                            <th class="aui-table-align-right">Total</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($order->lines as $line) ... @endforeach

                    <x-slot:foot>
                        <tr>
                            <th colspan="2">Grand total</th>
                            <th class="aui-table-align-right">{{ number_format($order->total) }}</th>
                        </tr>
                    </x-slot:foot>
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Expandable rows',
            'text' => 'Swap <tr> for <x-avian::table.row> and put the hidden content in a details slot. The row adds its own toggle cell, so give the table an empty heading for it.',
            'code' => <<<'BLADE'
                <x-avian::table :headers="['', 'Invoice', 'Customer', 'Total']">
                    @foreach ($invoices as $invoice)
                        <x-avian::table.row wire:key="invoice-{{ $invoice->id }}" clickable>
                            <td>{{ $invoice->number }}</td>
                            <td>{{ $invoice->customer->name }}</td>
                            <td class="aui-table-align-right">{{ $invoice->total }}</td>

                            <x-slot:details>
                                <ul>
                                    @foreach ($invoice->lines as $line)
                                        <li>{{ $line->quantity }} × {{ $line->name }}</li>
                                    @endforeach
                                </ul>
                            </x-slot:details>
                        </x-avian::table.row>
                    @endforeach
                </x-avian::table>

                {{-- Toggle on the right instead, and open by default --}}
                <x-avian::table :headers="['Invoice', 'Customer', '']">
                    <x-avian::table.row toggle="end" expanded>...</x-avian::table.row>
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Frozen header, footer and columns',
            'text' => 'sticky-header and sticky-footer pin the head and foot while the rows scroll inside max-height (70vh unless you set one). sticky-columns pins the first columns, and sticky-columns-end the last ones, while the table scrolls sideways. Grouped headings with colspan / rowspan freeze along with their columns.',
            'code' => <<<'BLADE'
                <x-avian::table
                    :headers="['Code', 'Product', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Total', '']"
                    sticky-header
                    sticky-footer
                    sticky-columns="2"
                    sticky-columns-end="1"
                    max-height="420px"
                >
                    @foreach ($products as $product)
                        <tr>...</tr>
                    @endforeach

                    <x-slot:foot>
                        <tr>...</tr>
                    </x-slot:foot>
                </x-avian::table>

                {{-- Two header rows: the first two columns span both rows --}}
                <x-avian::table :columns="6" sticky-header sticky-columns="2">
                    <x-slot:head>
                        <tr>
                            <th rowspan="2">Code</th>
                            <th rowspan="2">Product</th>
                            <th colspan="2" class="aui-table-align-center">Q1</th>
                            <th colspan="2" class="aui-table-align-center">Q2</th>
                        </tr>
                        <tr>
                            <th>Jan</th><th>Feb</th><th>Apr</th><th>May</th>
                        </tr>
                    </x-slot:head>
                    ...
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Data table: search, page size and column toggle',
            'text' => 'search and per-page submit a GET form, so apply them in the query and keep them in the page links with withQueryString(). The form starts again from page 1 and keeps the other query parameters, such as the sort.',
            'code' => <<<'BLADE'
                {{-- Controller:
                    $orders = Order::query()
                        ->when($request->input('search'), fn ($query, $search) => $query->where('number', 'like', "%{$search}%"))
                        ->latest()
                        ->paginate($request->integer('per_page', 10))
                        ->withQueryString();
                --}}

                <x-avian::table
                    :headers="[
                        ['label' => 'Order', 'sort' => 'number', 'hideable' => false],
                        'Customer',
                        'City',
                        ['label' => 'Total', 'align' => 'right'],
                        ['label' => 'Notes', 'hidden' => true],
                    ]"
                    :paginator="$orders"
                    search
                    search-placeholder="Search orders"
                    :per-page="[10, 25, 50]"
                    column-toggle
                >
                    <x-slot:toolbar>
                        <x-avian::button size="sm" variant="light" icon="fas fa-file-export" :href="route('orders.export', request()->query())">Export</x-avian::button>
                    </x-slot:toolbar>

                    @foreach ($orders as $order)
                        <tr>...</tr>
                    @endforeach
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Bulk delete with a form',
            'text' => 'Row checkboxes are named selected[] (change it with selection-name), so a form around the table posts the chosen ids. A submit button in the bulk slot picks the endpoint with formaction.',
            'code' => <<<'BLADE'
                <form method="POST">
                    @csrf
                    @method('DELETE')

                    <x-avian::table :headers="['Order', 'Customer', 'Total']" :paginator="$orders" selectable>
                        <x-slot:bulk>
                            <x-avian::button size="sm" variant="danger" type="submit" formaction="{{ route('orders.bulk-destroy') }}">Delete</x-avian::button>
                        </x-slot:bulk>

                        @foreach ($orders as $order)
                            <tr>
                                <x-avian::table.select :value="$order->id" :label="'Select '.$order->number" />
                                <td>{{ $order->number }}</td>
                                <td>{{ $order->customer->name }}</td>
                                <td class="aui-table-align-right">{{ number_format($order->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </x-avian::table>
                </form>

                // Controller
                $ids = $request->validate([
                    'selected' => ['required', 'array'],
                    'selected.*' => ['integer'],
                ])['selected'];

                Order::whereKey($ids)->delete();
                BLADE,
        ],
        [
            'title' => 'Custom head with a select-all cell',
            'code' => <<<'BLADE'
                <x-avian::table :columns="3" selectable>
                    <x-slot:head>
                        <tr>
                            <x-avian::table.select all />
                            <th>Order</th>
                            <th>Customer</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($orders as $order)
                        <tr>
                            <x-avian::table.select :value="$order->id" :disabled="$order->is_locked" />
                            <td>{{ $order->number }}</td>
                            <td>{{ $order->customer->name }}</td>
                        </tr>
                    @endforeach
                </x-avian::table>
                BLADE,
        ],
        [
            'title' => 'Data table with Livewire',
            'text' => 'search-model and per-page-model bind the toolbar to properties and selection-model binds the chosen ids. In the bulk slot, Alpine\'s selected holds them too. Reset the page when the search changes.',
            'code' => <<<'BLADE'
                use Livewire\WithPagination;

                use WithPagination;

                public string $search = '';
                public int $perPage = 10;
                public array $selected = [];

                public function updatedSearch(): void
                {
                    $this->resetPage();
                }

                public function archive(array $ids): void
                {
                    Order::whereKey($ids)->update(['archived_at' => now()]);
                    $this->selected = [];
                }

                public function render()
                {
                    return view('livewire.orders-table', [
                        'orders' => Order::where('number', 'like', "%{$this->search}%")->latest()->paginate($this->perPage),
                    ]);
                }

                {{-- resources/views/livewire/orders-table.blade.php --}}
                <div>
                    <x-avian::table
                        :headers="['Order', 'Customer', 'Total']"
                        :paginator="$orders"
                        search-model="search"
                        per-page-model="perPage"
                        :per-page="[10, 25, 50]"
                        selectable
                        selection-model="selected"
                        column-toggle
                    >
                        <x-slot:bulk>
                            <x-avian::button size="sm" variant="light" icon="fas fa-box-archive" x-on:click="$wire.archive(selected)">Archive</x-avian::button>
                        </x-slot:bulk>

                        @foreach ($orders as $order)
                            <tr wire:key="order-{{ $order->id }}">
                                <x-avian::table.select :value="$order->id" />
                                <td>{{ $order->number }}</td>
                                <td>{{ $order->customer->name }}</td>
                                <td class="aui-table-align-right">{{ number_format($order->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </x-avian::table>
                </div>
                BLADE,
        ],
        [
            'title' => 'Inside a card',
            'code' => <<<'BLADE'
                <x-avian::card title="Users" :padded="false">
                    <x-avian::table :headers="['Name', 'Email']" :paginator="$users">...</x-avian::table>
                </x-avian::card>
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Table', 'subtitle' => 'Data rows with pagination and an empty state'])
<p class="aui-showcase-lead">
    A styled <code>&lt;table&gt;</code> that scrolls horizontally on small screens, draws its own header
    from a list of column names, renders pagination when you hand it a paginator and shows an empty
    state when there are no rows. Add <code>search</code>, <code>per-page</code>, <code>selectable</code> and
    <code>column-toggle</code> to turn it into a data table with a toolbar, row selection and bulk actions.
</p>

<div class="aui-showcase-demo">
    <div class="aui-stack" style="gap: 20px">
        <x-avian::card :padded="false">
            <x-avian::table
                :headers="[
                    ['label' => 'Order', 'hideable' => false],
                    'Customer',
                    'City',
                    'Status',
                    ['label' => 'Total', 'align' => 'right'],
                    ['label' => 'Notes', 'hidden' => true],
                ]"
                :paginator="$tableSalesOrders"
                search="table_search"
                search-placeholder="Search orders, customers or cities"
                :per-page="[5, 10, 25]"
                per-page-param="table_per_page"
                selectable
                selection-name="table_selected"
                column-toggle
                column-storage="avian-ui-docs:table-orders"
                empty="No orders match your search"
            >
                <x-slot:toolbar>
                    <x-avian::button size="sm" variant="light" icon="fas fa-file-export" x-on:click="AvianUI.toast('Export started.', 'info')">Export</x-avian::button>
                </x-slot:toolbar>

                <x-slot:bulk>
                    <x-avian::button size="sm" variant="light" icon="fas fa-box-archive" x-on:click="AvianUI.toast(selected.length + (selected.length === 1 ? ' order' : ' orders') + ' archived: ' + selected.join(', '), 'success'); selected = []">Archive</x-avian::button>
                </x-slot:bulk>

                @foreach ($tableSalesOrders as [$number, $customer, $city, $variant, $status, $total, $notes])
                    <tr>
                        <x-avian::table.select :value="$number" :label="'Select '.$number" />
                        <td><strong>{{ $number }}</strong></td>
                        <td>{{ $customer }}</td>
                        <td>{{ $city }}</td>
                        <td><x-avian::badge :variant="$variant" dot>{{ $status }}</x-avian::badge></td>
                        <td class="aui-table-align-right">Rp {{ number_format($total, 0, ',', '.') }}</td>
                        <td>{{ $notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </x-avian::table>
        </x-avian::card>
        <x-avian::card :padded="false">
            <x-avian::table :headers="['Name', 'Role', 'Status', '']" :paginator="$tableUsers">
                @foreach ($tableUsers as [$name, $role, $variant, $status])
                    <tr>
                        <td>
                            <div class="aui-row">
                                <x-avian::avatar :name="$name" size="sm" />
                                {{ $name }}
                            </div>
                        </td>
                        <td>{{ $role }}</td>
                        <td><x-avian::badge :variant="$variant" dot>{{ $status }}</x-avian::badge></td>
                        <td class="aui-table-align-right">
                            <x-avian::dropdown align="right" size="sm" label="Actions">
                                <x-avian::dropdown.item icon="fas fa-pen">Edit</x-avian::dropdown.item>
                                <div class="aui-dropdown-divider"></div>
                                <x-avian::dropdown.item icon="fas fa-trash" danger>Delete</x-avian::dropdown.item>
                            </x-avian::dropdown>
                        </td>
                    </tr>
                @endforeach
            </x-avian::table>
        </x-avian::card>

        <x-avian::card :padded="false">
            <x-avian::table
                :headers="[
                    ['label' => 'Item', 'sort' => 'name'],
                    ['label' => 'Qty', 'sort' => 'qty', 'align' => 'right'],
                    ['label' => 'Price', 'sort' => 'price', 'align' => 'right'],
                ]"
                :sort-by="$sortColumn"
                :sort-direction="$sortDirection"
                striped
                size="sm"
            >
                @foreach ($sortedItems as $item)
                    <tr>
                        <td>{{ $item['name'] }}</td>
                        <td class="aui-table-align-right">{{ $item['qty'] }}</td>
                        <td class="aui-table-align-right">Rp {{ number_format($item['price'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-avian::table>
        </x-avian::card>

        <x-avian::card :padded="false">
            <x-avian::table :headers="['', 'Invoice', 'Customer', 'Status', ['label' => 'Total', 'align' => 'right']]" striped>
                @foreach ($tableOrders as [$invoice, $customer, $variant, $status, $total, $lines])
                    <x-avian::table.row :expanded="$loop->first" clickable>
                        <td><strong>{{ $invoice }}</strong></td>
                        <td>{{ $customer }}</td>
                        <td><x-avian::badge :variant="$variant" dot>{{ $status }}</x-avian::badge></td>
                        <td class="aui-table-align-right">{{ $total }}</td>

                        <x-slot:details>
                            <div class="aui-stack" style="gap: 6px">
                                @foreach ($lines as [$item, $qty])
                                    <div class="aui-row aui-row-between">
                                        <span>{{ $item }}</span>
                                        <span class="aui-hint">× {{ $qty }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </x-slot:details>
                    </x-avian::table.row>
                @endforeach
            </x-avian::table>
        </x-avian::card>

        <x-avian::card :padded="false">
            <x-avian::table :headers="['Name', 'Email']" empty="No users found" empty-text="Try a different search." empty-icon="fas fa-user-slash" />
        </x-avian::card>

        <x-avian::card :padded="false">
            <x-avian::table :columns="10" sticky-header sticky-footer sticky-columns="2" sticky-columns-end="1" max-height="320px" size="sm" striped>
                <x-slot:head>
                    <tr>
                        <th rowspan="2">Code</th>
                        <th rowspan="2">Product</th>
                        <th colspan="3" class="aui-table-align-center">Q1</th>
                        <th colspan="3" class="aui-table-align-center">Q2</th>
                        <th rowspan="2" class="aui-table-align-right">Total</th>
                        <th rowspan="2"></th>
                    </tr>
                    <tr>
                        @foreach (['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'] as $month)
                            <th class="aui-table-align-right">{{ $month }}</th>
                        @endforeach
                    </tr>
                </x-slot:head>

                @foreach ($stickyProducts as [$code, $product, $months])
                    <tr>
                        <td style="white-space: nowrap"><strong>{{ $code }}</strong></td>
                        <td style="white-space: nowrap">{{ $product }}</td>
                        @foreach ($months as $qty)
                            <td class="aui-table-align-right">{{ number_format($qty, 0, ',', '.') }}</td>
                        @endforeach
                        <td class="aui-table-align-right"><strong>{{ number_format(array_sum($months), 0, ',', '.') }}</strong></td>
                        <td class="aui-table-align-right">
                            <x-avian::dropdown align="right" size="sm" label="Actions">
                                <x-avian::dropdown.item icon="fas fa-pen">Edit</x-avian::dropdown.item>
                            </x-avian::dropdown>
                        </td>
                    </tr>
                @endforeach

                <x-slot:foot>
                    <tr>
                        <th colspan="2">Total</th>
                        @foreach (range(0, 5) as $month)
                            <th class="aui-table-align-right">{{ number_format(array_sum(array_column(array_column($stickyProducts, 2), $month)), 0, ',', '.') }}</th>
                        @endforeach
                        <th class="aui-table-align-right">{{ number_format(array_sum(array_map('array_sum', array_column($stickyProducts, 2))), 0, ',', '.') }}</th>
                        <th></th>
                    </tr>
                </x-slot:foot>
            </x-avian::table>
        </x-avian::card>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The table sits in a <code>.aui-table-wrap</code> that scrolls sideways when the columns don't fit, so the page itself never overflows.</li>
        <li>The empty state appears whenever the body slot renders nothing — an empty <code>@@foreach</code> is enough, no <code>@@forelse</code> needed.</li>
        <li>With <code>:paginator</code>, pagination links and a "Showing X to Y of Z" summary appear under the table. They keep the current page URL, so add <code>-&gt;withQueryString()</code> to keep filters.</li>
        <li>Headers with a <code>sort</code> key become links that set <code>?sort=</code> and <code>?direction=</code>. The table only draws the state; your query does the ordering.</li>
        <li>Dropdowns inside rows are positioned so the scroll wrapper doesn't clip them.</li>
        <li><code>sticky-header</code>, <code>sticky-footer</code>, <code>sticky-columns</code> and <code>sticky-columns-end</code> freeze rows and columns with <code>position: sticky</code>. Frozen columns are measured in the browser, so they keep lining up as content changes, including after a Livewire update. On a screen too narrow to show anything next to them they let go, the right-hand ones first.</li>
        <li><code>search</code> and <code>per-page</code> add a toolbar with a search box and a page-size picker. Both submit a GET form to the current URL that keeps the other query parameters and drops the page number, so the controller reads <code>$request-&gt;input('search')</code> and <code>$request-&gt;integer('per_page')</code>. Under Livewire, <code>search-model</code> and <code>per-page-model</code> bind them to properties instead.</li>
        <li><code>selectable</code> adds a checkbox column with a select-all heading (shown as mixed when only some rows are ticked) and a bar that appears while rows are selected, with the count, the <code>bulk</code> slot and a button to clear the selection. Alpine's <code>selected</code> holds the chosen values for handlers in the slot.</li>
        <li><code>column-toggle</code> adds a Columns menu. Hidden columns are remembered in the browser under <code>column-storage</code>; a heading array can start <code>'hidden' =&gt; true</code> or stay out of the menu with <code>'hideable' =&gt; false</code>.</li>
        <li><code>&lt;x-avian::table.row&gt;</code> makes a row expandable: its <code>details</code> slot sits in a hidden row underneath that spans every column. Stripes and hover treat the pair as one row.</li>
    </ul>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Sorting with Livewire</h2>
    <p class="aui-showcase-text">
        The table switches to <code>wire:click</code> buttons on its own when it renders inside a Livewire
        component. Pass <code>:livewire="true"</code> to force it, for example from a partial that Livewire
        doesn't render. The same prop switches the pagination links to <code>gotoPage()</code> buttons.
    </p>
    @foreach ($livewireSorting as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Row props (table.row)</h2>
    <div class="aui-showcase-props">
        <x-avian::table :headers="['Prop', 'Type', 'Default', 'Description']" :hover="false">
            @foreach ($rowProps as [$prop, $type, $default, $description])
                <tr data-search-prop="{{ $prop }}">
                    <td><code>{{ $prop }}</code></td>
                    <td><code class="aui-showcase-type">{{ $type }}</code></td>
                    <td><code class="aui-showcase-type">{{ $default }}</code></td>
                    <td>{{ $description }}</td>
                </tr>
            @endforeach
        </x-avian::table>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Checkbox props (table.select)</h2>
    <div class="aui-showcase-props">
        <x-avian::table :headers="['Prop', 'Type', 'Default', 'Description']" :hover="false">
            @foreach ($selectProps as [$prop, $type, $default, $description])
                <tr data-search-prop="{{ $prop }}">
                    <td><code>{{ $prop }}</code></td>
                    <td><code class="aui-showcase-type">{{ $type }}</code></td>
                    <td><code class="aui-showcase-type">{{ $default }}</code></td>
                    <td>{{ $description }}</td>
                </tr>
            @endforeach
        </x-avian::table>
    </div>
    <p class="aui-showcase-note">
        Row checkboxes submit as <code>selected[]</code> (the table's <code>selection-name</code>). A table bound with
        <code>selection-model</code> leaves the names off and hands the ids to Livewire.
    </p>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
