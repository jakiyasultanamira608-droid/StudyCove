<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The invoice for a successful payment. The student who paid and the administrator can open it,
 * and the browser's Print dialog saves it as a PDF.
 */
class InvoiceController extends Controller
{
    public function show(Payment $payment): View
    {
        Gate::authorize('viewInvoice', $payment);

        return view('invoices.show', [
            'payment' => $payment->load(['user', 'course.instructors', 'course.category']),
        ]);
    }
}
