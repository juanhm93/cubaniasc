<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

/**
 * Saves a payment of a student's course. Cash payments never keep a reference or a
 * receipt; the receipt image goes to the `public` disk.
 */
final class RecordPayment
{
    /**
     * @param  array{student_id: int|string, course_id: int|string, amount: float|string, method?: string|null, reference?: string|null, paid_at?: string|null, due_at?: string|null, notes?: string|null, status?: string|null}  $data
     */
    public function execute(array $data, ?UploadedFile $receipt = null): Payment
    {
        $method = strtolower(trim((string) ($data['method'] ?? '')));
        $isCash = $method === 'efectivo';

        $receiptPath = ! $isCash && $receipt !== null
            ? $receipt->store('payments/receipts', 'public')
            : null;

        return Payment::query()->create([
            'amount' => $data['amount'],
            'reference' => $isCash ? null : ($data['reference'] ?? null),
            'receipt_path' => $receiptPath,
            'course_id' => $data['course_id'],
            'student_id' => $data['student_id'],
            'status' => $data['status'] ?? PaymentStatus::Paid,
            'due_at' => isset($data['due_at']) ? Carbon::parse((string) $data['due_at']) : null,
            'paid_at' => isset($data['paid_at']) ? Carbon::parse((string) $data['paid_at']) : now(),
            'method' => $method,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
