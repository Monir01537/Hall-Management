<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Halls</h2>
            <a href="{{ route('admin.halls.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">
                Add hall
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                @if (empty($halls))
                    <p class="p-6 text-sm text-gray-500">No halls yet. Add the first one.</p>
                @else
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-3 font-medium">Hall</th>
                                <th class="px-5 py-3 font-medium">For</th>
                                <th class="px-5 py-3 font-medium text-right">Rent / month</th>
                                <th class="px-5 py-3 font-medium text-right">Rooms</th>
                                <th class="px-5 py-3 font-medium text-right">Seats</th>
                                <th class="px-5 py-3 font-medium text-right">Occupied</th>
                                <th class="px-5 py-3 font-medium text-right">Vacant</th>
                                <th class="px-5 py-3 font-medium text-right">Occupancy</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($halls as $hall)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3">
                                        <a href="{{ route('admin.halls.show', $hall->id) }}" class="font-medium text-indigo-700 hover:underline">{{ $hall->name }}</a>
                                        @if ($hall->provost_name)
                                            <p class="text-xs text-gray-500">Provost: {{ $hall->provost_name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 capitalize">{{ $hall->gender }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">Tk {{ number_format($hall->seat_rent, 2) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $hall->rooms }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $hall->total_seats }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $hall->occupied }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $hall->vacant }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $hall->occupancy_pct ?? 0 }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
