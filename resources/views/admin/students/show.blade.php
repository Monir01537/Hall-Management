<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $student->user->name }}</h2>
                <p class="text-sm text-gray-500">{{ $student->student_no }} · {{ $student->department->name }} · Session {{ $student->session }}</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('admin.students.index') }}" class="text-gray-600 hover:text-gray-900">All students</a>
                <a href="{{ route('admin.payments.index', ['student_no' => $student->student_no]) }}" class="font-medium text-indigo-700 hover:underline">Record payment</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <section class="bg-white shadow-sm sm:rounded-lg p-5 text-sm">
                    <h3 class="font-semibold text-gray-800">Profile</h3>
                    <dl class="mt-3 grid grid-cols-3 gap-y-2">
                        <dt class="text-gray-500">Email</dt>    <dd class="col-span-2 break-all">{{ $student->user->email }}</dd>
                        <dt class="text-gray-500">Phone</dt>    <dd class="col-span-2">{{ $student->phone }}</dd>
                        <dt class="text-gray-500">Gender</dt>   <dd class="col-span-2 capitalize">{{ $student->gender }}</dd>
                        <dt class="text-gray-500">Guardian</dt> <dd class="col-span-2">{{ $student->guardian_name }} · {{ $student->guardian_phone }}</dd>
                        <dt class="text-gray-500">Address</dt>  <dd class="col-span-2">{{ $student->address ?? '—' }}</dd>
                        <dt class="text-gray-500">Balance</dt>
                        <dd class="col-span-2 font-medium {{ $balance > 0 ? 'text-red-600' : 'text-gray-900' }}">
                            <x-money :amount="abs($balance)" /> {{ $balance > 0 ? 'due' : ($balance < 0 ? 'advance' : '') }}
                        </dd>
                    </dl>
                </section>

                <section class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <h3 class="px-5 pt-5 font-semibold text-gray-800">Seat history</h3>
                    @if (empty($allocations))
                        <p class="p-5 text-sm text-gray-500">Never had a seat.</p>
                    @else
                        <table class="mt-3 min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th class="px-5 py-2 font-medium">Hall</th>
                                    <th class="px-5 py-2 font-medium">Room · seat</th>
                                    <th class="px-5 py-2 font-medium">From</th>
                                    <th class="px-5 py-2 font-medium">To</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($allocations as $a)
                                    <tr>
                                        <td class="px-5 py-2">{{ $a->hall_name }}</td>
                                        <td class="px-5 py-2">{{ $a->room_no }} · {{ $a->seat_label }}</td>
                                        <td class="px-5 py-2">{{ \Illuminate\Support\Carbon::parse($a->start_date)->format('d M Y') }}</td>
                                        <td class="px-5 py-2">
                                            @if ($a->end_date)
                                                {{ \Illuminate\Support\Carbon::parse($a->end_date)->format('d M Y') }}
                                            @else
                                                <x-badge value="occupied" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
            </div>

            @include('partials.account')
        </div>
    </div>
</x-app-layout>
