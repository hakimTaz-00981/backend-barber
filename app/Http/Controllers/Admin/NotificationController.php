<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    public function index()
    {
        $notifications = PushNotification::with('user:id,name,role')
            ->latest()
            ->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function broadcast(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:100',
            'body'        => 'required|string|max:500',
            'type'        => 'required|string|max:50',
            'target_role' => 'nullable|in:customer,barber,all',
        ]);

        $query = User::where('is_active', true);
        $role  = $request->target_role ?? 'all';
        if ($role !== 'all') $query->where('role', $role);

        $users = $query->get();
        $this->fcm->sendToMultiple($users->all(), $request->title, $request->body, $request->type);

        return back()->with('success', 'Notifikasi dikirim ke ' . $users->count() . ' user.');
    }
}
