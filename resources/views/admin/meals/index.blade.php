<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Meals</h2>
            <a href="{{ route('admin.counter.show') }}" class="text-sm font-medium text-indigo-700 hover:underline">Dining counter →</a>
        </div>
    </x-slot>

    @php($types = \App\Http\Controllers\Admin\MealController::TYPES)

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (! $hall)
                <p class="text-sm text-gray-500">Add a hall first, then publish its meals here.</p>
            @else
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="hall" value="Hall" />
                        <x-select-input id="hall" name="hall" class="block mt-1" onchange="this.form.submit()">
                            @foreach ($halls as $h)
                                <option value="{{ $h->id }}" @selected($h->id === $hall->id)>{{ $h->name }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <input type="hidden" name="from" value="{{ $from->toDateString() }}">
                    <div class="flex gap-2 text-sm">
                        <a class="rounded-md bg-white px-3 py-2 shadow-sm hover:bg-gray-50"
                           href="{{ route('admin.meals.index', ['hall' => $hall->id, 'from' => $from->copy()->subDays(7)->toDateString()]) }}">← Previous 7 days</a>
                        <a class="rounded-md bg-white px-3 py-2 shadow-sm hover:bg-gray-50"
                           href="{{ route('admin.meals.index', ['hall' => $hall->id]) }}">Today</a>
                        <a class="rounded-md bg-white px-3 py-2 shadow-sm hover:bg-gray-50"
                           href="{{ route('admin.meals.index', ['hall' => $hall->id, 'from' => $from->copy()->addDays(7)->toDateString()]) }}">Next 7 days →</a>
                    </div>
                </form>

                <section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <h3 class="px-5 pt-5 font-semibold text-gray-800">{{ $hall->name }} · {{ $from->format('d M') }} – {{ $to->format('d M Y') }}</h3>
                    <table class="mt-3 min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-2 font-medium w-32">Day</th>
                                @foreach ($types as $type)
                                    <th class="px-5 py-2 font-medium capitalize">{{ $type }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 align-top">
                            @for ($day = $from->copy(); $day->lte($to); $day->addDay())
                                <tr class="{{ $day->isToday() ? 'bg-indigo-50/40' : '' }}">
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <p class="font-medium text-gray-900">{{ $day->format('D') }}</p>
                                        <p class="text-gray-500">{{ $day->format('d M') }}</p>
                                    </td>
                                    @foreach ($types as $type)
                                        @php($meal = $meals->get($day->toDateString().'|'.$type))
                                        <td class="px-5 py-3">
                                            @if ($meal)
                                                <p class="text-gray-900">{{ $meal->menu }}</p>
                                                <p class="mt-1 text-xs text-gray-500 tabular-nums">
                                                    Tk {{ number_format($meal->price, 2) }} · {{ $meal->booked }} booked · {{ $meal->served }} served
                                                </p>
                                                @if (! $meal->booked)
                                                    <form method="POST" action="{{ route('admin.meals.destroy', $meal->meal_id) }}" class="mt-1"
                                                          onsubmit="return confirm('Remove this meal?')">
                                                        @csrf @method('DELETE')
                                                        <button class="text-xs text-red-600 hover:underline">Remove</button>
                                                    </form>
                                                @endif
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </section>

                <form method="POST" action="{{ route('admin.meals.store') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="hall_id" value="{{ $hall->id }}">
                    <div>
                        <h3 class="font-semibold text-gray-800">Publish meals for a day</h3>
                        <p class="text-sm text-gray-500">Leave a menu empty to skip that meal. Students can book until 22:00 the day before.</p>
                    </div>
                    <div>
                        <x-input-label for="meal_date" value="Date" />
                        <x-text-input id="meal_date" type="date" name="meal_date" class="block mt-1"
                                      :value="old('meal_date', today()->addDay()->toDateString())" :min="today()->addDay()->toDateString()" required />
                        <x-input-error :messages="$errors->get('meal_date')" class="mt-2" />
                    </div>
                    <div class="space-y-3">
                        @foreach ($types as $type)
                            <div class="grid grid-cols-1 sm:grid-cols-[8rem_1fr_8rem] items-start gap-3">
                                <span class="pt-2 text-sm font-medium capitalize text-gray-700">{{ $type }}</span>
                                <div>
                                    <x-text-input name="meals[{{ $type }}][menu]" class="block w-full" aria-label="{{ ucfirst($type) }} menu"
                                                  :value="old('meals.'.$type.'.menu')" placeholder="e.g. Rice, chicken curry, dal" />
                                    <x-input-error :messages="$errors->get('meals.'.$type.'.menu')" class="mt-1" />
                                </div>
                                <div>
                                    <x-text-input name="meals[{{ $type }}][price]" type="number" step="0.01" min="1" class="block w-full"
                                                  aria-label="{{ ucfirst($type) }} price" :value="old('meals.'.$type.'.price')" placeholder="Tk" />
                                    <x-input-error :messages="$errors->get('meals.'.$type.'.price')" class="mt-1" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-end">
                        <x-primary-button>Publish</x-primary-button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
