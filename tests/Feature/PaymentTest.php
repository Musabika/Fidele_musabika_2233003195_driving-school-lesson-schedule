<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Enums\PaymentMethod;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\PaymentRecorded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $instructor;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->student()->create();
        $this->instructor = User::factory()->instructor()->create();
        $this->lesson = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(3))
            ->bookedBy($this->student, LessonStatus::Confirmed)->create(['price' => 25000]);
    }

    public function test_instructor_records_a_payment_and_the_student_gets_a_receipt(): void
    {
        Notification::fake();

        $this->actingAs($this->instructor)
            ->post(route('payments.store', $this->lesson), ['payment_method' => 'mobile_money', 'payment_reference' => 'MM12345'])
            ->assertSessionHas('success');

        $this->lesson->refresh();
        $this->assertTrue($this->lesson->isPaid());
        $this->assertSame(PaymentMethod::MobileMoney, $this->lesson->payment_method);
        $this->assertSame($this->instructor->id, $this->lesson->payment_recorded_by);
        Notification::assertSentTo($this->student, PaymentRecorded::class);

        $this->actingAs($this->student)->get(route('payments.receipt', $this->lesson))
            ->assertOk()
            ->assertSee($this->lesson->receiptNumber())
            ->assertSee('25,000')
            ->assertSee('MM12345');
    }

    public function test_only_the_lessons_instructor_or_the_office_can_record_payments(): void
    {
        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('payments.store', $this->lesson), ['payment_method' => 'cash'])->assertNotFound();
        $this->actingAs($this->student)
            ->post(route('payments.store', $this->lesson), ['payment_method' => 'cash'])->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('payments.store', $this->lesson), ['payment_method' => 'cash'])->assertSessionHas('success');
        $this->assertTrue($this->lesson->fresh()->isPaid());
    }

    public function test_open_slots_cannot_be_paid_and_method_is_validated(): void
    {
        $open = Lesson::factory()->for($this->instructor, 'instructor')->create();

        $this->actingAs($this->instructor)->post(route('payments.store', $open), ['payment_method' => 'cash'])->assertSessionHas('error');
        $this->actingAs($this->instructor)->post(route('payments.store', $this->lesson), ['payment_method' => 'bitcoin'])->assertSessionHasErrors('payment_method');
    }

    public function test_payment_can_be_undone_and_receipts_are_private(): void
    {
        $this->actingAs($this->instructor)->post(route('payments.store', $this->lesson), ['payment_method' => 'cash']);

        $this->actingAs(User::factory()->student()->create())->get(route('payments.receipt', $this->lesson))->assertNotFound();

        $this->actingAs($this->instructor)->delete(route('payments.destroy', $this->lesson))->assertSessionHas('success');
        $this->assertFalse($this->lesson->fresh()->isPaid());
        $this->actingAs($this->student)->get(route('payments.receipt', $this->lesson))->assertForbidden();
    }

    public function test_student_payments_page_shows_what_is_due(): void
    {
        Lesson::factory()->at(now()->subDays(2))->bookedBy($this->student, LessonStatus::Completed)
            ->create(['price' => 15000])->forceFill(['paid_at' => now(), 'payment_method' => 'cash'])->save();
        Lesson::factory()->bookedBy($this->student, LessonStatus::Cancelled)->create(['price' => 99000]); // never owed

        $this->actingAs($this->student)->get(route('student.payments'))
            ->assertOk()
            ->assertSee('25,000')   // due: the confirmed lesson
            ->assertSee('15,000')   // paid
            ->assertDontSee('99,000');
    }

    public function test_paid_lessons_cannot_be_cancelled_online_but_can_be_rescheduled_with_the_payment(): void
    {
        $this->lesson->forceFill(['paid_at' => now(), 'payment_method' => 'cash', 'payment_recorded_by' => $this->instructor->id])->save();

        $this->actingAs($this->student)->patch(route('student.lessons.cancel', $this->lesson))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'already paid'));

        $target = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(5))->create();
        $this->actingAs($this->student)->post(route('student.lessons.reschedule.store', [$this->lesson, $target]));

        $this->assertTrue($target->fresh()->isPaid(), 'Payment moves with the booking');
        $this->assertFalse($this->lesson->fresh()->isPaid());
    }

    public function test_admin_sees_outstanding_amounts_and_can_filter_unpaid(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Outstanding (1)')->assertSee('25,000');

        $this->get(route('admin.lessons.index', ['payment' => 'unpaid']))->assertOk()->assertSee($this->student->name);
    }
}
