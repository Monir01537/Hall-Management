<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between print:hidden">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Receipt</h2>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('admin.payments.index') }}" class="text-gray-600 hover:text-gray-900">← Payments</a>
                <button onclick="window.print()" class="font-medium text-indigo-700 hover:underline">Print</button>
            </div>
        </div>
    </x-slot>

    @php($student = $payment->student)

    <div class="py-8 print:py-0">
        <article class="max-w-xl mx-auto bg-white shadow-sm sm:rounded-lg p-8 print:shadow-none text-sm">
            <header class="flex items-start justify-between border-b border-gray-200 pb-4">
                <div>
                    <h1 class="text-lg font-semibold text-gray-900">{{ config('app.name') }}</h1>
                    <p class="text-gray-500">Payment receipt</p>
                </div>
                <div class="text-right">
                    <p class="font-mono text-gray-900">No. {{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</p>
                    <p class="text-gray-500">{{ $payment->paid_at->format('d M Y, h:i A') }}</p>
                </div>
            </header>

            <dl class="mt-5 grid grid-cols-3 gap-y-2">
                <dt class="text-gray-500">Received from</dt> <dd class="col-span-2 font-medium">{{ $student->user->name }}</dd>
                <dt class="text-gray-500">Student ID</dt>    <dd class="col-span-2">{{ $student->student_no }} · {{ $student->department->code }}</dd>
                <dt class="text-gray-500">Method</dt>
                <dd class="col-span-2">{{ ucfirst($payment->method) }} @if ($payment->trx_ref)<span class="font-mono text-gray-600">· {{ $payment->trx_ref }}</span>@endif</dd>
                <dt class="text-gray-500">Received by</dt>   <dd class="col-span-2">{{ $payment->receiver?->name ?? '—' }}</dd>
            </dl>

            <div class="mt-6 rounded-md bg-gray-50 p-4 flex items-center justify-between">
                <span class="text-gray-600">Amount paid</span>
                <x-money :amount="$payment->amount" class="text-2xl font-semibold text-gray-900" />
            </div>
            <p class="mt-3 text-right text-gray-600">
                Balance now: <x-money :amount="abs($balance)" class="font-medium {{ $balance > 0 ? 'text-red-600' : 'text-gray-900' }}" />
                {{ $balance > 0 ? 'due' : ($balance < 0 ? 'advance' : '') }}
            </p>
        </article>
    </div>
</x-app-layout>
