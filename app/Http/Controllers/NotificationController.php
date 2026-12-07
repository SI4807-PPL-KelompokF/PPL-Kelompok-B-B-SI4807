<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Tampilkan pusat notifikasi lengkap untuk pengguna terautentikasi.
     *
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $query = $filter === 'unread'
            ? $user->unreadNotifications()
            : $user->notifications();

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();

        if ($request->wantsJson()) {
            return new JsonResponse([
                'unread_count' => $unreadCount,
                'filter' => $filter,
                'notifications' => $notifications->items(),
            ]);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
        ]);
    }

    /**
     * Tandai satu notifikasi milik pengguna sebagai sudah dibaca dan arahkan ke tautannya.
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function markAsRead(Request $request, string $id)
    {
        $user = Auth::user();
        $notification = $user->notifications()->where('id', $id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $targetUrl = $this->sanitizeRedirectUrl($notification->data['url'] ?? null);

        if ($request->wantsJson()) {
            return new JsonResponse([
                'ok' => true,
                'unread_count' => $user->unreadNotifications()->count(),
                'redirect_url' => $targetUrl,
            ]);
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Tandai seluruh notifikasi belum dibaca milik pengguna sebagai sudah dibaca.
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return new JsonResponse([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('status', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Pastikan tujuan redirect hanya mengarah ke path internal aplikasi yang aman.
     */
    private function sanitizeRedirectUrl(?string $url): string
    {
        $raw = trim((string) $url);
        if ($raw === '' || !str_starts_with($raw, '/') || str_starts_with($raw, '//')) {
            return route('notifications.index');
        }

        return $raw;
    }
}
