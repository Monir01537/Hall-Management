<x-app-layout>
    @php($student = $application->student)
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Application from {{ $student->user->name }}</h2>
            <a href="{{ route('admin.applications.index') }}" class="text-sm text-gray-600 hover:text-gray-900">All applications</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-5 gap-6">

            <section class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg p-5 space-y-4 text-sm">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Student</h3>
                    <x-badge :value="$application->status" />
                </div>
                <dl class="grid grid-cols-3 gap-y-2">
                    <dt class="text-gray-500">ID</dt>         <dd class="col-span-2">{{ $student->student_no }}</dd>
                    <dt class="text-gray-500">Department</dt> <dd class="col-span-2">{{ $student->department->name }}</dd>
                    <dt class="text-gray-500">Session</dt>    <dd class="col-span-2">{{ $student->session }}</dd>
                    <dt class="text-gray-500">Gender</dt>     <dd class="col-span-2 capitalize">{{ $student->gender }}</dd>
                    <dt class="text-gray-500">Phone</dt>      <dd class="col-span-2">{{ $student->phone }}</dd>
                    <dt class="text-gray-500">Guardian</dt>   <dd class="col-span-2">{{ $student->guardian_name }} · {{ $student->guardian_phone }}</dd>
                    <dt class="text-gray-500">Balance</dt>
                    <dd class="col-span-2 {{ $balance > 0 ? 'text-red-600' : 'text-gray-900' }}">
                        Tk {{ number_format(abs($balance), 2) }} {{ $balance > 0 ? 'due' : ($balance < 0 ? 'advance' : '') }}
                    </dd>
                    <dt class="text-gray-500">Seat now</dt>
                    <dd class="col-span-2">
                        @if ($student->activeAllocation)
                            @php($s = $student->activeAllocation->seat)
                            {{ $s->room->hall->name }}, room {{ $s->room->room_no }}, seat {{ $s->label }}
                        @else
                            None
                        @endif
                    </dd>
                </dl>
                <div>
                    <h4 class="text-gray-500">Applied for {{ $application->hall->name }} on {{ $application->created_at->format('d M Y') }}</h4>
                    <p class="mt-1 whitespace-pre-line text-gray-800">{{ $application->reason }}</p>
                </div>
            </section>

            <div class="lg:col-span-3 space-y-6">
                @if ($application->status === 'pending')
                    <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                        @csrf
                        <h3 class="font-semibold text-gray-800">Approve and allocate a seat</h3>

                        @if (empty($vacantSeats))
                            <p class="text-sm text-amber-700">{{ $application->hall->name }} has no vacant seat right now.</p>
                        @else
                            <div>
                                <x-input-label for="seat_id" :value="'Vacant seat in '.$application->hall->name" />
                                <x-select-input id="seat_id" name="seat_id" class="block mt-1 w-full" required>
                                    <option value="">Select a seat…</option>
                                    @foreach (collect($vacantSeats)->groupBy('floor') as $floor => $seats)
                                        <optgroup label="Floor {{ $floor }}">
                                            @foreach ($seats as $seat)
                                                <option value="{{ $seat->id }}" @selected(old('seat_id') == $seat->id)>Room {{ $seat->room_no }} · Seat {{ $seat->label }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </x-select-input>
                                <x-input-error :messages="$errors->get('seat_id')" class="mt-2" />
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="start_date" value="Moves in on" />
                                    <x-text-input id="start_date" type="date" name="start_date" class="block mt-1 w-full" :value="old('start_date', now()->toDateString())" required />
                                    <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="approve_remarks" value="Note (optional)" />
                                    <x-text-input id="approve_remarks" name="remarks" class="block mt-1 w-full" :value="old('remarks')" />
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <x-primary-button>Approve &amp; allocate</x-primary-button>
                            </div>
                        @endif
                    </form>

                    <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                        @csrf
                        <h3 class="font-semibold text-gray-800">Reject</h3>
                        <div>
                            <x-input-label for="reject_remarks" value="Reason (shown to the student)" />
                            <x-text-input id="reject_remarks" name="remarks" class="block mt-1 w-full" required />
                            <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                        </div>
                        <div class="flex justify-end">
                            <x-danger-button>Reject application</x-danger-button>
                        </div>
                    </form>
                @else
                    <section class="bg-white shadow-sm sm:rounded-lg p-5 text-sm">
                        <h3 class="font-semibold text-gray-800 capitalize">{{ $application->status }}</h3>
                        <p class="mt-1 text-gray-600">
                            By {{ $application->reviewer?->name ?? 'a deleted account' }}
                            on {{ $application->reviewed_at?->format('d M Y, h:i A') }}
                        </p>
                        @if ($application->remarks)
                            <p class="mt-2 text-gray-800">{{ $application->remarks }}</p>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
