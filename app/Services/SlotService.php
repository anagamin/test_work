<?php

namespace App\Services;

use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SlotService
{
    /**
     * Get all slots from the database with caching.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllSlots()
    {
        return Cache::remember('slots_all', 10, function () {
            return Slot::all();
        });
    }

    /**
     * Create a new hold for a slot.
     *
     * @param int $slotId
     * @param string $idempotenceKey
     * @return Hold
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function makeHold(int $slotId, string $idempotenceKey): Hold
    {
        // Check if idempotenceKey already exists
        $existingHold = Hold::where('idempotency_key', $idempotenceKey)->first();
        if ($existingHold) {
            return $existingHold;
        }

        // Check if slot exists
        $slot = Slot::find($slotId);
        if (!$slot) {
            abort(404, 'Slot not found');
        }

        // Check if slot has remaining capacity
        if ($slot->remaining <= 0) {
            abort(409, 'Slot has no remaining capacity');
        }

        // Create new hold with status 'held' and expires_at 5 minutes from now
        return Hold::create([
            'idempotency_key' => $idempotenceKey,
            'slot_id' => $slotId,
            'status' => 'held',
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    /**
     * Confirm a hold.
     *
     * @param int $holdId
     * @return Hold
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function confirmHold(int $holdId): Hold
    {
        // Check if hold exists
        $hold = Hold::find($holdId);
        if (!$hold) {
            abort(404, 'Hold not found');
        }

        // If hold status is already confirmed, return the hold model
        if ($hold->status === 'confirmed') {
            return $hold;
        }

        // If hold status is cancelled, return the hold model
        if ($hold->status === 'cancelled') {
            return $hold;
        }

        // Open transaction
        return DB::transaction(function () use ($hold) {
            // Select slot by slot_id, locking by update
            $slot = Slot::where('id', $hold->slot_id)->lockForUpdate()->first();

            // Check if remaining > 0
            if ($slot->remaining <= 0) {
                abort(409, 'Slot has no remaining capacity');
            }

            // If hold status == 'held', decrement slot remaining
            if ($hold->status === 'held') {
                $slot->decrement('remaining');
            }

            // Change hold status to confirmed
            $hold->status = 'confirmed';
            $hold->save();

            // Remove slots cache
            Cache::forget('slots_all');

            return $hold;
        });
    }

    /**
     * Cancel a hold.
     *
     * @param int $holdId
     * @return Hold
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function cancelHold(int $holdId): Hold
    {
        // Check if hold exists by id
        $hold = Hold::find($holdId);
        if (!$hold) {
            abort(404, 'Hold not found');
        }

        // If hold status is already cancelled, return the hold model
        if ($hold->status === 'cancelled') {
            return $hold;
        }

        // Open transaction
        return DB::transaction(function () use ($hold) {
            // Select slot by id, lock on update
            $slot = Slot::where('id', $hold->slot_id)->lockForUpdate()->first();

            // If hold status is confirmed, increment slot remaining
            if ($hold->status === 'confirmed') {
                $slot->increment('remaining');
            }

            // Change hold status to cancelled
            $hold->status = 'cancelled';
            $hold->save();

            // Forget cache for slots_all
            Cache::forget('slots_all');

            return $hold;
        });
    }
}

