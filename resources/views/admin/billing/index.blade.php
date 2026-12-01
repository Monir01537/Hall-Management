<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Billing</h2>
            <a href="{{ route('admin.payments.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">Record a payment →</a>
        </div>
    </x-slot>

    @php
        $bills = collect($bills);
        $lastFinished = now()->subMonthNoOverflow()->format('Y-m');
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <form method="POST" action="{{ route('admin.billing.generate') }}" class="bg-white shadow-sm sm:rounded-lg p-5">
                @csrf
                <h3 class="font-semibold text-gray-800">Generate monthly bills</h3>
                <p class="text-sm text-gray-500">
                    Runs the stored procedure <code class="text-xs">sp_generate_monthly_bills</code>: prorated seat rent + meal tokens,
                    in one transaction. Safe to run again — students already billed are skipped.
                </p>
                <div class="mt-4 flex flex-wrap items-end gap-4">
                    <div>
                        <x-input-label for="gen_month" value="Month (must have ended)" />
                        <x-text-input id="gen_month" type="month" name="month" class="block mt-1" :value="old('month', $lastFinished)" :max="$lastFinished" required />
                    </div>
                    <div>
                        <x-input-label for="hall_id" value="Hall" />
                        <x-select-input id="hall_id" name="hall_id" class="block mt-1">
                            <option value="">All halls</option>
                            @foreach ($halls as $hall)
                                <option value="{{ $hall->id }}" @selected(old('hall_id') == $hall->id)>{{ $hall->name }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <x-primary-button>Generate bills</x-primary-button>
                </div>
                <x-input-error :messages="$errors->get('month')" class="mt-2" />
            </form>

            <div class="flex flex-wrap items-end justify-between gap-4">
                <form method="GET" class="flex items-end gap-3">
                    <div>
                        <x-input-label for="month" value="Show bills for" />
                        <x-text-input id="month" type="month" name="month" class="block mt-1" :value="$month->format('Y-m')" onchange="this.form.submit()" />
                    </div>
                </form>
                <div class="grid grid-cols-3 gap-4 text-sm">
                    <x-stat-card label="Bills" :value="$bills->count()" class="!p-3" />
                    <x-stat-card label="Billed" :value="'Tk '.number_format($bills->sum('total'), 2)" class="!p-3" />
                    <x-stat-card label="Fully paid" :value="$bills->where('status', 'paid')->count()" class="!p-3" />
                </div>
            </div>

            <section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <h3 class="px-5 pt-5 font-semibold text-gray-800">{{ $month->format('F Y') }}</h3>
                @if ($bills->isEmpty())
                    <p class="p-5 text-sm text-gray-500">No bills for this month yet.</p>
                @else
                    <table class="mt-3 min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-2 font-medium">Student</th>
                                <th class="px-5 py-2 font-medium">Hall now</th>
                                <th class="px-5 py-2 font-medium text-right">Seat rent</th>
                                <th class="px-5 py-2 font-medium text-right">Meals</th>
                                <th class="px-5 py-2 font-medium text-right">Total</th>
                                <th class="px-5 py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($bills as $bill)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-2">
                                        <a href="{{ route('admin.students.show', $bill->student_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $bill->student_name }}</a>
                                        <span class="text-xs text-gray-500">{{ $bill->student_no }}</span>
                                    </td>
                                    <td class="px-5 py-2 text-gray-600">{{ $bill->hall_name ?? '—' }}</td>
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
        </div>
    </div>
</x-app-layout>
