<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My guests</h2>
        <p class="text-sm text-gray-500">Guests are registered at the hall gate. At most 2 can be inside at a time.</p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <section class="bg-white shadow-sm sm:rounded-lg">
                @if ($guests->isEmpty())
                    <p class="p-5 text-sm text-gray-500">No guests yet.</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($guests as $guest)
                            <li class="flex items-center justify-between gap-3 px-5 py-3">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $guest->guest_name }} <span class="font-normal text-gray-500">· {{ $guest->relation }}</span></p>
                                    <p class="text-gray-500">In {{ $guest->check_in->format('d M Y, h:i A') }}
                                        @if ($guest->check_out) · out {{ $guest->check_out->format('h:i A') }} @endif</p>
                                </div>
                                @unless ($guest->check_out)
                                    <span class="text-xs font-medium text-emerald-600">Inside now</span>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
