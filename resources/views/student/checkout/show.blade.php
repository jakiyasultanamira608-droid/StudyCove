<x-layouts.app title="Checkout">
    <section class="container py-4 py-lg-5" style="max-width: 46rem;">
        <a href="{{ route('courses.show', $course) }}" class="text-link-arrow small d-inline-block mb-3">
            <i class="bi bi-arrow-left"></i> Back to the course
        </a>

        <h1 class="display-title mb-2" style="font-size: clamp(2rem, 4.5vw, 2.75rem);">Checkout</h1>
        <p class="text-body-secondary mb-4">Check the details, then pay to unlock every lesson.</p>

        @error('payment')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <div class="card border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex gap-3 align-items-center mb-4">
                    <x-course-thumbnail :course="$course" class="rounded-4 flex-shrink-0" style="width: 7rem; aspect-ratio: 16 / 10;" />
                    <div>
                        <div class="small text-body-secondary">{{ $course->course_code }}</div>
                        <div class="fw-semibold fs-5">{{ $course->title }}</div>
                        <div class="small text-body-secondary">by {{ $course->instructorNames() }}</div>
                    </div>
                </div>

                <dl class="detail-list mb-0">
                    <div>
                        <dt>Order reference</dt>
                        <dd class="font-monospace">{{ $payment->order_ref }}</dd>
                    </div>
                    <div>
                        <dt>Payment type</dt>
                        <dd>Full course price, one time</dd>
                    </div>
                    <div>
                        <dt>Amount to pay</dt>
                        <dd class="font-serif fw-semibold fs-3">{{ $payment->formattedAmount() }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        @if ($demoPayment)
            <div class="alert alert-warning d-flex gap-2 align-items-start mb-4">
                <i class="bi bi-cone-striped mt-1"></i>
                <div class="small">
                    <strong>Demo payment mode.</strong> The payment gateway is switched off, so this payment is simulated.
                    No real money is transferred.
                </div>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-3">
                <form method="POST" action="{{ route('checkout.confirm', $payment) }}" class="flex-grow-1">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-lock me-1"></i> Confirm payment of {{ $payment->formattedAmount() }}
                    </button>
                </form>
                <form method="POST" action="{{ route('checkout.cancel', $payment) }}">
                    @csrf
                    <button type="submit" class="btn btn-light btn-lg w-100">Cancel</button>
                </form>
            </div>
        @else
            <div class="alert alert-info d-flex gap-2 align-items-start mb-4">
                <i class="bi bi-shield-check mt-1"></i>
                <div class="small">
                    You pay on the secure <strong>SSLCommerz</strong> page with bKash, Nagad, Rocket or a card.
                    StudyCove never sees your card number, PIN or mobile banking password.
                    <span class="d-block mt-1 text-body-secondary">Test mode: this uses the SSLCommerz sandbox, so no real money is transferred.</span>
                </div>
            </div>

            <form method="POST" action="{{ route('checkout.pay', $payment) }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-lock me-1"></i> Pay {{ $payment->formattedAmount() }} with SSLCommerz
                </button>
            </form>
        @endif
    </section>
</x-layouts.app>
