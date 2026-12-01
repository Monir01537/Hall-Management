<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reports</h2>
        <nav class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm print:hidden" aria-label="Jump to report">
            @foreach ($reports as $key => $report)
                <a href="#{{ $key }}" class="text-indigo-700 hover:underline">{{ $loop->iteration }}. {{ $report['title'] }}</a>
            @endforeach
        </nav>
    </x-slot>

    @php($money = \App\Http\Controllers\Admin\ReportController::MONEY)

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @foreach ($reports as $key => $report)
                <section id="{{ $key }}" class="bg-white shadow-sm sm:rounded-lg overflow-hidden scroll-mt-4">
                    <div class="px-5 pt-5">
                        <h3 class="font-semibold text-gray-800">{{ $loop->iteration }}. {{ $report['title'] }}</h3>
                        <p class="text-sm text-gray-500">{{ $report['about'] }}</p>
                    </div>

                    @if (empty($report['rows']))
                        <p class="p-5 text-sm text-gray-500">No data yet.</p>
                    @else
                        @php($columns = array_keys((array) $report['rows'][0]))
                        <div class="overflow-x-auto">
                            <table class="mt-3 min-w-full text-sm">
                                <thead class="bg-gray-50 text-left text-gray-500">
                                    <tr>
                                        @foreach ($columns as $col)
                                            <th class="px-5 py-2 font-medium whitespace-nowrap">{{ \Illuminate\Support\Str::of($col)->replace(['_pct', '_no'], [' %', ' #'])->replace('_', ' ')->ucfirst() }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($report['rows'] as $row)
                                        {{-- WITH ROLLUP subtotal rows are labelled "All …": show them bold --}}
                                        @php($subtotal = collect((array) $row)->contains(fn ($v) => is_string($v) && str_starts_with($v, 'All ')))
                                        <tr class="{{ $subtotal ? 'bg-gray-50 font-semibold' : '' }}">
                                            @foreach ($columns as $col)
                                                @php($v = $row->$col)
                                                <td class="px-5 py-2 {{ is_numeric($v) ? 'text-right tabular-nums' : '' }}">
                                                    @if ($v === null)
                                                        <span class="text-gray-300">—</span>
                                                    @elseif (in_array($col, $money, true))
                                                        <x-money :amount="$v" />
                                                    @elseif (str_ends_with($col, '_pct'))
                                                        {{ $v }}%
                                                    @else
                                                        {{ $v }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <details class="border-t border-gray-100 px-5 py-3 print:hidden">
                        <summary class="cursor-pointer text-sm font-medium text-gray-600 hover:text-gray-900">Show SQL</summary>
                        <pre class="mt-3 overflow-x-auto rounded-md bg-gray-900 p-4 text-xs leading-relaxed text-gray-100"><code>{{ $report['sql'] }}</code></pre>
                    </details>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
