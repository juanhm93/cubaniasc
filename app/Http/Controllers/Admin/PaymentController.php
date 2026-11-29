<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    /**
     * Payments workspace shell: month picker, tab and highlighted pre-registration.
     * The tables load from the panel API (`panel.v1.payments.students`,
     * `panel.v1.pre-registrations.index`) and payments are recorded with `panel.v1.payments.store`.
     */
    public function index(Request $request): Response
    {
        $monthKey = $request->query('month');

        if (! is_string($monthKey) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthKey)) {
            $monthKey = now()->format('Y-m');
        }

        $calendarMonths = [];

        for ($m = 1; $m <= 12; $m++) {
            $calendarMonths[] = [
                'value' => str_pad((string) $m, 2, '0', STR_PAD_LEFT),
                'label' => ucfirst(Carbon::createFromDate(2000, $m, 1)->locale('es')->translatedFormat('F')),
            ];
        }

        $yearStart = (int) now()->year;
        $calendarYears = [];

        for ($y = $yearStart; $y <= $yearStart + 2; $y++) {
            $calendarYears[] = [
                'value' => (string) $y,
                'label' => (string) $y,
            ];
        }

        $selectedTab = $request->query('tab');

        if (! is_string($selectedTab) || ! in_array($selectedTab, ['alumnos', 'mas'], true)) {
            $selectedTab = 'alumnos';
        }

        $highlightedPreRegistrationId = $request->query('preRegistration');
        $highlightedPreRegistrationId = is_numeric($highlightedPreRegistrationId)
            ? (int) $highlightedPreRegistrationId
            : null;

        return Inertia::render('admin/payments', [
            'calendarMonths' => $calendarMonths,
            'calendarYears' => $calendarYears,
            'selectedMonth' => $monthKey,
            'selectedTab' => $selectedTab,
            'highlightedPreRegistrationId' => $highlightedPreRegistrationId,
        ]);
    }
}
