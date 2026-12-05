<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Lesson;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Recording payments (instructor / office) and student receipts. */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function store(Request $request, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('recordPayment', $lesson);

        $data = $request->validate([
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $this->payments->markPaid($lesson, PaymentMethod::from($data['payment_method']), $data['payment_reference'] ?? null, $request->user());

        return back()->with('success', 'Payment of '.number_format($lesson->price).' '.config('driving.currency').' recorded. The student was sent a receipt.');
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('recordPayment', $lesson);

        $this->payments->markUnpaid($lesson);

        return back()->with('success', 'Payment removed. The lesson is marked as unpaid again.');
    }

    /** Student "Payments" page: what is owed, what was paid, receipts. */
    public function index(Request $request): View
    {
        $student = $request->user();

        return view('student.payments', [
            'summary' => $this->payments->summaryFor($student),
            'unpaid' => $student->bookedLessons()->unpaid()->with('instructor')->orderBy('starts_at')->get(),
            'paid' => $student->bookedLessons()->whereNotNull('paid_at')->with('instructor')->orderByDesc('paid_at')->paginate(10),
        ]);
    }

    /** Printable receipt. */
    public function receipt(Lesson $lesson): View
    {
        Gate::authorize('viewReceipt', $lesson);

        return view('payments.receipt', ['lesson' => $lesson->load('instructor', 'student', 'paymentRecorder')]);
    }
}
