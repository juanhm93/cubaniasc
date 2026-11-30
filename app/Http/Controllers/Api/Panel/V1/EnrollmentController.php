<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\Enrollments\ListStudentEnrollments;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexEnrollmentsRequest;
use App\Http\Resources\Panel\V1\StudentEnrollmentRowResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class EnrollmentController extends Controller
{
    /**
     * Enrollments of the user's company courses (the students table), newest first.
     */
    public function index(IndexEnrollmentsRequest $request, ListStudentEnrollments $enrollments): AnonymousResourceCollection
    {
        return StudentEnrollmentRowResource::collection(
            $enrollments->execute($request->user()?->company_id, $request->filters(), $request->perPage()),
        );
    }
}
