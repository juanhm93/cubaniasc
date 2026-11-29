<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1;

use Carbon\CarbonImmutable;

class IndexPaymentStudentsRequest extends PanelIndexRequest
{
    protected function filterRules(): array
    {
        return [
            'month' => ['nullable', 'string', 'date_format:Y-m'],
        ];
    }

    /**
     * First day of the reference month (`YYYY-MM`), the current month when absent.
     */
    public function month(): CarbonImmutable
    {
        $month = $this->validated('month');

        return is_string($month)
            ? CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();
    }
}
