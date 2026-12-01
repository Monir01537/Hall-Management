<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My account</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @if ($balance > 0)
                    <x-stat-card label="Balance due" :value="'Tk '.number_format($balance, 2)" tone="red"
                                 :hint="$balance > 3000 ? 'Over Tk 3000: meal booking is blocked until you pay.' : 'Pay at the hall office (cash, bKash, Nagad or bank).'" />
                @else
                    <x-stat-card label="Balance" :value="'Tk '.number_format(abs($balance), 2)" tone="green"
                                 :hint="$balance < 0 ? 'Paid in advance.' : 'No dues.'" />
                @endif
                <x-stat-card label="Bills" :value="count($bills)"
                             :hint="collect($bills)->where('status', '!=', 'paid')->count().' not fully paid'" />
            </div>

            @include('partials.account')
        </div>
    </div>
</x-app-layout>
