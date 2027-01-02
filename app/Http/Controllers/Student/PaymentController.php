<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The student's own payments, each successful one with its invoice.
 */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.payments.index', [
            'payments' => $request->user()->payments()
                ->where('status', Payment::STATUS_SUCCESS)
                ->with('course')
                ->latest('updated_at')
                ->paginate(15),
        ]);
    }
}
