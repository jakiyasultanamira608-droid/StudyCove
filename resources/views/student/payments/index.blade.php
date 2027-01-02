<x-layouts.panel title="Payments">
    <div class="card border-0">
        <div class="card-body p-0">
            @if ($payments->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                    No payments yet. Your invoices appear here after you pay for a course.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Course</th>
                                <th>Amount</th>
                                <th>Invoice</th>
                                <th>Date paid</th>
                                <th class="pe-4"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="ps-4">
                                        <div class="small fw-semibold">{{ $payment->course->title }}</div>
                                        <div class="small text-body-secondary">{{ $payment->course->course_code }}</div>
                                    </td>
                                    <td class="small fw-semibold">{{ $payment->formattedAmount() }}</td>
                                    <td class="small font-monospace">{{ $payment->invoiceNumber() }}</td>
                                    <td class="small text-body-secondary text-nowrap">{{ $payment->paidAt()->format('j M Y, g:i A') }}</td>
                                    <td class="pe-4 text-end">
                                        <a href="{{ route('payments.invoice', $payment) }}" class="btn btn-light btn-sm text-nowrap">
                                            <i class="bi bi-receipt me-1"></i> View invoice
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
</x-layouts.panel>
