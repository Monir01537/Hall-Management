<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Complaints</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="POST" action="{{ route('student.complaints.store') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-800">Report a problem</h3>
                <div>
                    <x-input-label for="category" value="What is it about?" />
                    <x-select-input id="category" name="category" class="block mt-1 w-full" required>
                        <option value="">Select…</option>
                        @foreach (\App\Models\Complaint::CATEGORIES as $c)
                            <option value="{{ $c }}" @selected(old('category') === $c)>{{ ucfirst($c) }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('category')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="details" value="Details" />
                    <textarea id="details" name="details" rows="4" required maxlength="2000"
                              class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                              placeholder="e.g. The fan in room 204 has not worked since Monday.">{{ old('details') }}</textarea>
                    <x-input-error :messages="$errors->get('details')" class="mt-2" />
                </div>
                <div class="flex justify-end">
                    <x-primary-button>Send</x-primary-button>
                </div>
            </form>

            @if ($complaints->isNotEmpty())
                <section class="bg-white shadow-sm sm:rounded-lg">
                    <h3 class="px-5 pt-5 font-semibold text-gray-800">My complaints</h3>
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @foreach ($complaints as $complaint)
                            <li class="px-5 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="font-medium capitalize text-gray-900">{{ $complaint->category }}
                                        <span class="font-normal text-gray-500">· {{ $complaint->created_at->format('d M Y') }}</span></span>
                                    <x-badge :value="$complaint->status" />
                                </div>
                                <p class="mt-1 text-gray-700">{{ $complaint->details }}</p>
                                @if ($complaint->admin_note)
                                    <p class="mt-1 text-gray-600">Hall office: {{ $complaint->admin_note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
