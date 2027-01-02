<x-layouts.app :title="'Invoice '.$payment->invoiceNumber()">
    @php($isOwnInvoice = auth()->id() === $payment->user_id)

    <section class="container py-4 py-lg-5" style="max-width: 52rem;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 d-print-none">
            @if ($isOwnInvoice)
                <a href="{{ route('student.payments.index') }}" class="text-link-arrow small"><i class="bi bi-arrow-left"></i> My payments</a>
            @else
                <a href="{{ route('admin.payments.index') }}" class="text-link-arrow small"><i class="bi bi-arrow-left"></i> Payments</a>
            @endif
            <div class="d-flex gap-2">
                @if ($isOwnInvoice)
                    <a href="{{ route('courses.learn', $payment->course) }}" class="btn btn-primary"><i class="bi bi-play-circle me-1"></i> Start learning</a>
                @endif
                <button type="button" class="btn btn-dark" data-print><i class="bi bi-printer me-1"></i> Print or save as PDF</button>
            </div>
        </div>

        <article class="card border-0 invoice">
            <div class="card-body p-4 p-md-5">
                <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-4 mb-4 border-bottom">
                    <div>
                        <div class="invoice-brand"><i class="bi bi-mortarboard-fill text-primary"></i> StudyCove</div>
                        <div class="small text-body-secondary">An online learning platform by Tappware Solutions Limited</div>
                    </div>
                    <div class="text-md-end">
                        <h1 class="invoice-title mb-1">Invoice</h1>
                        <div class="font-monospace small">{{ $payment->invoiceNumber() }}</div>
                        <span class="badge rounded-pill text-bg-success mt-2"><i class="bi bi-check-circle me-1"></i> Paid</span>
                    </div>
                </header>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="invoice-label">Billed to</div>
                        <div class="fw-semibold">{{ $payment->user->full_name }}</div>
                        <div class="small text-body-secondary">{{ $payment->user->email }}</div>
                        @if ($payment->user->phone)
                            <div class="small text-body-secondary">{{ $payment->user->phone }}</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <dl class="invoice-facts mb-0">
                            <div><dt>Date paid</dt><dd>{{ $payment->paidAt()->format('j M Y, g:i A') }}</dd></div>
                            <div><dt>Order reference</dt><dd class="font-monospace">{{ $payment->order_ref }}</dd></div>
                            <div><dt>Payment method</dt><dd>{{ $payment->paymentMethodLabel() }}</dd></div>
                            <div><dt>Transaction ID</dt><dd class="font-monospace">{{ $payment->trx_id }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table invoice-table mb-0">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $payment->course->title }}</div>
                                    <div class="small text-body-secondary">
                                        Course {{ $payment->course->course_code }} · {{ $payment->course->category->name }} · by {{ $payment->course->instructorNames() }}
                                    </div>
                                    <div class="small text-body-secondary">Full course price, one time. Unlocks every lesson of the course.</div>
                                </td>
                                <td class="text-center">1</td>
                                <td class="text-end text-nowrap">{{ $payment->formattedAmount() }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="text-end text-body-secondary">Subtotal</td>
                                <td class="text-end text-nowrap">{{ $payment->formattedAmount() }}</td>
                            </tr>
                            <tr class="invoice-total">
                                <td colspan="2" class="text-end">Total paid (BDT)</td>
                                <td class="text-end text-nowrap">{{ $payment->formattedAmount() }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <footer class="small text-body-secondary mt-4 pt-4 border-top">
                    Thank you for learning with StudyCove. This invoice was created automatically when the payment was confirmed
                    and is valid without a signature.
                </footer>
            </div>
        </article>
    </section>
</x-layouts.app>
