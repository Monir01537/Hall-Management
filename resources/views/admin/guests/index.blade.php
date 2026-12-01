<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Guest register</h2>
    </x-slot>

    @php($fmt = fn ($t) => \Illuminate\Support\Carbon::parse($t)->format('d M, h:i A'))

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">

            <form method="POST" action="{{ route('admin.guests.store') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4 self-start">
                @csrf
                <div>
                    <h3 class="font-semibold text-gray-800">Check a guest in</h3>
                    <p class="text-sm text-gray-500">At most 2 guests per resident at a time.</p>
                </div>
                <div>
                    <x-input-label for="student_no" value="Host (resident's student ID)" />
                    <x-text-input id="student_no" name="student_no" list="residents" class="block mt-1 w-full" :value="old('student_no')" required autocomplete="off" />
                    <datalist id="residents">
                        @foreach ($residents as $r)
                            <option value="{{ $r->student_no }}">{{ $r->student_name }} — {{ $r->hall_name }} {{ $r->room_no }}</option>
                        @endforeach
                    </datalist>
                    <x-input-error :messages="$errors->get('student_no')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="guest_name" value="Guest name" />
                    <x-text-input id="guest_name" name="guest_name" class="block mt-1 w-full" :value="old('guest_name')" required />
                    <x-input-error :messages="$errors->get('guest_name')" class="mt-2" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="relation" value="Relation" />
                        <x-text-input id="relation" name="relation" class="block mt-1 w-full" :value="old('relation')" required placeholder="Father" />
                    </div>
                    <div>
                        <x-input-label for="phone" value="Phone" />
                        <x-text-input id="phone" name="phone" type="tel" class="block mt-1 w-full" :value="old('phone')" required />
                    </div>
                </div>
                <div>
                    <x-input-label for="nid" value="NID (optional)" />
                    <x-text-input id="nid" name="nid" class="block mt-1 w-full" :value="old('nid')" />
                </div>
                <div class="flex justify-end">
                    <x-primary-button>Check in</x-primary-button>
                </div>
            </form>

            <div class="lg:col-span-2 space-y-6">
                <section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <h3 class="px-5 pt-5 font-semibold text-gray-800">Inside now <span class="text-gray-500 font-normal">({{ count($inside) }})</span></h3>
                    @if (empty($inside))
                        <p class="p-5 text-sm text-gray-500">No guests inside.</p>
                    @else
                        <table class="mt-3 min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th class="px-5 py-2 font-medium">Guest</th>
                                    <th class="px-5 py-2 font-medium">Host</th>
                                    <th class="px-5 py-2 font-medium">Since</th>
                                    <th class="px-5 py-2"><span class="sr-only">Check out</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($inside as $g)
                                    <tr>
                                        <td class="px-5 py-2"><span class="font-medium text-gray-900">{{ $g->guest_name }}</span>
                                            <span class="text-xs text-gray-500">{{ $g->relation }} · {{ $g->phone }}</span></td>
                                        <td class="px-5 py-2">{{ $g->host_name }} <span class="text-xs text-gray-500">{{ $g->hall_name }} {{ $g->room_no }}</span></td>
                                        <td class="px-5 py-2 whitespace-nowrap text-gray-600">{{ $fmt($g->check_in) }}</td>
                                        <td class="px-5 py-2 text-right">
                                            <form method="POST" action="{{ route('admin.guests.checkout', $g->id) }}">
                                                @csrf @method('PATCH')
                                                <x-secondary-button type="submit">Check out</x-secondary-button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>

                <section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <h3 class="px-5 pt-5 font-semibold text-gray-800">Recent visits</h3>
                    @if (empty($recent))
                        <p class="p-5 text-sm text-gray-500">No finished visits yet.</p>
                    @else
                        <table class="mt-3 min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th class="px-5 py-2 font-medium">Guest</th>
                                    <th class="px-5 py-2 font-medium">Host</th>
                                    <th class="px-5 py-2 font-medium">In</th>
                                    <th class="px-5 py-2 font-medium">Out</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($recent as $g)
                                    <tr>
                                        <td class="px-5 py-2">{{ $g->guest_name }} <span class="text-xs text-gray-500">{{ $g->relation }}</span></td>
                                        <td class="px-5 py-2">{{ $g->host_name }}</td>
                                        <td class="px-5 py-2 whitespace-nowrap text-gray-600">{{ $fmt($g->check_in) }}</td>
                                        <td class="px-5 py-2 whitespace-nowrap text-gray-600">{{ $fmt($g->check_out) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
