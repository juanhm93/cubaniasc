<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1\Concerns;

use Carbon\CarbonImmutable;

/**
 * Attendance is marked by class day (`YYYY-MM-DD`), up to today in the academy's timezone.
 */
trait ValidatesAttendanceDate
{
    /**
     * @return array<int, string>
     */
    protected function attendanceDateRules(): array
    {
        return [
            'required',
            'date_format:Y-m-d',
            'before_or_equal:'.CarbonImmutable::now((string) config('cubania.timezone', config('app.timezone')))->toDateString(),
        ];
    }

    public function attendanceDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->validated('date'));
    }
}
