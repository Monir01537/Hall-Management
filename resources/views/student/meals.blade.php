<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Meals</h2>
        @if ($residence)
            <p class="text-sm text-gray-500">{{ $residence->hall_name }} · book until 22:00 the day before</p>
        @endif
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (! $residence)
                <section class="bg-white shadow-sm sm:rounded-lg p-5 text-sm">
                    <h3 class="font-semibold text-gray-800">You need a seat to book meals</h3>
                    <p class="mt-1 text-gray-600">
                        <a href="{{ route('student.application.create') }}" class="text-indigo-700 underline">Apply for a seat</a> first.
                    </p>
                </section>
            @else
                @if ($balance > 3000)
                    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        You owe Tk {{ number_format($balance, 2) }}. Booking is blocked above Tk 3000. Please pay at the hall office.
                    </div>
                @endif

                @forelse (collect($meals)->groupBy('meal_date') as $date => $dayMeals)
                    @php($day = \Illuminate\Support\Carbon::parse($date))
                    <section class="bg-white shadow-sm sm:rounded-lg">
                        <h3 class="px-5 pt-4 font-semibold text-gray-800">
                            {{ $day->isToday() ? 'Today' : ($day->isTomorrow() ? 'Tomorrow' : $day->format('l')) }}
                            <span class="font-normal text-gray-500">· {{ $day->format('d M') }}</span>
                        </h3>
                        <ul class="mt-2 divide-y divide-gray-100">
                            @foreach ($dayMeals as $meal)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                                    <div>
                                        <p class="font-medium capitalize text-gray-900">{{ $meal->meal_type }}
                                            <span class="font-normal text-gray-500">· Tk {{ number_format($meal->price, 2) }}</span></p>
                                        <p class="text-gray-600">{{ $meal->menu }}</p>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        @if ($meal->token_code)
                                            <div class="text-right">
                                                <p class="font-mono tracking-wider text-gray-900">{{ $meal->token_code }}</p>
                                                <p class="text-xs {{ $meal->token_status === 'used' ? 'text-gray-400' : 'text-emerald-600' }}">
                                                    {{ $meal->token_status === 'used' ? 'Served' : 'Booked' }}
                                                </p>
                                            </div>
                                            @if ($meal->is_open && $meal->token_status === 'booked')
                                                <form method="POST" action="{{ route('student.meals.cancel', $meal->id) }}">
                                                    @csrf @method('DELETE')
                                                    <x-secondary-button type="submit">Cancel</x-secondary-button>
                                                </form>
                                            @endif
                                        @elseif ($meal->is_open)
                                            <form method="POST" action="{{ route('student.meals.book', $meal->id) }}">
                                                @csrf
                                                <x-primary-button>Book</x-primary-button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">Booking closed</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @empty
                    <p class="text-sm text-gray-500">No meals published for the next 7 days yet.</p>
                @endforelse
            @endif
        </div>
    </div>
</x-app-layout>
