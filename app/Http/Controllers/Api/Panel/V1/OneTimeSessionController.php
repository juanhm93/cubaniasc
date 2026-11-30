<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\OneTimeSessions\ListOneTimeSessions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexOneTimeSessionsRequest;
use App\Http\Resources\Panel\V1\OneTimeSessionRowResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OneTimeSessionController extends Controller
{
    /**
     * Special classes (workshops, private classes and events) of the user's company, newest start first.
     */
    public function index(IndexOneTimeSessionsRequest $request, ListOneTimeSessions $sessions): AnonymousResourceCollection
    {
        return OneTimeSessionRowResource::collection(
            $sessions->execute($request->user()?->company_id, $request->filters(), $request->perPage()),
        );
    }
}
