<?php

namespace App\Http\Controllers;

use App\Services\SlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HoldController extends Controller
{
    protected SlotService $slotService;

    public function __construct(SlotService $slotService)
    {
        $this->slotService = $slotService;
    }

    /**
     * Create a hold for a slot.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function store(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'idempotency_key' => 'required|string',
        ]);

        $hold = $this->slotService->makeHold($id, $request->input('idempotency_key'));

        return response()->json($hold, 201);
    }

    /**
     * Confirm a hold.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function confirm(int $id): JsonResponse
    {
        $hold = $this->slotService->confirmHold($id);

        return response()->json($hold);
    }

    /**
     * Cancel/delete a hold.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $hold = $this->slotService->cancelHold($id);

        return response()->json($hold);
    }
}

