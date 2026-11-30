<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOneTimeSessionRequest;
use App\Models\OneTimeSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OneTimeSessionController extends Controller
{
    /**
     * Shell of the special classes list; the table loads from `GET /api/panel/v1/one-time-sessions`.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('admin/one-time-sessions/index', [
            'filters' => [
                'type' => $request->query('type'),
                'is_active' => $request->query('is_active'),
                'search' => $request->query('search'),
            ],
        ]);
    }

    /**
     * Creation form; places and teachers load from `options/places` and `options/teachers`.
     */
    public function create(): Response
    {
        return Inertia::render('admin/one-time-sessions/create');
    }

    public function store(StoreOneTimeSessionRequest $request): RedirectResponse
    {
        $companyId = $request->user()?->company_id;

        if ($companyId === null) {
            abort(403, 'Tu usuario debe estar asociado a una academia.');
        }

        $data = $request->validated();

        OneTimeSession::query()->create([
            'company_id' => $companyId,
            'place_id' => $data['place_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'type' => $data['type'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'is_active' => (bool) $data['is_active'],
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('admin.one-time-sessions.index');
    }
}
