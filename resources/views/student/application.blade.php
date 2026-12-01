<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Seat application</h2>
    </x-slot>

    @php($pending = $student->applications->firstWhere('status', 'pending'))

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($student->activeAllocation)
                @php($seat = $student->activeAllocation->seat)
                <section class="bg-white shadow-sm sm:rounded-lg p-5 text-sm">
                    <h3 class="font-semibold text-gray-800">You have a seat</h3>
                    <p class="mt-1 text-gray-700">{{ $seat->room->hall->name }}, room {{ $seat->room->room_no }}, seat {{ $seat->label }}
                        — since {{ $student->activeAllocation->start_date->format('d M Y') }}.</p>
                </section>
            @elseif ($pending)
                <section class="bg-white shadow-sm sm:rounded-lg p-5 text-sm">
                    <h3 class="font-semibold text-gray-800">Your application is being reviewed</h3>
                    <p class="mt-1 text-gray-700">Sent to {{ $pending->hall->name }} on {{ $pending->created_at->format('d M Y') }}. You will see the decision here.</p>
                </section>
            @else
                <form method="POST" action="{{ route('student.application.store') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Apply for a seat</h3>

                    @if (empty($halls))
                        <p class="text-sm text-gray-500">There is no {{ $student->gender }} hall yet.</p>
                    @else
                        <div>
                            <x-input-label for="hall_id" value="Hall" />
                            <x-select-input id="hall_id" name="hall_id" class="block mt-1 w-full" required>
                                <option value="">Select a hall…</option>
                                @foreach ($halls as $hall)
                                    <option value="{{ $hall->id }}" @selected(old('hall_id') == $hall->id)>
                                        {{ $hall->name }} — Tk {{ number_format($hall->seat_rent) }}/month — {{ $hall->vacant }} {{ Str::plural('seat', $hall->vacant) }} free
                                    </option>
                                @endforeach
                            </x-select-input>
                            <x-input-error :messages="$errors->get('hall_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="reason" value="Why do you need a seat?" />
                            <textarea id="reason" name="reason" rows="4" required maxlength="1000"
                                      class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                      placeholder="e.g. My home is far from campus…">{{ old('reason') }}</textarea>
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        </div>
                        <div class="flex justify-end">
                            <x-primary-button>Send application</x-primary-button>
                        </div>
                    @endif
                </form>
            @endif

            @if ($student->applications->isNotEmpty())
                <section class="bg-white shadow-sm sm:rounded-lg">
                    <h3 class="px-5 pt-5 font-semibold text-gray-800">My applications</h3>
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @foreach ($student->applications as $application)
                            <li class="px-5 py-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-900">{{ $application->hall->name }}
                                        <span class="text-gray-500">· {{ $application->created_at->format('d M Y') }}</span></span>
                                    <x-badge :value="$application->status" />
                                </div>
                                @if ($application->remarks)
                                    <p class="mt-1 text-gray-600">Hall office: {{ $application->remarks }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
