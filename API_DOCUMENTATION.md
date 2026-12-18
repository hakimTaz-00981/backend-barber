# Hafer Barber Shop — API Documentation

**Base URL:** `http://localhost/barberkim/public/api/v1`  
**Auth:** Bearer Token (Sanctum) — sertakan di header: `Authorization: Bearer {token}`  
**Response Format:** JSON `{ success, message, data }`

---

## 🔐 Authentication

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| POST | `/auth/register` | ❌ | Registrasi customer baru |
| POST | `/auth/login` | ❌ | Login semua role |
| GET | `/auth/profile` | ✅ | Profil user login |
| POST | `/auth/profile` | ✅ | Update profil (form-data) |
| POST | `/auth/change-password` | ✅ | Ganti password |
| POST | `/auth/fcm-token` | ✅ | Update FCM token |
| POST | `/auth/logout` | ✅ | Logout |

**Register Body:**
```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "phone": "081234567890",
  "password": "password123",
  "password_confirmation": "password123",
  "gender": "male",
  "fcm_token": "device_fcm_token_here"
}
```

---

## 💈 Barbers

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/barbers` | ❌ | Daftar semua barber |
| GET | `/barbers/{id}` | ❌ | Detail barber + jadwal + review |
| GET | `/barbers/{id}/calendar?month=2026-12` | ❌ | Kalender ketersediaan (per bulan) |
| GET | `/barbers/{id}/slots?date=2026-12-20` | ❌ | Slot booking tersedia per tanggal |
| POST | `/barbers/{id}/schedule` | ✅ Barber/Admin | Set jadwal mingguan |
| POST | `/barbers/{id}/calendar` | ✅ Barber/Admin | Set hari libur/khusus |

**Calendar Response:**
```json
{
  "date": "2026-12-20",
  "status": "available",
  "start_time": "09:00:00",
  "end_time": "18:00:00",
  "source": "schedule"
}
```
**Status values:** `available` | `day_off` | `holiday` | `fully_booked`

---

## ✂️ Services (Layanan)

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/services/categories` | ❌ | Kategori + layanan |
| GET | `/services` | ❌ | Semua layanan (`?category_id=1&search=fade`) |
| GET | `/services/{id}` | ❌ | Detail layanan |
| POST | `/services` | ✅ Admin | Tambah layanan |
| PUT | `/services/{id}` | ✅ Admin | Update layanan |
| DELETE | `/services/{id}` | ✅ Admin | Hapus layanan |

---

## 📅 Booking

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| POST | `/bookings` | ✅ Customer | Buat booking baru |
| GET | `/bookings/my` | ✅ Customer | Riwayat booking (`?status=pending`) |
| GET | `/bookings/{id}` | ✅ | Detail booking |
| POST | `/bookings/{id}/cancel` | ✅ Customer | Batalkan booking |
| POST | `/bookings/{id}/confirm` | ✅ Barber/Admin | Konfirmasi booking |
| POST | `/bookings/{id}/complete` | ✅ Barber/Admin | Selesaikan booking |
| POST | `/bookings/{id}/review` | ✅ Customer | Beri ulasan (hanya booking completed) |
| GET | `/manage/bookings` | ✅ Barber/Admin | Semua booking (dengan filter) |

**Create Booking Body:**
```json
{
  "barber_id": 2,
  "booking_slot_id": 5,
  "service_ids": [1, 6],
  "notes": "Tolong fade yang rapi ya",
  "payment_method": "cash"
}
```

**Booking Status Flow:**
```
pending → confirmed → in_progress → completed
       ↘ cancelled
```

---

## 🛒 Products (Produk)

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/products/categories` | ❌ | Kategori produk |
| GET | `/products/featured` | ❌ | Produk unggulan |
| GET | `/products` | ❌ | Semua produk (filter + pagination) |
| GET | `/products/{id}` | ❌ | Detail produk + galeri + review |
| POST | `/products` | ✅ Admin | Tambah produk |
| PUT | `/products/{id}` | ✅ Admin | Update produk |
| DELETE | `/products/{id}` | ✅ Admin | Hapus produk |

**Query Params `/products`:**
- `category_id`, `brand`, `search`, `featured=1`
- `sort_by`: `newest` | `price_asc` | `price_desc` | `popular`
- `per_page` (default 12)

---

## 📦 Orders (Pembelian Produk)

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| POST | `/orders` | ✅ Customer | Buat order baru |
| GET | `/orders/my` | ✅ Customer | Riwayat order (`?status=pending`) |
| GET | `/orders/{id}` | ✅ | Detail order |
| POST | `/orders/{id}/cancel` | ✅ Customer | Batalkan order |
| POST | `/orders/{id}/payment-proof` | ✅ Customer | Upload bukti bayar |
| PATCH | `/orders/{id}/status` | ✅ Admin | Update status order |
| GET | `/manage/orders` | ✅ Admin | Semua order |

**Create Order Body:**
```json
{
  "items": [
    { "product_id": 3, "quantity": 1 },
    { "product_id": 6, "quantity": 2 }
  ],
  "delivery_type": "pickup",
  "payment_method": "transfer",
  "voucher_code": "HAFER10",
  "notes": "Tolong dikemas rapi"
}
```

---

## 🎟️ Voucher

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/vouchers/active` | ❌ | Promo voucher aktif |
| POST | `/vouchers/validate` | ❌ | Validasi kode voucher |
| GET | `/vouchers` | ✅ Admin | Semua voucher |
| POST | `/vouchers` | ✅ Admin | Buat voucher |
| PUT | `/vouchers/{id}` | ✅ Admin | Update voucher |
| DELETE | `/vouchers/{id}` | ✅ Admin | Hapus voucher |

---

## 🔔 Notifikasi (FCM)

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/notifications` | ✅ | Daftar notifikasi (`?unread=1`) |
| POST | `/notifications/{id}/read` | ✅ | Tandai dibaca |
| POST | `/notifications/mark-all-read` | ✅ | Semua dibaca |
| DELETE | `/notifications/{id}` | ✅ | Hapus notifikasi |
| POST | `/notifications/broadcast` | ✅ Admin | Broadcast ke semua user |

**FCM otomatis dikirim saat:**
- Booking baru masuk → notif ke barber
- Booking dikonfirmasi → notif ke customer
- Booking dibatalkan → notif ke pihak terkait
- Order dikonfirmasi → notif ke customer
- Order dikirim → notif ke customer

---

## 📊 Dashboard

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| GET | `/dashboard/admin` | ✅ Admin | Statistik lengkap + grafik |
| GET | `/dashboard/barber` | ✅ Barber | Statistik barber + upcoming booking |
| GET | `/dashboard/customer` | ✅ Customer | Statistik customer |

---

## 👤 Roles & Akses

| Role | Akses |
|------|-------|
| `customer` | Register, booking, order, review, notifikasi |
| `barber` | Konfirmasi/selesaikan booking, kelola jadwal, dashboard barber |
| `admin` | Full access semua endpoint |

---

## 📋 Akun Default (Development)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@haferbarber.com | password123 |
| Barber | hafer@haferbarber.com | password123 |
| Barber | rizky@haferbarber.com | password123 |
| Customer | budi@example.com | password123 |

---

## ⚙️ Setup FCM

1. Buka [Firebase Console](https://console.firebase.google.com)
2. Buat project → Project Settings → Cloud Messaging
3. Copy **Server Key**
4. Isi di `.env`: `FCM_SERVER_KEY=your_server_key_here`
