<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Hall office dashboard</h2>
    </x-slot>

    @php
        $seatsTotal = array_sum(array_column($halls, 'total_seats'));
        $seatsOccupied = array_sum(array_column($halls, 'occupied'));
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-stat-card label="Seats occupied" :value="$seatsOccupied.' / '.$seatsTotal"
                             :hint="($seatsTotal - $seatsOccupied).' not occupied'" />
                <x-stat-card label="Outstanding dues" :value="'Tk '.number_format($dues->total, 2)"
                             :hint="$dues->students.' students owe money'" :tone="$dues->total > 0 ? 'red' : 'gray'" />
                <x-stat-card label="Pending applications" :value="$queue->pending_applications"
                             hint="Seat requests to review" :tone="$queue->pending_applications ? 'amber' : 'gray'" />
                <x-stat-card label="Open complaints" :value="$queue->open_complaints"
                             hint="Open or in progress" :tone="$queue->open_complaints ? 'amber' : 'gray'" />
            </div>

            <section class="bg-white shadow-sm sm:rounded-lg">
                <h3 class="px-5 pt-5 font-semibold text-gray-800">Occupancy by hall</h3>
                @if (empty($halls))
                    <p class="p-5 text-sm text-gray-500">No halls yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="mt-3 min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th class="px-5 py-2 font-medium">Hall</th>
                                    <th class="px-5 py-2 font-medium">For</th>
                                    <th class="px-5 py-2 font-medium text-right">Seats</th>
                                    <th class="px-5 py-2 font-medium text-right">Occupied</th>
                                    <th class="px-5 py-2 font-medium text-right">Vacant</th>
                                    <th class="px-5 py-2 font-medium text-right">Maintenance</th>
                                    <th class="px-5 py-2 font-medium w-48">Occupancy</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($halls as $hall)
                                    <tr>
                                        <td class="px-5 py-2 font-medium text-gray-900">{{ $hall->hall_name }}</td>
                                        <td class="px-5 py-2 capitalize">{{ $hall->gender }}</td>
                                        <td class="px-5 py-2 text-right tabular-nums">{{ $hall->total_seats }}</td>
                                        <td class="px-5 py-2 text-right tabular-nums">{{ $hall->occupied }}</td>
                                        <td class="px-5 py-2 text-right tabular-nums">{{ $hall->vacant }}</td>
                                        <td class="px-5 py-2 text-right tabular-nums">{{ $hall->maintenance }}</td>
                                        <td class="px-5 py-2">
                                            <div class="flex items-center gap-2">
                                                <div class="h-2 flex-1 rounded-full bg-gray-100">
                                                    <div class="h-2 rounded-full bg-indigo-500" style="width: {{ (float) $hall->occupancy_pct }}%"></div>
                                                </div>
                                                <span class="w-12 text-right tabular-nums text-gray-600">{{ $hall->occupancy_pct ?? 0 }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="bg-white shadow-sm sm:rounded-lg">
                <h3 class="px-5 pt-5 font-semibold text-gray-800">Today's meals — {{ now()->format('d M Y') }}</h3>
                @if (empty($meals))
                    <p class="p-5 text-sm text-gray-500">No meals published for today.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="mt-3 min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th class="px-5 py-2 font-medium">Hall</th>
                                    <th class="px-5 py-2 font-medium">Meal</th>
                                    <th class="px-5 py-2 font-medium text-right">Tokens booked</th>
                                    <th class="px-5 py-2 font-medium text-right">Served</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($meals as $meal)
                                    <tr>
                                        <td class="px-5 py-2 font-medium text-gray-900">{{ $meal->hall_name }}</td>
                                        <td class="px-5 py-2 capitalize">{{ $meal->meal_type }}</td>
                                        <td class="px-5 py-2 text-right tabular-nums">{{ $meal->booked }}</td>
                                        <td class="px-5 py-2 text-right tabular-nums">{{ $meal->served }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
