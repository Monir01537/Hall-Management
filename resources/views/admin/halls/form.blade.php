<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $hall->exists ? 'Edit '.$hall->name : 'Add hall' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ $hall->exists ? route('admin.halls.update', $hall) : route('admin.halls.store') }}"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                @if ($hall->exists)
                    @method('PUT')
                @endif

                <div>
                    <x-input-label for="name" value="Hall name" />
                    <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name', $hall->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="gender" value="For" />
                    @if ($hall->exists)
                        {{-- fixed after creation: changing it would break the gender rule for current residents --}}
                        <p class="mt-1 text-sm capitalize text-gray-700">{{ $hall->gender }} students <span class="text-gray-400">(cannot be changed)</span></p>
                    @else
                        <x-select-input id="gender" name="gender" class="block mt-1 w-full" required>
                            <option value="">Select…</option>
                            <option value="male" @selected(old('gender') === 'male')>Male students</option>
                            <option value="female" @selected(old('gender') === 'female')>Female students</option>
                        </x-select-input>
                        <x-input-error :messages="$errors->get('gender')" class="mt-2" />
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="seat_rent" value="Seat rent per month (Tk)" />
                        <x-text-input id="seat_rent" name="seat_rent" type="number" step="0.01" min="1" class="block mt-1 w-full"
                                      :value="old('seat_rent', $hall->seat_rent)" required />
                        <x-input-error :messages="$errors->get('seat_rent')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="provost_name" value="Provost (optional)" />
                        <x-text-input id="provost_name" name="provost_name" class="block mt-1 w-full" :value="old('provost_name', $hall->provost_name)" />
                        <x-input-error :messages="$errors->get('provost_name')" class="mt-2" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ $hall->exists ? route('admin.halls.show', $hall) : route('admin.halls.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    <x-primary-button>{{ $hall->exists ? 'Save' : 'Create hall' }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
