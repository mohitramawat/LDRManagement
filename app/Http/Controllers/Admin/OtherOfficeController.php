<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOtherOfficeRequest;
use App\Http\Requests\Admin\UpdateOtherOfficeRequest;
use App\Models\OtherOffice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtherOfficeController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', OtherOffice::class);

        $query = OtherOffice::query()->orderBy('office_name');

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where('office_name', 'like', "%{$term}%");
        }

        $offices = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['other_offices' => $offices]);
        }

        return view('admin.other-offices.index', [
            'otherOffices' => $offices,
        ]);
    }

    public function store(StoreOtherOfficeRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', OtherOffice::class);

        $office = OtherOffice::create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
            'is_settled' => false,
        ]);

        return $this->actionResponse($request, ['other_office' => $office], 'Other office created.', 201);
    }

    public function update(UpdateOtherOfficeRequest $request, OtherOffice $otherOffice): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $otherOffice);

        $otherOffice->update($request->validated());

        return $this->actionResponse($request, ['other_office' => $otherOffice->fresh()], 'Other office updated.');
    }
}
