<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    /**
     * Notifikasi milik user yang login.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'per_page' => 'nullable|integer|min:5|max:50',
            'unread'   => 'nullable|boolean',
        ]);

        $notifications = PushNotification::where('user_id', $request->user()->id)
            ->when($request->boolean('unread'), fn($q) => $q->where('is_read', false))
            ->latest()
            ->paginate($request->per_page ?? 15);

        $unreadCount = PushNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $notifications,
        ]);
    }

    /**
     * Tandai notifikasi sebagai dibaca.
     */
    public function markRead(Request $request, PushNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sebagai dibaca.',
        ]);
    }

    /**
     * Tandai semua notifikasi sebagai dibaca.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        PushNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sebagai dibaca.',
        ]);
    }

    /**
     * Hapus notifikasi.
     */
    public function destroy(Request $request, PushNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi dihapus.',
        ]);
    }

    /**
     * Admin: broadcast notifikasi ke semua user / role tertentu.
     */
    public function broadcast(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:100',
            'body'        => 'required|string|max:500',
            'type'        => 'required|string|max:50',
            'target_role' => 'nullable|in:customer,barber,all',
            'data'        => 'nullable|array',
        ]);

        $query = \App\Models\User::where('is_active', true);
        $role  = $request->target_role ?? 'all';

        if ($role !== 'all') {
            $query->where('role', $role);
        }

        $users = $query->get();
        $this->fcm->sendToMultiple(
            $users->all(),
            $request->title,
            $request->body,
            $request->type,
            $request->data ?? []
        );

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi dikirim ke ' . $users->count() . ' user.',
        ]);
    }
}
