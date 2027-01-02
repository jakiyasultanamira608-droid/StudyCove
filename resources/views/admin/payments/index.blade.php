<x-layouts.panel title="Payments">
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 h-100">
                <div class="card-body p-4">
                    <div class="small text-body-secondary mb-1"><i class="bi bi-cash-stack me-1 text-primary"></i> Successful payments total</div>
                    <div class="font-serif fw-semibold" style="font-size: 2rem;">{{ $successfulTotal }}</div>
                    <div class="small text-body-secondary">{{ $successfulCount }} successful {{ Str::plural('payment', $successfulCount) }} in this list</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 h-100">
                <div class="card-body p-4 small text-body-secondary d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle fs-4 text-primary"></i>
                    Payments go through the SSLCommerz sandbox (test mode). No real money moves and no card or mobile banking details are stored.
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="card border-0 mb-4" role="search">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <label for="q" class="form-label small mb-1">Search</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Student, course, transaction ID or order reference">
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label for="status" class="form-label small mb-1">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All</option>
                        @foreach (['success' => 'Successful', 'pending' => 'Pending', 'failed' => 'Failed'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label for="from" class="form-label small mb-1">From</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] }}" class="form-control">
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label for="to" class="form-label small mb-1">To</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] }}" class="form-control">
                </div>
                <div class="col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0">
        <div class="card-body p-0">
            @if ($payments->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                    No payments found.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Student</th>
                                <th>Course</th>
                                <th>Amount</th>
                                <th>Transaction ID</th>
                                <th>Order reference</th>
                                <th>Status</th>
                                <th class="pe-4">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold small">{{ $payment->user->full_name }}</div>
                                        <div class="small text-body-secondary">{{ $payment->user->email }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold">{{ $payment->course->title }}</div>
                                        <div class="small text-body-secondary">{{ $payment->course->course_code }}</div>
                                    </td>
                                    <td class="small fw-semibold">{{ $payment->formattedAmount() }}</td>
                                    <td class="small font-monospace">{{ $payment->trx_id ?? '—' }}</td>
                                    <td class="small font-monospace">{{ $payment->order_ref }}</td>
                                    <td><span class="badge rounded-pill text-bg-{{ $payment->statusColor() }}">{{ $payment->statusLabel() }}</span></td>
                                    <td class="small text-body-secondary pe-4 text-nowrap">
                                        {{ $payment->created_at->format('j M Y, g:i A') }}
                                        @if ($payment->isSuccessful())
                                            <a href="{{ route('payments.invoice', $payment) }}" class="d-block text-link-arrow">Invoice</a>
                                        @endif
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
