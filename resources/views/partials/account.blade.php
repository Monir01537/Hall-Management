{{-- Bills + running-balance ledger. Needs $bills and $ledger (Student::account()). --}}
<section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
    <h3 class="px-5 pt-5 font-semibold text-gray-800">Monthly bills</h3>
    @if (empty($bills))
        <p class="p-5 text-sm text-gray-500">No bills yet.</p>
    @else
        <table class="mt-3 min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-500">
                <tr>
                    <th class="px-5 py-2 font-medium">Month</th>
                    <th class="px-5 py-2 font-medium text-right">Seat rent</th>
                    <th class="px-5 py-2 font-medium text-right">Meals</th>
                    <th class="px-5 py-2 font-medium text-right">Total</th>
                    <th class="px-5 py-2 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($bills as $bill)
                    <tr>
                        <td class="px-5 py-2">{{ \Illuminate\Support\Carbon::parse($bill->bill_month)->format('F Y') }}</td>
                        <td class="px-5 py-2 text-right"><x-money :amount="$bill->seat_rent" /></td>
                        <td class="px-5 py-2 text-right"><x-money :amount="$bill->meal_charge" /></td>
                        <td class="px-5 py-2 text-right font-medium"><x-money :amount="$bill->total" /></td>
                        <td class="px-5 py-2"><x-badge :value="$bill->status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
    <h3 class="px-5 pt-5 font-semibold text-gray-800">Ledger</h3>
    <p class="px-5 text-xs text-gray-500">Debit = billed, credit = paid. Balance after each entry; positive means due.</p>
    @if (empty($ledger))
        <p class="p-5 text-sm text-gray-500">No entries yet.</p>
    @else
        <table class="mt-3 min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-500">
                <tr>
                    <th class="px-5 py-2 font-medium">Date</th>
                    <th class="px-5 py-2 font-medium">Description</th>
                    <th class="px-5 py-2 font-medium text-right">Debit</th>
                    <th class="px-5 py-2 font-medium text-right">Credit</th>
                    <th class="px-5 py-2 font-medium text-right">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($ledger as $entry)
                    <tr>
                        <td class="px-5 py-2 whitespace-nowrap text-gray-600">{{ \Illuminate\Support\Carbon::parse($entry->entry_date)->format('d M Y') }}</td>
                        <td class="px-5 py-2">{{ $entry->description }}</td>
                        <td class="px-5 py-2 text-right">@if ($entry->debit > 0)<x-money :amount="$entry->debit" />@endif</td>
                        <td class="px-5 py-2 text-right text-emerald-700">@if ($entry->credit > 0)<x-money :amount="$entry->credit" />@endif</td>
                        <td class="px-5 py-2 text-right font-medium {{ $entry->balance > 0 ? 'text-red-600' : 'text-gray-900' }}"><x-money :amount="$entry->balance" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
