<?php

namespace App\Http\Controllers;

use App\Actions\SaveOrganizationAction;
use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $organization = Organization::query()
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json([
            'organization' => $organization,
        ]);
    }

    public function store(StoreOrganizationRequest $request, SaveOrganizationAction $action): JsonResponse
    {
        $organization = $action->execute($request->user(), $request->validated('url'));

        return response()->json([
            'organization' => $organization,
        ]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $organization = Organization::query()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $organization->forceFill([
            'parse_status' => 'pending',
            'parse_error' => null,
        ])->save();

        \App\Jobs\ParseYandexOrganizationJob::dispatch($organization->id);

        return response()->json([
            'organization' => $organization->refresh(),
        ]);
    }
}
