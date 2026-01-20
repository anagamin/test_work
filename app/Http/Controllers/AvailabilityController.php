<?php

namespace App\Http\Controllers;

use App\Services\SlotService;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    protected SlotService $slotService;

    public function __construct(SlotService $slotService)
    {
        $this->slotService = $slotService;
    }

    /**
     * Get slots availability.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $slots = $this->slotService->getAllSlots();
        
        return response()->json($slots);
    }
}

