<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::with(['student.user', 'receiver'])->latest('paid_at')->latest('id')->paginate(20);

        // Students who owe money, biggest due first, to pick from in the form — view v_student_dues
        $debtors = DB::select('
            SELECT student_no, student_name, due
              FROM v_student_dues
             WHERE due > 0
             ORDER BY due DESC
        ');

        return view('admin.payments.index', compact('payments', 'debtors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_no' => ['required', 'string', 'exists:students,student_no'],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'method' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'bank'])],
            'trx_ref' => ['nullable', 'required_unless:method,cash', 'string', 'max:50'],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
        ], ['trx_ref.required_unless' => 'Enter the transaction reference for non-cash payments.']);

        try {
            // trg_payment_ai writes the ledger credit in the same statement's transaction
            $payment = Payment::create([
                'student_id' => Student::where('student_no', $data['student_no'])->value('id'),
                'amount' => $data['amount'],
                'method' => $data['method'],
                'trx_ref' => $data['method'] === 'cash' ? null : $data['trx_ref'],
                'paid_at' => $data['paid_at'],
                'received_by' => $request->user()->id,
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return redirect()->route('admin.payments.show', $payment)->with('status', 'Payment recorded.');
    }

    /** Printable receipt. */
    public function show(Payment $payment): View
    {
        $payment->load(['student.user', 'student.department', 'receiver']);
        $balance = $payment->student->account()['balance'];

        return view('admin.payments.show', compact('payment', 'balance'));
    }
}
