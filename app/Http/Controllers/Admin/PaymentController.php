<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The payment list (FR-20): search, filter by status and date, and the total of successful payments.
 */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($request->query('status'), Payment::STATUSES, true) ? $request->query('status') : '',
            'from' => $this->validDate($request->query('from')),
            'to' => $this->validDate($request->query('to')),
        ];

        $query = Payment::query()
            ->when($filters['q'] !== '', function (Builder $payments) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $payments->where(function (Builder $match) use ($term): void {
                    $match->where('trx_id', 'like', $term)
                        ->orWhere('order_ref', 'like', $term)
                        ->orWhereHas('user', fn (Builder $student) => $student->where('full_name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('course', fn (Builder $course) => $course->where('title', 'like', $term)->orWhere('course_code', 'like', $term));
                });
            })
            ->when($filters['status'] !== '', fn (Builder $payments) => $payments->where('status', $filters['status']))
            ->when($filters['from'] !== null, fn (Builder $payments) => $payments->where('created_at', '>=', $filters['from']->startOfDay()))
            ->when($filters['to'] !== null, fn (Builder $payments) => $payments->where('created_at', '<=', $filters['to']->endOfDay()));

        $successfulTotal = (float) (clone $query)->where('status', Payment::STATUS_SUCCESS)->sum('amount');
        $successfulCount = (clone $query)->where('status', Payment::STATUS_SUCCESS)->count();

        return view('admin.payments.index', [
            'payments' => $query->with(['user', 'course'])->latest('id')->paginate(15)->withQueryString(),
            'filters' => [...$filters, 'from' => $filters['from']?->toDateString(), 'to' => $filters['to']?->toDateString()],
            'successfulTotal' => Payment::formatTaka($successfulTotal),
            'successfulCount' => $successfulCount,
        ]);
    }

    /**
     * A date typed in the filter, or null when it is empty or not a real date.
     */
    private function validDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== null && $date->toDateString() === $value ? $date : null;
    }
}
