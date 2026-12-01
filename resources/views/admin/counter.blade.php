<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dining counter</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="POST" action="{{ route('admin.counter.serve') }}" class="bg-white shadow-sm sm:rounded-lg p-5">
                @csrf
                <x-input-label for="token_code" value="Token code" />
                <div class="mt-1 flex gap-3">
                    <x-text-input id="token_code" name="token_code" class="block w-full font-mono uppercase tracking-widest"
                                  :value="old('token_code')" required autofocus autocomplete="off" placeholder="3F9A1C0B7E21" />
                    <x-primary-button>Serve</x-primary-button>
                </div>
                <x-input-error :messages="$errors->get('token_code')" class="mt-2" />
            </form>

            <section class="bg-white shadow-sm sm:rounded-lg">
                <h3 class="px-5 pt-5 font-semibold text-gray-800">Today — {{ now()->format('d M Y') }}</h3>
                @if (empty($meals))
                    <p class="p-5 text-sm text-gray-500">No meals today.</p>
                @else
                    <table class="mt-3 min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-2 font-medium">Hall</th>
                                <th class="px-5 py-2 font-medium">Meal</th>
                                <th class="px-5 py-2 font-medium text-right">Booked</th>
                                <th class="px-5 py-2 font-medium text-right">Served</th>
                                <th class="px-5 py-2 font-medium text-right">Still to come</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($meals as $meal)
                                <tr>
                                    <td class="px-5 py-2">{{ $meal->hall_name }}</td>
                                    <td class="px-5 py-2 capitalize">{{ $meal->meal_type }}</td>
                                    <td class="px-5 py-2 text-right tabular-nums">{{ $meal->booked }}</td>
                                    <td class="px-5 py-2 text-right tabular-nums">{{ $meal->served }}</td>
                                    <td class="px-5 py-2 text-right tabular-nums">{{ $meal->booked - $meal->served }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
