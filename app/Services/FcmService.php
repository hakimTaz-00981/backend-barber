<?php

namespace App\Services;

use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    private string $serverKey;
    private string $fcmUrl = 'https://fcm.googleapis.com/fcm/send';

    public function __construct()
    {
        $this->serverKey = config('services.fcm.server_key', '');
    }

    /**
     * Kirim notifikasi ke satu user.
     */
    public function sendToUser(
        User   $user,
        string $title,
        string $body,
        string $type,
        array  $data = []
    ): bool {
        // Simpan ke database terlebih dahulu
        $notification = PushNotification::create([
            'user_id' => $user->id,
            'title'   => $title,
            'body'    => $body,
            'type'    => $type,
            'data'    => $data,
            'sent_at' => now(),
        ]);

        if (empty($user->fcm_token)) {
            return false;
        }

        return $this->dispatch($user->fcm_token, $title, $body, array_merge($data, [
            'notification_id' => $notification->id,
            'type'            => $type,
        ]));
    }

    /**
     * Kirim notifikasi ke banyak user sekaligus (multicast).
     */
    public function sendToMultiple(
        array  $users,
        string $title,
        string $body,
        string $type,
        array  $data = []
    ): void {
        foreach ($users as $user) {
            $this->sendToUser($user, $title, $body, $type, $data);
        }
    }

    /**
     * Dispatch ke FCM API.
     */
    private function dispatch(string $token, string $title, string $body, array $data): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->serverKey,
                'Content-Type'  => 'application/json',
            ])->post($this->fcmUrl, [
                'to'           => $token,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                    'sound' => 'default',
                ],
                'data'         => $data,
                'priority'     => 'high',
            ]);

            if (! $response->successful()) {
                Log::warning('FCM send failed', [
                    'token'    => substr($token, 0, 20) . '...',
                    'status'   => $response->status(),
                    'response' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('FCM exception: ' . $e->getMessage());
            return false;
        }
    }

    // ─── Preset Messages ──────────────────────────────────────

    public function bookingConfirmed(User $customer, string $bookingCode): void
    {
        $this->sendToUser(
            $customer,
            'Booking Dikonfirmasi! ✅',
            "Booking #{$bookingCode} Anda telah dikonfirmasi. Sampai jumpa!",
            'booking_confirmed',
            ['booking_code' => $bookingCode]
        );
    }

    public function bookingCancelled(User $customer, string $bookingCode, string $reason = ''): void
    {
        $this->sendToUser(
            $customer,
            'Booking Dibatalkan ❌',
            "Booking #{$bookingCode} telah dibatalkan." . ($reason ? " Alasan: {$reason}" : ''),
            'booking_cancelled',
            ['booking_code' => $bookingCode]
        );
    }

    public function bookingReminder(User $customer, string $bookingCode, string $time): void
    {
        $this->sendToUser(
            $customer,
            'Reminder Booking ⏰',
            "Booking Anda #{$bookingCode} pada pukul {$time} sudah semakin dekat!",
            'booking_reminder',
            ['booking_code' => $bookingCode]
        );
    }

    public function orderConfirmed(User $customer, string $orderCode): void
    {
        $this->sendToUser(
            $customer,
            'Pesanan Dikonfirmasi 🛒',
            "Pesanan #{$orderCode} Anda sedang diproses.",
            'order_confirmed',
            ['order_code' => $orderCode]
        );
    }

    public function orderShipped(User $customer, string $orderCode): void
    {
        $this->sendToUser(
            $customer,
            'Pesanan Dikirim 🚚',
            "Pesanan #{$orderCode} sedang dalam pengiriman.",
            'order_shipped',
            ['order_code' => $orderCode]
        );
    }

    public function newBookingAlert(User $barber, string $bookingCode, string $customerName): void
    {
        $this->sendToUser(
            $barber,
            'Booking Baru Masuk! 💈',
            "Ada booking baru dari {$customerName}. Kode: #{$bookingCode}",
            'new_booking',
            ['booking_code' => $bookingCode]
        );
    }
}
