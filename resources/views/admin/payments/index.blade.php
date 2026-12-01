<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Payments</h2>
            <a href="{{ route('admin.billing.index') }}" class="text-sm text-gray-600 hover:text-gray-900">← Billing</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">

            <form method="POST" action="{{ route('admin.payments.store') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4 self-start"
                  x-data="{ method: '{{ old('method', 'cash') }}' }">
                @csrf
                <h3 class="font-semibold text-gray-800">Record a payment</h3>

                <div>
                    <x-input-label for="student_no" value="Student ID" />
                    <x-text-input id="student_no" name="student_no" list="debtors" class="block mt-1 w-full" :value="old('student_no', request('student_no'))" required autocomplete="off" />
                    <datalist id="debtors">
                        @foreach ($debtors as $d)
                            <option value="{{ $d->student_no }}">{{ $d->student_name }} — owes Tk {{ number_format($d->due, 2) }}</option>
                        @endforeach
                    </datalist>
                    <x-input-error :messages="$errors->get('student_no')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="amount" value="Amount (Tk)" />
                        <x-text-input id="amount" name="amount" type="number" step="0.01" min="1" class="block mt-1 w-full" :value="old('amount')" required />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="method" value="Method" />
                        <x-select-input id="method" name="method" class="block mt-1 w-full" x-model="method">
                            @foreach (['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                </div>

                <div x-show="method !== 'cash'">
                    <x-input-label for="trx_ref" value="Transaction reference" />
                    <x-text-input id="trx_ref" name="trx_ref" class="block mt-1 w-full font-mono" :value="old('trx_ref')" />
                    <x-input-error :messages="$errors->get('trx_ref')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="paid_at" value="Paid at" />
                    <x-text-input id="paid_at" name="paid_at" type="datetime-local" class="block mt-1 w-full"
                                  :value="old('paid_at', now()->format('Y-m-d\TH:i'))" :max="now()->format('Y-m-d\TH:i')" required />
                    <x-input-error :messages="$errors->get('paid_at')" class="mt-2" />
                </div>

                <div class="flex justify-end">
                    <x-primary-button>Save &amp; print receipt</x-primary-button>
                </div>
            </form>

            <section class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <h3 class="px-5 pt-5 font-semibold text-gray-800">Recent payments</h3>
                @if ($payments->isEmpty())
                    <p class="p-5 text-sm text-gray-500">No payments yet.</p>
                @else
                    <table class="mt-3 min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-2 font-medium">Paid</th>
                                <th class="px-5 py-2 font-medium">Student</th>
                                <th class="px-5 py-2 font-medium">Method</th>
                                <th class="px-5 py-2 font-medium text-right">Amount</th>
                                <th class="px-5 py-2"><span class="sr-only">Receipt</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="px-5 py-2 whitespace-nowrap text-gray-600">{{ $payment->paid_at->format('d M Y') }}</td>
                                    <td class="px-5 py-2">{{ $payment->student->user->name }} <span class="text-xs text-gray-500">{{ $payment->student->student_no }}</span></td>
                                    <td class="px-5 py-2">{{ $payment->method }} <span class="font-mono text-xs text-gray-500">{{ $payment->trx_ref }}</span></td>
                                    <td class="px-5 py-2 text-right font-medium"><x-money :amount="$payment->amount" /></td>
                                    <td class="px-5 py-2 text-right"><a href="{{ route('admin.payments.show', $payment) }}" class="text-indigo-700 hover:underline">Receipt</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="p-4">{{ $payments->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
