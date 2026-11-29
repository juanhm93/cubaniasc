<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\Payments\ListPaymentStudentRows;
use App\Actions\Payments\RecordPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexPaymentStudentsRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\Panel\V1\PaymentStudentRowResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PaymentController extends Controller
{
    public function __construct(private readonly ListPaymentStudentRows $rows) {}

    /**
     * Active enrollments with their last payment overall and within the reference month.
     */
    public function students(IndexPaymentStudentsRequest $request): AnonymousResourceCollection
    {
        return PaymentStudentRowResource::collection(
            $this->rows->execute($request->month(), $request->search(), $request->perPage()),
        );
    }

    /**
     * Record a payment and return its table row, refreshed for the reference month.
     */
    public function store(StorePaymentRequest $request, RecordPayment $recordPayment): JsonResponse
    {
        $payment = $recordPayment->execute($request->validatedForPayment(), $request->file('receipt'));

        $returnMonth = $request->validated('return_month');
        $month = is_string($returnMonth)
            ? CarbonImmutable::createFromFormat('!Y-m', $returnMonth)->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();

        $row = $this->rows->find($month, (int) $payment->student_id, (int) $payment->course_id);

        return (new PaymentStudentRowResource($row))
            ->response()
            ->setStatusCode(201);
    }
}
