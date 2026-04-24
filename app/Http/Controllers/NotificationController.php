<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $notifs = Notification::where('utilisateur_id', $request->user()->id)
            ->when($request->non_lues, fn($q) => $q->where('lu', false))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($notifs);
    }

    public function marquerLu(Request $request, int $id): JsonResponse
    {
        $this->notifications->marquerLu($id, $request->user()->id);
        return response()->json(['message' => 'Notification marquée comme lue.']);
    }

    public function marquerTousLus(Request $request): JsonResponse
    {
        $count = $this->notifications->marquerTousLus($request->user()->id);
        return response()->json(['message' => "{$count} notifications marquées comme lues."]);
    }
}