<?php

namespace App\Http\Controllers\Api;

use App\Domain\Notification\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 50), 100);

        $notificationsQuery = Notification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at');

        $notifications = $notificationsQuery->paginate($perPage);

        $unreadCount = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return $this->successResponse([
            'notifications' => $notifications->items(),
            'unread_count' => $unreadCount,
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
                'has_more' => $notifications->hasMorePages(),
            ],
        ], 'Notifications retrieved');
    }

    public function markRead(Request $request): JsonResponse
    {
        $ids = $request->input('ids');

        if ($request->has('ids') && $ids !== null) {
            if (!is_array($ids) || count($ids) === 0) {
                return $this->errorResponse('ID notifikasi tidak boleh kosong.', 400);
            }

            Notification::where('user_id', $request->user()->id)
                ->whereIn('id', $ids)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);

            return $this->successResponse(null, 'Notification marked as read');
        }

        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return $this->successResponse(null, 'All notifications marked as read');
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return $this->successResponse(['unread_count' => $count], 'Unread count');
    }
}
