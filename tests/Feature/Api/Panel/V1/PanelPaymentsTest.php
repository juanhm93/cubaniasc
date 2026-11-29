<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Enums\EnrollmentStatus;
use App\Enums\PreRegistrationCountry;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\Payment;
use App\Models\PreRegistration;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-15 12:00:00');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function paymentRoles(): array
    {
        return [
            'admin' => ['admin'],
            'admin_staff' => ['admin_staff'],
        ];
    }

    #[DataProvider('paymentRoles')]
    public function test_payment_roles_can_list_students_and_pre_registrations(string $slug): void
    {
        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.payments.students'))->assertOk();
        $this->getJson(route('panel.v1.pre-registrations.index'))->assertOk();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithoutPayments(): array
    {
        return [
            'teacher' => ['teacher'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('rolesWithoutPayments')]
    public function test_roles_without_payments_are_forbidden(string $slug): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.payments.students'))->assertForbidden();
        $this->getJson(route('panel.v1.pre-registrations.index'))->assertForbidden();
        $this->postJson(route('panel.v1.payments.store'), [
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'amount' => '10.00',
            'method' => 'efectivo',
        ])->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_token_needs_the_payments_ability(): void
    {
        $user = $this->createUserWithRole('admin');

        $this->withToken($user->createToken('integration', ['panel', 'courses'])->plainTextToken)
            ->getJson(route('panel.v1.payments.students'))
            ->assertForbidden();
    }

    public function test_token_with_the_payments_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('admin_staff');

        $this->withToken($user->createToken('integration', ['panel', 'payments'])->plainTextToken)
            ->getJson(route('panel.v1.payments.students'))
            ->assertOk();
    }

    public function test_rows_show_last_payment_overall_and_within_the_month(): void
    {
        $level = Level::factory()->create(['name' => 'Casino Básico']);
        $student = Student::factory()->create(['name' => 'Ana Pérez', 'email' => 'ana@example.com']);
        $enrollment = Enrollment::factory()->for($student)->create();
        $enrollment->course->update(['level_id' => $level->id]);

        $this->payment($enrollment, '2026-10-10 18:00:00');
        $this->payment($enrollment, '2026-11-03 18:00:00');
        $this->payment($enrollment, '2026-11-20 18:00:00')->delete();
        Payment::factory()->create([
            'student_id' => $student->id,
            'paid_at' => '2026-11-25 18:00:00',
        ]);

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.payments.students', ['month' => '2026-10']))
            ->assertOk()
            ->assertJsonPath('data.0.enrollment_id', $enrollment->id)
            ->assertJsonPath('data.0.student_name', 'Ana Pérez')
            ->assertJsonPath('data.0.student_email', 'ana@example.com')
            ->assertJsonPath('data.0.course_label', 'Casino Básico')
            ->assertJsonPath('data.0.last_payment_at', '2026-11-03T18:00:00+00:00')
            ->assertJsonPath('data.0.last_payment_in_selected_month_at', '2026-10-10T18:00:00+00:00');

        $this->getJson(route('panel.v1.payments.students', ['month' => '2026-09']))
            ->assertOk()
            ->assertJsonPath('data.0.last_payment_in_selected_month_at', null);
    }

    public function test_rows_are_paginated_and_skip_inactive_enrollments(): void
    {
        Enrollment::factory()->count(3)->create();
        Enrollment::factory()->create(['status' => EnrollmentStatus::Withdrawn]);

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.payments.students', ['per_page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_rows_can_be_searched_by_student_name_or_email(): void
    {
        $match = Enrollment::factory()->for(Student::factory()->state(['name' => 'Carlos Ruiz']))->create();
        $byEmail = Enrollment::factory()->for(Student::factory()->state(['email' => 'ruiz.baila@example.com']))->create();
        Enrollment::factory()->for(Student::factory()->state(['name' => 'Otra Persona', 'email' => 'otra@example.com']))->create();

        $this->actingAs($this->createUserWithRole('admin'));

        $ids = collect(
            $this->getJson(route('panel.v1.payments.students', ['search' => 'ruiz']))
                ->assertOk()
                ->json('data'),
        )->pluck('enrollment_id')->all();

        $this->assertEqualsCanonicalizing([$match->id, $byEmail->id], $ids);
    }

    public function test_invalid_list_parameters_are_rejected(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.payments.students', ['month' => '2026-13']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('month');

        $this->getJson(route('panel.v1.payments.students', ['per_page' => 51]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_pre_registrations_are_listed_newest_first(): void
    {
        $older = PreRegistration::factory()->create(['name' => 'Primera']);
        $newer = PreRegistration::factory()->create([
            'name' => 'Segunda',
            'country' => PreRegistrationCountry::Colombia,
        ]);

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.pre-registrations.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.country_label', 'Colombia')
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_pre_registrations_can_be_filtered_by_id_or_search(): void
    {
        $target = PreRegistration::factory()->create(['name' => 'Lucía Gómez', 'email' => 'lucia@example.com']);
        PreRegistration::factory()->create(['name' => 'Pedro Díaz', 'email' => 'pedro@example.com']);

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.pre-registrations.index', ['id' => $target->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id);

        $this->getJson(route('panel.v1.pre-registrations.index', ['search' => 'lucia@']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id);
    }

    public function test_cash_payment_is_recorded_and_returns_the_refreshed_row(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs($this->createUserWithRole('admin_staff'));

        $this->postJson(route('panel.v1.payments.store'), [
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'amount' => '75.50',
            'method' => 'efectivo',
            'reference' => 'NO-SE-GUARDA',
            'paid_at' => '2026-11-14T10:30',
            'return_month' => '2026-11',
        ])
            ->assertCreated()
            ->assertJsonPath('data.enrollment_id', $enrollment->id)
            ->assertJsonPath('data.last_payment_at', '2026-11-14T10:30:00+00:00')
            ->assertJsonPath('data.last_payment_in_selected_month_at', '2026-11-14T10:30:00+00:00');

        $this->assertDatabaseHas('payments', [
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'amount' => '75.50',
            'method' => 'efectivo',
            'reference' => null,
        ]);
    }

    public function test_transfer_requires_a_reference_or_a_receipt(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs($this->createUserWithRole('admin'));

        $this->postJson(route('panel.v1.payments.store'), [
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'amount' => '10.00',
            'method' => 'transferencia',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reference');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_needs_an_active_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create(['status' => EnrollmentStatus::Withdrawn]);

        $this->actingAs($this->createUserWithRole('admin'));

        $this->postJson(route('panel.v1.payments.store'), [
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'amount' => '10.00',
            'method' => 'efectivo',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('course_id');
    }

    public function test_transfer_receipt_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');
        $enrollment = Enrollment::factory()->create();

        $this->actingAs($this->createUserWithRole('admin'));

        $this->post(route('panel.v1.payments.store'), [
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'amount' => '25.00',
            'method' => 'transferencia',
            'receipt' => UploadedFile::fake()->image('proof.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertCreated();

        $payment = Payment::query()->latest('id')->firstOrFail();

        $this->assertNotNull($payment->receipt_path);
        Storage::disk('public')->assertExists($payment->receipt_path);
    }

    private function payment(Enrollment $enrollment, string $paidAt): Payment
    {
        return Payment::factory()->create([
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->course_id,
            'paid_at' => $paidAt,
        ]);
    }
}
