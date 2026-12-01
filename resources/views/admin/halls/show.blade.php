<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $hall->name }}</h2>
                <p class="text-sm text-gray-500">
                    <span class="capitalize">{{ $hall->gender }}</span> students · Tk {{ number_format($hall->seat_rent, 2) }} per month
                    @if ($hall->provost_name) · Provost: {{ $hall->provost_name }} @endif
                </p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('admin.halls.index') }}" class="text-gray-600 hover:text-gray-900">All halls</a>
                <a href="{{ route('admin.halls.edit', $hall) }}" class="font-medium text-indigo-700 hover:underline">Edit details</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <x-stat-card label="Seats" :value="$occupancy->total_seats" :hint="$rooms->count().' rooms'" />
                <x-stat-card label="Occupied" :value="$occupancy->occupied" :hint="($occupancy->occupancy_pct ?? 0).'% full'" />
                <x-stat-card label="Vacant" :value="$occupancy->vacant" tone="green" />
                <x-stat-card label="Maintenance" :value="$occupancy->maintenance" />
            </div>

            <form method="POST" action="{{ route('admin.rooms.store', $hall) }}" class="bg-white shadow-sm sm:rounded-lg p-5">
                @csrf
                <h3 class="font-semibold text-gray-800">Add a room</h3>
                <p class="text-sm text-gray-500">Seats are created automatically: A, B, C… up to the capacity.</p>
                <div class="mt-4 flex flex-wrap items-end gap-4">
                    <div>
                        <x-input-label for="room_no" value="Room no." />
                        <x-text-input id="room_no" name="room_no" class="block mt-1 w-28" :value="old('room_no')" required placeholder="101" />
                    </div>
                    <div>
                        <x-input-label for="floor" value="Floor" />
                        <x-text-input id="floor" name="floor" type="number" min="0" max="30" class="block mt-1 w-24" :value="old('floor', 1)" required />
                    </div>
                    <div>
                        <x-input-label for="capacity" value="Seats" />
                        <x-select-input id="capacity" name="capacity" class="block mt-1 w-24">
                            @foreach (range(1, 8) as $n)
                                <option value="{{ $n }}" @selected(old('capacity', 4) == $n)>{{ $n }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <x-primary-button>Add room</x-primary-button>
                </div>
                <x-input-error :messages="$errors->get('room_no')" class="mt-2" />
                <x-input-error :messages="$errors->get('floor')" class="mt-2" />
                <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
            </form>

            @if ($rooms->isEmpty())
                <p class="text-sm text-gray-500">This hall has no rooms yet.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($rooms as $room)
                        <section class="bg-white shadow-sm sm:rounded-lg p-4">
                            <div class="flex items-baseline justify-between">
                                <h4 class="font-semibold text-gray-900">Room {{ $room->room_no }}</h4>
                                <span class="text-xs text-gray-500">
                                    Floor {{ $room->floor }} · {{ $room->seats->where('status', 'occupied')->count() }}/{{ $room->capacity }} occupied
                                </span>
                            </div>

                            <ul class="mt-3 space-y-2">
                                @foreach ($room->seats as $seat)
                                    @php($allocation = $seat->activeAllocation)
                                    <li class="rounded-md border border-gray-100 px-3 py-2 text-sm">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="font-mono font-semibold text-gray-700">{{ $seat->label }}</span>
                                                <x-badge :value="$seat->status" />
                                                @if ($allocation)
                                                    <span class="truncate text-gray-700" title="{{ $allocation->student->user->name }}">
                                                        {{ $allocation->student->user->name }}
                                                        <span class="text-gray-400">{{ $allocation->student->student_no }}</span>
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($seat->status !== 'occupied')
                                                <form method="POST" action="{{ route('admin.seats.update', $seat) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $seat->status === 'vacant' ? 'maintenance' : 'vacant' }}">
                                                    <button class="text-xs text-gray-500 hover:text-gray-900 underline">
                                                        {{ $seat->status === 'vacant' ? 'Set maintenance' : 'Set vacant' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>

                                        @if ($allocation)
                                            <details class="mt-2">
                                                <summary class="cursor-pointer text-xs text-gray-500 hover:text-gray-900">
                                                    Since {{ $allocation->start_date->format('d M Y') }} · Move out…
                                                </summary>
                                                <form method="POST" action="{{ route('admin.allocations.end', $allocation) }}" class="mt-2 flex items-end gap-2">
                                                    @csrf @method('PATCH')
                                                    <div>
                                                        <label for="end_date_{{ $allocation->id }}" class="block text-xs text-gray-500">Last day</label>
                                                        <x-text-input id="end_date_{{ $allocation->id }}" type="date" name="end_date" class="text-sm py-1"
                                                                      :value="now()->toDateString()" :min="$allocation->start_date->toDateString()" :max="now()->toDateString()" required />
                                                    </div>
                                                    <x-danger-button class="py-1.5">Move out</x-danger-button>
                                                </form>
                                            </details>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('end_date')" />
            @endif
        </div>
    </div>
</x-app-layout>
