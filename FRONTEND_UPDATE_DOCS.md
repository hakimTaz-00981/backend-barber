# Hafer Barber Shop — Frontend Update Documentation
> Versi update: Desember 2026  
> Untuk developer **React Native Expo**

---

## Ringkasan Perubahan

Tidak ada perubahan pada endpoint URL atau struktur request. Semua perubahan terjadi di **logika backend** dan **admin panel**. Yang perlu diperhatikan frontend adalah perubahan **perilaku response**, **validasi baru**, dan **alur status** yang sekarang lebih ketat.

---

## 1. Booking — Perubahan Perilaku

### 1.1 Status Flow Lebih Ketat

Backend admin kini menerapkan validasi transisi status yang ketat. Dari sisi **customer**, yang perlu diperhatikan:

```
pending  →  confirmed  →  in_progress  →  completed
        ↘  cancelled                ↗
           (hanya dari pending/confirmed)
```

**Pembatalan hanya bisa dilakukan saat status `pending` atau `confirmed`.**  
Jika customer mencoba batalkan saat status sudah `in_progress` atau `completed`, response akan:

```json
{
  "success": false,
  "message": "Booking dengan status in_progress tidak dapat dibatalkan."
}
```

**Implementasi di Expo — tampilkan tombol batal secara kondisional:**

```typescript
// utils/booking.ts
export const canCancelBooking = (status: BookingStatus): boolean => {
  return ['pending', 'confirmed'].includes(status);
};

export const canReviewBooking = (status: BookingStatus, hasReview: boolean): boolean => {
  return status === 'completed' && !hasReview;
};
```

```tsx
// BookingDetailScreen.tsx
{canCancelBooking(booking.status) && (
  <TouchableOpacity onPress={handleCancel} style={styles.cancelBtn}>
    <Text>Batalkan Booking</Text>
  </TouchableOpacity>
)}

{canReviewBooking(booking.status, !!booking.review) && (
  <TouchableOpacity onPress={handleReview} style={styles.reviewBtn}>
    <Text>Beri Ulasan</Text>
  </TouchableOpacity>
)}
```

### 1.2 Field `no_show` Ditambahkan

Admin sekarang bisa menandai booking sebagai `no_show`. Frontend harus menangani status baru ini di UI.

**Update TypeScript type:**

```typescript
// Sebelum
export type BookingStatus = 
  'pending' | 'confirmed' | 'in_progress' | 'completed' | 'cancelled';

// Sesudah — tambahkan no_show
export type BookingStatus = 
  'pending' | 'confirmed' | 'in_progress' | 'completed' | 'cancelled' | 'no_show';
```

**Update label dan warna:**

```typescript
// utils/statusConfig.ts
export const bookingStatusConfig: Record<BookingStatus, { label: string; color: string; bgColor: string }> = {
  pending:     { label: 'Menunggu',      color: '#D97706', bgColor: '#FEF3C7' },
  confirmed:   { label: 'Dikonfirmasi', color: '#2563EB', bgColor: '#DBEAFE' },
  in_progress: { label: 'Berlangsung',  color: '#7C3AED', bgColor: '#EDE9FE' },
  completed:   { label: 'Selesai',      color: '#059669', bgColor: '#D1FAE5' },
  cancelled:   { label: 'Dibatalkan',   color: '#DC2626', bgColor: '#FEE2E2' },
  no_show:     { label: 'Tidak Hadir',  color: '#6B7280', bgColor: '#F3F4F6' }, // ← BARU
};
```

### 1.3 `payment_status` Otomatis `paid` Saat Complete

Ketika admin menyelesaikan booking (`status = completed`), backend **otomatis** mengubah `payment_status` menjadi `paid` dan mengisi `payment_method`.

**Implikasi:**  
Jika booking sudah `completed`, tampilkan konfirmasi bahwa pembayaran sudah lunas tanpa perlu cek manual.

```typescript
const isPaymentDone = (booking: Booking): boolean => {
  return booking.status === 'completed' || booking.payment_status === 'paid';
};
```

---

## 2. Order — Perubahan Validasi & Alur

### 2.1 Transisi Status Order Lebih Ketat

Backend admin menerapkan urutan status yang wajib diikuti. Dari sisi **customer**, pembatalan hanya bisa dilakukan saat `pending` atau `confirmed`.

```
pending → confirmed → processing → shipped → delivered
       ↘ cancelled (hanya dari pending/confirmed)
         returned  (hanya dari delivered)
```

**Update kondisi tampilan tombol batal:**

```typescript
export const canCancelOrder = (status: OrderStatus): boolean => {
  return ['pending', 'confirmed'].includes(status);
};

export const isOrderActive = (status: OrderStatus): boolean => {
  return ['pending', 'confirmed', 'processing', 'shipped'].includes(status);
};

export const isOrderFinished = (status: OrderStatus): boolean => {
  return ['delivered', 'cancelled', 'returned'].includes(status);
};
```

### 2.2 Stok Dikembalikan Otomatis Saat Cancel

Ketika order dibatalkan (dari customer lewat API **atau** dari admin panel), stok produk dikembalikan otomatis. Tidak ada action tambahan yang diperlukan dari frontend.

**Namun** — setelah cancel berhasil, **refresh data produk** agar stok tampil terkini:

```typescript
const handleCancelOrder = async (orderId: number) => {
  try {
    await orderService.cancel(orderId, reason);
    
    // Refresh order list
    await fetchMyOrders();
    
    // Refresh produk yang terkait (agar stok updated)
    queryClient.invalidateQueries(['products']); // jika pakai React Query
    
    showAlert('success', 'Pesanan berhasil dibatalkan. Stok produk dikembalikan.');
  } catch (error) {
    handleApiError(error);
  }
};
```

### 2.3 `confirmed_at` Diisi Saat Konfirmasi Bayar

Ketika admin mengkonfirmasi pembayaran (`payment_status = paid`), backend juga mengubah status dari `pending` → `confirmed` dan mengisi `confirmed_at`.

**Pantau perubahan ini di detail order:**

```typescript
// Tampilkan timeline order
interface OrderTimeline {
  label: string;
  timestamp: string | null;
  done: boolean;
}

const buildOrderTimeline = (order: Order): OrderTimeline[] => [
  { label: 'Pesanan Dibuat',          timestamp: order.created_at,   done: true },
  { label: 'Pembayaran Dikonfirmasi', timestamp: order.paid_at,       done: !!order.paid_at },
  { label: 'Dikonfirmasi',            timestamp: order.confirmed_at,  done: !!order.confirmed_at },
  { label: 'Dikirim',                 timestamp: order.shipped_at,    done: !!order.shipped_at },
  { label: 'Diterima',                timestamp: order.delivered_at,  done: !!order.delivered_at },
];
```

---

## 3. Produk — Validasi Baru

### 3.1 `discount_price` Harus Lebih Kecil dari `price`

Validasi ini sekarang aktif di backend. Jika ada form edit produk di sisi customer (misalnya wishlist dengan info harga), tidak ada perubahan di sisi konsumsi. Namun jika frontend menampilkan persentase diskon, pastikan kalkulasi benar:

```typescript
// utils/product.ts
export const getDiscountPercent = (price: number, discountPrice: number | null): number => {
  if (!discountPrice || discountPrice >= price) return 0;
  return Math.round((price - discountPrice) / price * 100);
};

export const getFinalPrice = (product: Product): number => {
  return product.discount_price ?? product.price;
};
```

### 3.2 Field `is_in_stock` — Gunakan Ini untuk Guard

Field `is_in_stock` sudah ada di response sebelumnya. Pastikan digunakan untuk disable tombol "Beli" jika stok habis:

```typescript
// ProductCard.tsx
const isAvailable = product.is_in_stock && product.is_active;

<TouchableOpacity
  onPress={() => addToCart(product)}
  disabled={!isAvailable}
  style={[styles.buyBtn, !isAvailable && styles.disabledBtn]}
>
  <Text>{isAvailable ? 'Beli Sekarang' : 'Stok Habis'}</Text>
</TouchableOpacity>
```

### 3.3 Stok Bisa Berubah Sewaktu-waktu

Admin panel sekarang punya fitur **tambah stok cepat** langsung dari tabel. Stok bisa berubah kapan saja dari sisi admin. Rekomendasi:

- Jangan cache stok di local storage lebih dari **5 menit**
- Re-fetch stok saat user membuka halaman detail produk
- Validasi stok di sisi client sebelum submit order sebagai UX hint, tapi **jangan andalkan validasi client** — backend tetap yang final

```typescript
// Contoh: re-fetch saat screen focus
useFocusEffect(
  useCallback(() => {
    fetchProductDetail(productId);
  }, [productId])
);
```

---

## 4. Notifikasi FCM — Event Baru

Backend admin panel sekarang mengirim FCM di lebih banyak kondisi. Pastikan handler notifikasi di Expo menangani semua type berikut:

| Type | Trigger | Penerima |
|------|---------|----------|
| `booking_confirmed` | Admin konfirmasi booking | Customer |
| `booking_cancelled` | Admin/customer batalkan booking | Customer/Barber |
| `booking_reminder` | — (belum aktif) | Customer |
| `order_confirmed` | Customer buat order baru | Customer |
| `order_shipped` | Admin update status → shipped | Customer |
| `new_booking` | Customer buat booking baru | Barber |
| `promo` | Admin broadcast | Semua / per role |
| `announcement` | Admin broadcast | Semua / per role |
| `reminder` | Admin broadcast | Semua / per role |
| `update` | Admin broadcast | Semua / per role |

**Setup handler di Expo:**

```typescript
// notifications/handler.ts
import * as Notifications from 'expo-notifications';
import { router } from 'expo-router';

export const setupNotificationHandler = () => {
  // Handler saat app foreground
  Notifications.addNotificationReceivedListener((notification) => {
    const { type, booking_code, order_code } = notification.request.content.data as any;
    console.log('FCM received:', type);
    // Update badge count, refresh list, dsb
  });

  // Handler saat user tap notifikasi
  Notifications.addNotificationResponseReceivedListener((response) => {
    const data = response.notification.request.content.data as any;
    
    switch (data.type) {
      case 'booking_confirmed':
      case 'booking_cancelled':
      case 'new_booking':
      case 'booking_reminder':
        if (data.booking_code) {
          router.push(`/bookings/${data.booking_code}`);
        }
        break;
        
      case 'order_confirmed':
      case 'order_shipped':
        if (data.order_code) {
          router.push(`/orders/${data.order_code}`);
        }
        break;
        
      case 'promo':
      case 'announcement':
        router.push('/notifications');
        break;
    }
  });
};
```

**Daftarkan token FCM saat login:**

```typescript
// services/authService.ts
import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';

const getFcmToken = async (): Promise<string | null> => {
  if (!Device.isDevice) return null;
  
  const { status } = await Notifications.requestPermissionsAsync();
  if (status !== 'granted') return null;
  
  const token = await Notifications.getExpoPushTokenAsync({
    projectId: 'YOUR_EXPO_PROJECT_ID',
  });
  
  return token.data;
};

export const login = async (email: string, password: string) => {
  const fcmToken = await getFcmToken();
  
  const { data } = await api.post('/auth/login', {
    email,
    password,
    fcm_token: fcmToken, // ← kirim setiap login
  });
  
  await AsyncStorage.setItem('auth_token', data.data.token);
  return data;
};
```

---

## 5. Penanganan Error — Pola Baru

Backend sekarang mengembalikan pesan error yang lebih deskriptif dengan HTML `<strong>` tags (untuk admin panel). Pastikan frontend **strip HTML** sebelum ditampilkan ke user:

```typescript
// utils/error.ts
export const stripHtml = (html: string): string => {
  return html.replace(/<[^>]*>/g, '');
};

export const handleApiError = (error: any): string => {
  if (error.response?.data) {
    const { message, errors } = error.response.data;
    
    if (errors) {
      // Validasi error — ambil error pertama
      const firstKey = Object.keys(errors)[0];
      return stripHtml(errors[firstKey][0]);
    }
    
    return stripHtml(message || 'Terjadi kesalahan.');
  }
  
  if (error.message === 'Network Error') {
    return 'Tidak ada koneksi internet. Periksa jaringan Anda.';
  }
  
  return 'Terjadi kesalahan. Silakan coba lagi.';
};
```

**Contoh penggunaan:**

```typescript
const handleCreateBooking = async () => {
  try {
    setLoading(true);
    const result = await bookingService.create(payload);
    showToast('success', 'Booking berhasil dibuat!');
    router.push(`/bookings/${result.booking_code}`);
  } catch (error: any) {
    const message = handleApiError(error);
    showToast('error', message);
  } finally {
    setLoading(false);
  }
};
```

---

## 6. Checklist Update Frontend

Pastikan semua item ini sudah diimplementasikan sebelum release:

### Booking
- [ ] Tambahkan status `no_show` ke `BookingStatus` type
- [ ] Update label dan warna untuk `no_show`
- [ ] Tombol batal hanya tampil untuk status `pending` dan `confirmed`
- [ ] Tombol review hanya tampil untuk status `completed` tanpa review
- [ ] Gunakan `payment_status === 'paid'` untuk tampilkan "Sudah Lunas"

### Order
- [ ] Tombol batal hanya tampil untuk status `pending` dan `confirmed`
- [ ] Refresh produk setelah order dibatalkan (stok berubah)
- [ ] Tampilkan timeline order dengan semua timestamp
- [ ] Handle `confirmed_at` yang bisa diisi bersamaan dengan konfirmasi bayar

### Produk
- [ ] Gunakan `is_in_stock` untuk disable tombol beli
- [ ] Gunakan `has_discount` untuk tampilkan badge diskon
- [ ] Kalkulasi persen diskon dari `price` dan `discount_price`
- [ ] Re-fetch stok saat screen focus (hindari data stok stale)

### Notifikasi
- [ ] Handle semua 8 notification types
- [ ] Deep link ke halaman booking/order yang relevan
- [ ] Kirim FCM token saat login dan saat token refresh

### Error Handling
- [ ] Strip HTML dari pesan error sebelum tampilkan ke user
- [ ] Handle `422` validasi dengan tampilkan field error yang relevan
- [ ] Handle `403` untuk akses tidak diizinkan

---

## 7. Response Shape — Tidak Ada Perubahan

Semua response shape tetap sama. Tidak ada field baru yang ditambahkan ke response API. Perubahan hanya pada **logika validasi** dan **perilaku state machine** di backend.

Field yang sudah ada dan sekarang lebih aktif digunakan:

| Field | Model | Kapan Diisi |
|-------|-------|-------------|
| `confirmed_at` | Booking | Saat admin konfirmasi |
| `completed_at` | Booking | Saat admin tandai selesai |
| `cancelled_at` | Booking/Order | Saat dibatalkan |
| `cancellation_reason` | Booking/Order | Jika ada alasan pembatalan |
| `payment_status` | Booking | Otomatis `paid` saat complete |
| `paid_at` | Order | Saat admin konfirmasi bayar |
| `confirmed_at` | Order | Otomatis saat konfirmasi bayar |
| `shipped_at` | Order | Saat admin update ke shipped |
| `delivered_at` | Order | Saat admin update ke delivered |

---

## 8. Environment & Base URL

```typescript
// config/api.ts
const BASE_URL = __DEV__
  ? 'http://192.168.1.X/barberkim/public/api/v1'  // Development (IP mesin lokal)
  : 'https://your-production-domain.com/api/v1';   // Production

export default BASE_URL;
```

> Ganti `192.168.1.X` dengan IP mesin yang menjalankan Laragon. Cek dengan `ipconfig` di CMD.

---

*Hafer Barber Shop — Backend v2.0 | Desember 2026*
