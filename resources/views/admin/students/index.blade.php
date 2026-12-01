<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Students</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <x-input-label for="q" value="Search name or ID" />
                    <x-text-input id="q" name="q" class="block mt-1 w-64" :value="$q" />
                </div>
                <div>
                    <x-input-label for="filter" value="Show" />
                    <x-select-input id="filter" name="filter" class="block mt-1">
                        <option value="all" @selected($filter === 'all')>All students</option>
                        <option value="residents" @selected($filter === 'residents')>Residents only</option>
                        <option value="dues" @selected($filter === 'dues')>With dues</option>
                    </x-select-input>
                </div>
                <x-secondary-button type="submit">Search</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                @if ($students->isEmpty())
                    <p class="p-6 text-sm text-gray-500">No students found.</p>
                @else
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-3 font-medium">Student</th>
                                <th class="px-5 py-3 font-medium">Dept</th>
                                <th class="px-5 py-3 font-medium">Seat</th>
                                <th class="px-5 py-3 font-medium text-right">Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($students as $s)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-2">
                                        <a href="{{ route('admin.students.show', $s->student_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $s->student_name }}</a>
                                        <span class="text-xs text-gray-500">{{ $s->student_no }}</span>
                                    </td>
                                    <td class="px-5 py-2">{{ $s->department }}</td>
                                    <td class="px-5 py-2 text-gray-600">
                                        {{ $s->hall_name ? "{$s->hall_name} · {$s->room_no}-{$s->seat_label}" : '—' }}
                                    </td>
                                    <td class="px-5 py-2 text-right {{ $s->due > 0 ? 'text-red-600 font-medium' : 'text-gray-500' }}">
                                        <x-money :amount="max($s->due, 0)" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
            {{ $students->links() }}
        </div>
    </div>
</x-app-layout>
