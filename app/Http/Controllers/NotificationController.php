<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, Notification $notification): JsonResponse
    {
        abort_if(!auth()->check(), 403);
        abort_if((int) $notification->user_id !== (int) auth()->id(), 403);

        if (!$notification->read_at) {
            $notification->update(['read_at' => now('Asia/Kuala_Lumpur')]);
        }

        return response()->json(['ok' => true]);
    }
}
