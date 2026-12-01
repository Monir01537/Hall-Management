<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Welcome, {{ auth()->user()->name }}</h2>
        <p class="text-sm text-gray-500">{{ $student->student_no }} · {{ $student->department->code }} · Session {{ $student->session }}</p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @if ($seat)
                    <x-stat-card label="My seat" :value="'Room '.$seat->room_no.' · Seat '.$seat->seat_label"
                                 :hint="$seat->hall_name.', floor '.$seat->floor.' — since '.\Illuminate\Support\Carbon::parse($seat->start_date)->format('d M Y')" />
                @elseif ($application)
                    <x-stat-card label="My seat" value="No seat yet" tone="amber"
                                 :hint="'Application to '.$application->hall_name.': '.$application->status.($application->remarks ? ' — '.$application->remarks : '')" />
                @else
                    <x-stat-card label="My seat" value="No seat yet" tone="amber" hint="You have not applied for a seat." />
                @endif

                @if ($balance > 0)
                    <x-stat-card label="Balance due" :value="'Tk '.number_format($balance, 2)" tone="red"
                                 :hint="$balance > 3000 ? 'Over Tk 3000: meal booking is blocked until you pay.' : 'Please pay at the hall office.'" />
                @else
                    <x-stat-card label="Balance" :value="'Tk '.number_format(abs($balance), 2)" tone="green"
                                 :hint="$balance < 0 ? 'Paid in advance.' : 'No dues. You are all clear.'" />
                @endif

                <x-stat-card label="Open complaints" :value="$openComplaints" hint="Open or in progress" />
            </div>

            <section class="bg-white shadow-sm sm:rounded-lg">
                <h3 class="px-5 pt-5 font-semibold text-gray-800">Today's meal tokens — {{ now()->format('d M Y') }}</h3>
                @if (empty($tokens))
                    <p class="p-5 text-sm text-gray-500">You have no meal tokens for today.</p>
                @else
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($tokens as $token)
                            <li class="flex items-center justify-between px-5 py-3 text-sm">
                                <div>
                                    <p class="font-medium capitalize text-gray-900">{{ $token->meal_type }}</p>
                                    <p class="text-gray-500">{{ $token->menu }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono text-base tracking-wider text-gray-900">{{ $token->token_code }}</p>
                                    <p class="text-xs {{ $token->status === 'used' ? 'text-gray-400' : 'text-emerald-600' }}">
                                        {{ $token->status === 'used' ? 'Served' : 'Show at the counter' }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
