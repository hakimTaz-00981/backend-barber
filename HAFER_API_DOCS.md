# 💈 Hafer Barber Shop — API Documentation
> Untuk pengembangan **React Native Expo** (Mobile App)

---

## Daftar Isi

1. [Konfigurasi Dasar](#1-konfigurasi-dasar)
2. [Format Response Standar](#2-format-response-standar)
3. [Enum & Konstanta](#3-enum--konstanta)
4. [Auth](#4-auth)
5. [Barber & Kalender Kerja](#5-barber--kalender-kerja)
6. [Layanan (Services)](#6-layanan-services)
7. [Booking](#7-booking)
8. [Produk](#8-produk)
9. [Order (Pembelian Produk)](#9-order-pembelian-produk)
10. [Voucher](#10-voucher)
11. [Notifikasi](#11-notifikasi)
12. [Dashboard](#12-dashboard)
13. [TypeScript Types (Expo)](#13-typescript-types-expo)
14. [Contoh Implementasi Axios (Expo)](#14-contoh-implementasi-axios-expo)

---

## 1. Konfigurasi Dasar

```
Base URL  : http://<YOUR_IP>/barberkim/public/api/v1
Content-Type: application/json
Accept      : application/json
```

> Untuk Expo di device fisik, ganti `localhost` dengan IP mesin pengembang, contoh: `http://192.168.1.10/barberkim/public/api/v1`

**Header untuk endpoint yang butuh autentikasi:**
```
Authorization: Bearer {token}
```

Token didapat dari response `login` atau `register`, dan disimpan di `AsyncStorage` / `SecureStore`.

---

## 2. Format Response Standar

Semua endpoint mengembalikan format yang **konsisten**:

### ✅ Success
```json
{
  "success": true,
  "message": "Pesan sukses.",
  "data": { ... }
}
```

### ❌ Error
```json
{
  "success": false,
  "message": "Pesan error."
}
```

### ❌ Validasi Gagal (422)
```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": {
    "email": ["Email sudah terdaftar."],
    "password": ["Password minimal 8 karakter."]
  }
}
```

### 📄 Response Pagination
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [ ... ],
    "first_page_url": "...",
    "last_page": 5,
    "last_page_url": "...",
    "next_page_url": "...",
    "per_page": 10,
    "prev_page_url": null,
    "total": 48
  }
}
```

**HTTP Status Codes:**
| Code | Arti |
|------|------|
| 200 | OK |
| 201 | Created |
| 401 | Unauthenticated (token tidak ada/kadaluarsa) |
| 403 | Forbidden (role tidak sesuai) |
| 404 | Not Found |
| 422 | Validation Error |
| 500 | Server Error |

---

## 3. Enum & Konstanta

Gunakan nilai-nilai ini secara konsisten di sisi mobile.

### User Role
```
customer | barber | admin
```

### User Gender
```
male | female | other
```

### Booking Status
```
pending → confirmed → in_progress → completed
       ↘ cancelled
         no_show
```

### Booking Payment Status
```
unpaid | paid | refunded
```

### Booking & Order Payment Method
```
cash | transfer | ewallet | qris
```

### Order Status
```
pending → confirmed → processing → shipped → delivered
       ↘ cancelled
         returned
```

### Order Delivery Type
```
pickup | delivery
```

### Kalender Kerja Status
```
available | day_off | holiday | fully_booked
```

### Booking Slot Status
```
available | booked | blocked
```

### Voucher Type
```
percentage | fixed
```

### Voucher Applies To
```
booking | order | all
```

### Notifikasi Type (FCM)
```
booking_confirmed | booking_cancelled | booking_reminder |
order_confirmed   | order_shipped     | new_booking | promo
```

---

## 4. Auth

### POST `/auth/register`
Registrasi akun customer baru. Langsung login setelah register.

**Auth:** ❌ Tidak perlu

**Request Body:**
```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "phone": "081234567890",
  "password": "password123",
  "password_confirmation": "password123",
  "gender": "male",
  "address": "Jl. Contoh No. 1",
  "fcm_token": "fcm_device_token_dari_expo"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| name | string | ✅ | Maks 100 karakter |
| email | string | ✅ | Harus unik |
| phone | string | ✅ | Harus unik, maks 20 karakter |
| password | string | ✅ | Min 8 karakter |
| password_confirmation | string | ✅ | Harus sama dengan password |
| gender | string | ❌ | `male` / `female` / `other` |
| address | string | ❌ | Alamat lengkap |
| fcm_token | string | ❌ | Token dari `expo-notifications` |

**Response 201:**
```json
{
  "success": true,
  "message": "Registrasi berhasil.",
  "data": {
    "user": {
      "id": 5,
      "name": "Budi Santoso",
      "email": "budi@example.com",
      "phone": "081234567890",
      "role": "customer",
      "gender": "male",
      "date_of_birth": null,
      "address": "Jl. Contoh No. 1",
      "avatar": null,
      "is_active": true,
      "created_at": "2026-12-18T08:00:00+00:00"
    },
    "token": "1|abcdefghijklmnopqrstuvwxyz..."
  }
}
```

---

### POST `/auth/login`
Login semua role (customer, barber, admin).

**Auth:** ❌ Tidak perlu

**Request Body:**
```json
{
  "email": "budi@example.com",
  "password": "password123",
  "fcm_token": "fcm_device_token_dari_expo"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| email | string | ✅ | - |
| password | string | ✅ | - |
| fcm_token | string | ❌ | Update otomatis setiap login |

**Response 200:**
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 5,
      "name": "Budi Santoso",
      "email": "budi@example.com",
      "phone": "081234567890",
      "role": "customer",
      "gender": "male",
      "date_of_birth": null,
      "address": "Jl. Contoh No. 1",
      "avatar": null,
      "is_active": true,
      "created_at": "2026-12-18T08:00:00+00:00"
    },
    "token": "2|abcdefghijklmnopqrstuvwxyz..."
  }
}
```

> ⚠️ Token lama akan otomatis dicabut saat login baru. Simpan token baru ke AsyncStorage.

---

### GET `/auth/profile`
Ambil profil user yang sedang login.

**Auth:** ✅ Bearer Token

**Response 200:**
```json
{
  "success": true,
  "data": {
    "id": 5,
    "name": "Budi Santoso",
    "email": "budi@example.com",
    "phone": "081234567890",
    "role": "customer",
    "gender": "male",
    "date_of_birth": "1995-06-15",
    "address": "Jl. Contoh No. 1",
    "avatar": "http://localhost/barberkim/public/storage/avatars/foto.jpg",
    "is_active": true,
    "created_at": "2026-12-18T08:00:00+00:00"
  }
}
```

> Jika role adalah `barber`, response akan menyertakan field `barber_profile` tambahan.

---

### POST `/auth/profile`
Update profil. Gunakan `multipart/form-data` jika upload avatar.

**Auth:** ✅ Bearer Token  
**Content-Type:** `multipart/form-data` (jika ada foto) / `application/json`

**Request Body (semua opsional):**
```json
{
  "name": "Budi S.",
  "phone": "081234567891",
  "gender": "male",
  "date_of_birth": "1995-06-15",
  "address": "Jl. Baru No. 2"
}
```

| Field | Tipe | Keterangan |
|-------|------|-----------|
| name | string | Maks 100 karakter |
| phone | string | Maks 20 karakter, harus unik |
| gender | string | `male` / `female` / `other` |
| date_of_birth | date | Format `Y-m-d`, harus sebelum hari ini |
| address | string | - |
| avatar | file | jpg/jpeg/png/webp, maks 2MB |

**Response 200:** Sama seperti GET `/auth/profile`

---

### POST `/auth/change-password`
Ganti password.

**Auth:** ✅ Bearer Token

**Request Body:**
```json
{
  "current_password": "password_lama",
  "password": "password_baru",
  "password_confirmation": "password_baru"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Password berhasil diubah."
}
```

---

### POST `/auth/fcm-token`
Update FCM token (panggil saat token Expo berubah/refresh).

**Auth:** ✅ Bearer Token

**Request Body:**
```json
{
  "fcm_token": "token_baru_dari_expo"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "FCM token diperbarui."
}
```

---

### POST `/auth/logout`
Logout dan hapus token aktif.

**Auth:** ✅ Bearer Token

**Response 200:**
```json
{
  "success": true,
  "message": "Logout berhasil."
}
```

---

## 5. Barber & Kalender Kerja

### GET `/barbers`
Daftar semua barber aktif.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 2,
      "name": "Ahmad Hafer",
      "email": "hafer@haferbarber.com",
      "phone": "081200000002",
      "avatar": null,
      "is_active": true,
      "barber_profile": {
        "nickname": "Mas Hafer",
        "bio": "Spesialis fade dan pompadour dengan pengalaman 5 tahun.",
        "experience_years": 5,
        "rating": 4.85,
        "total_reviews": 42,
        "total_bookings": 180,
        "is_available": true,
        "specialization": "Fade, Pompadour, Undercut"
      }
    }
  ]
}
```

---

### GET `/barbers/{id}`
Detail barber beserta jadwal mingguan dan 5 review terbaru.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": {
    "id": 2,
    "name": "Ahmad Hafer",
    "email": "hafer@haferbarber.com",
    "phone": "081200000002",
    "avatar": null,
    "is_active": true,
    "barber_profile": {
      "nickname": "Mas Hafer",
      "bio": "Spesialis fade dan pompadour.",
      "experience_years": 5,
      "rating": 4.85,
      "total_reviews": 42,
      "total_bookings": 180,
      "is_available": true,
      "specialization": "Fade, Pompadour, Undercut"
    },
    "work_schedules": [
      {
        "day_of_week": 1,
        "day_name": "Monday",
        "start_time": "09:00:00",
        "end_time": "18:00:00"
      },
      {
        "day_of_week": 2,
        "day_name": "Tuesday",
        "start_time": "09:00:00",
        "end_time": "18:00:00"
      }
    ],
    "recent_reviews": [
      {
        "id": 10,
        "rating": 5,
        "comment": "Hasilnya bagus banget!",
        "image": null,
        "created_at": "2026-12-15T10:00:00+00:00",
        "customer": {
          "id": 5,
          "name": "Budi Santoso",
          "avatar": null
        }
      }
    ]
  }
}
```

---

### GET `/barbers/{id}/calendar?month=2026-12`
Kalender ketersediaan barber untuk seluruh hari dalam satu bulan. Digunakan untuk tampilan kalender di UI.

**Auth:** ❌ Tidak perlu

**Query Parameter:**
| Param | Tipe | Wajib | Contoh |
|-------|------|-------|--------|
| month | string | ✅ | `2026-12` |

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "date": "2026-12-01",
      "status": "available",
      "start_time": "09:00:00",
      "end_time": "18:00:00",
      "note": null,
      "source": "schedule"
    },
    {
      "date": "2026-12-07",
      "status": "day_off",
      "start_time": null,
      "end_time": null,
      "note": null,
      "source": "default"
    },
    {
      "date": "2026-12-25",
      "status": "holiday",
      "start_time": null,
      "end_time": null,
      "note": "Libur Natal",
      "source": "calendar"
    }
  ]
}
```

**Logika `source`:**
- `calendar` → tanggal ini punya data override spesifik (libur, dsb)
- `schedule` → ikut jadwal mingguan default
- `default` → hari libur (tidak ada jadwal)

**Rekomendasi UI:** Warnai tanggal berdasarkan `status`:
- `available` → hijau ✅
- `day_off` / `holiday` → merah ❌
- `fully_booked` → abu-abu 🔒

---

### GET `/barbers/{id}/slots?date=2026-12-20`
Slot jam tersedia untuk dipilih saat booking.

**Auth:** ❌ Tidak perlu

**Query Parameter:**
| Param | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| date | string | ✅ | Format `Y-m-d`, tidak boleh masa lalu |

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 15,
      "start_time": "09:00:00",
      "end_time": "10:00:00",
      "status": "available"
    },
    {
      "id": 16,
      "start_time": "10:00:00",
      "end_time": "11:00:00",
      "status": "available"
    }
  ]
}
```

> Simpan `id` slot yang dipilih customer — ini yang dikirim sebagai `booking_slot_id` saat buat booking.

---

### POST `/barbers/{id}/schedule`
Set jadwal mingguan barber (recurring).

**Auth:** ✅ | **Role:** `barber` / `admin`

**Request Body:**
```json
{
  "schedules": [
    { "day_of_week": 1, "start_time": "09:00", "end_time": "18:00", "is_active": true },
    { "day_of_week": 2, "start_time": "09:00", "end_time": "18:00", "is_active": true },
    { "day_of_week": 0, "start_time": "09:00", "end_time": "14:00", "is_active": false }
  ]
}
```

| Field | Tipe | Keterangan |
|-------|------|-----------|
| day_of_week | integer | 0=Minggu, 1=Senin, ..., 6=Sabtu |
| start_time | string | Format `HH:MM` |
| end_time | string | Format `HH:MM`, harus setelah start_time |
| is_active | boolean | false = hari itu libur |

---

### POST `/barbers/{id}/calendar`
Override kalender untuk tanggal spesifik (libur mendadak, jadwal khusus, dll).

**Auth:** ✅ | **Role:** `barber` / `admin`

**Request Body:**
```json
{
  "work_date": "2026-12-25",
  "status": "holiday",
  "start_time": null,
  "end_time": null,
  "note": "Libur Natal"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| work_date | date | ✅ | Format `Y-m-d` |
| status | string | ✅ | `available` / `day_off` / `holiday` / `fully_booked` |
| start_time | string | Jika status=available | Format `HH:MM` |
| end_time | string | Jika status=available | Format `HH:MM` |
| note | string | ❌ | Maks 200 karakter |

---

## 6. Layanan (Services)

### GET `/services/categories`
Semua kategori layanan beserta daftar servicenya.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Haircut",
      "slug": "haircut",
      "icon": "scissors",
      "description": null,
      "sort_order": 1,
      "is_active": true,
      "services": [
        {
          "id": 1,
          "category_id": 1,
          "name": "Reguler Cut",
          "slug": "reguler-cut-1",
          "description": null,
          "image": null,
          "price": 35000,
          "discount_price": null,
          "final_price": 35000,
          "has_discount": false,
          "duration_minutes": 30,
          "is_active": true,
          "sort_order": 1
        }
      ]
    }
  ]
}
```

---

### GET `/services`
Daftar semua layanan aktif dengan filter opsional.

**Auth:** ❌ Tidak perlu

**Query Parameters (semua opsional):**
| Param | Tipe | Contoh |
|-------|------|--------|
| category_id | integer | `?category_id=1` |
| search | string | `?search=fade` |

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 2,
      "category_id": 1,
      "category": { "id": 1, "name": "Haircut", "slug": "haircut" },
      "name": "Fade Cut",
      "slug": "fade-cut-2",
      "description": null,
      "image": null,
      "price": 50000,
      "discount_price": null,
      "final_price": 50000,
      "has_discount": false,
      "duration_minutes": 45,
      "is_active": true,
      "sort_order": 2
    }
  ]
}
```

**Field penting:**
- `final_price` → harga yang dipakai (sudah memperhitungkan diskon)
- `has_discount` → `true` jika ada `discount_price`
- `duration_minutes` → estimasi waktu pengerjaan

---

### GET `/services/{id}`
Detail satu layanan.

**Auth:** ❌ Tidak perlu

**Response 200:** Sama seperti item dalam list, ditambah relasi `category`.

---

## 7. Booking

### POST `/bookings`
Buat booking baru.

**Auth:** ✅ | **Role:** `customer` / `admin`

**Alur sebelum booking:**
1. Pilih barber → GET `/barbers`
2. Pilih tanggal → GET `/barbers/{id}/calendar?month=2026-12`
3. Pilih slot jam → GET `/barbers/{id}/slots?date=2026-12-20`
4. Pilih layanan → GET `/services`
5. Submit booking → POST `/bookings`

**Request Body:**
```json
{
  "barber_id": 2,
  "booking_slot_id": 15,
  "service_ids": [2, 6],
  "notes": "Tolong fade yang rapi ya",
  "payment_method": "cash"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| barber_id | integer | ✅ | ID user dengan role barber |
| booking_slot_id | integer | ✅ | ID dari GET `/barbers/{id}/slots` |
| service_ids | array | ✅ | Min 1 service, bisa multiple |
| notes | string | ❌ | Catatan ke barber, maks 500 karakter |
| payment_method | string | ❌ | `cash` / `transfer` / `ewallet` / `qris` |

**Response 201:**
```json
{
  "success": true,
  "message": "Booking berhasil dibuat. Menunggu konfirmasi barber.",
  "data": {
    "id": 1,
    "booking_code": "HFR-20261218-0001",
    "booking_date": "2026-12-20",
    "start_time": "09:00:00",
    "end_time": "10:00:00",
    "total_price": 75000,
    "status": "pending",
    "payment_status": "unpaid",
    "payment_method": "cash",
    "notes": "Tolong fade yang rapi ya",
    "cancellation_reason": null,
    "confirmed_at": null,
    "completed_at": null,
    "cancelled_at": null,
    "created_at": "2026-12-18T08:00:00+00:00",
    "services": [
      {
        "id": 1,
        "booking_id": 1,
        "service_id": 2,
        "service_name": "Fade Cut",
        "service_price": 50000,
        "duration_minutes": 45
      },
      {
        "id": 2,
        "booking_id": 1,
        "service_id": 6,
        "service_name": "Beard Trim",
        "service_price": 25000,
        "duration_minutes": 20
      }
    ],
    "barber": {
      "id": 2,
      "name": "Ahmad Hafer",
      "avatar": null
    },
    "customer": null,
    "review": null
  }
}
```

> Setelah booking dibuat, FCM otomatis dikirim ke barber.

---

### GET `/bookings/my`
Riwayat booking milik customer yang login.

**Auth:** ✅ | **Role:** `customer` / `admin`

**Query Parameters (opsional):**
| Param | Tipe | Contoh |
|-------|------|--------|
| status | string | `?status=pending` |
| per_page | integer | `?per_page=10` (default 10, maks 50) |

**Response 200:** Paginated list booking.

---

### GET `/bookings/{id}`
Detail booking. Customer hanya bisa akses booking miliknya.

**Auth:** ✅

**Response 200:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "booking_code": "HFR-20261218-0001",
    "booking_date": "2026-12-20",
    "start_time": "09:00:00",
    "end_time": "10:00:00",
    "total_price": 75000,
    "status": "confirmed",
    "payment_status": "unpaid",
    "payment_method": "cash",
    "notes": "Tolong fade yang rapi ya",
    "cancellation_reason": null,
    "confirmed_at": "2026-12-18T09:00:00+00:00",
    "completed_at": null,
    "cancelled_at": null,
    "created_at": "2026-12-18T08:00:00+00:00",
    "services": [ ... ],
    "barber": {
      "id": 2,
      "name": "Ahmad Hafer",
      "avatar": null
    },
    "customer": {
      "id": 5,
      "name": "Budi Santoso",
      "phone": "081234567890"
    },
    "review": null
  }
}
```

---

### POST `/bookings/{id}/cancel`
Customer membatalkan booking (hanya status `pending` atau `confirmed`).

**Auth:** ✅ | **Role:** `customer`

**Request Body (opsional):**
```json
{
  "reason": "Ada keperluan mendadak"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Booking berhasil dibatalkan."
}
```

> FCM dikirim ke barber setelah pembatalan.

---

### POST `/bookings/{id}/confirm`
Barber/admin konfirmasi booking yang masih `pending`.

**Auth:** ✅ | **Role:** `barber` / `admin`

**Response 200:**
```json
{
  "success": true,
  "message": "Booking dikonfirmasi.",
  "data": { ... }
}
```

> FCM dikirim ke customer setelah dikonfirmasi.

---

### POST `/bookings/{id}/complete`
Barber/admin tandai booking sebagai selesai.

**Auth:** ✅ | **Role:** `barber` / `admin`

**Response 200:**
```json
{
  "success": true,
  "message": "Booking selesai."
}
```

---

### POST `/bookings/{id}/review`
Customer beri ulasan setelah booking `completed`. Hanya bisa sekali per booking.

**Auth:** ✅ | **Role:** `customer`  
**Content-Type:** `multipart/form-data` (jika ada foto)

**Request Body:**
```json
{
  "rating": 5,
  "comment": "Hasilnya keren banget, puas!",
  "image": "(file opsional)"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| rating | integer | ✅ | 1 sampai 5 |
| comment | string | ❌ | Maks 500 karakter |
| image | file | ❌ | jpg/jpeg/png/webp, maks 2MB |

**Response 201:**
```json
{
  "success": true,
  "message": "Review berhasil dikirim. Terima kasih!",
  "data": {
    "id": 1,
    "booking_id": 1,
    "customer_id": 5,
    "barber_id": 2,
    "rating": 5,
    "comment": "Hasilnya keren banget, puas!",
    "image": null,
    "is_visible": true,
    "created_at": "2026-12-21T10:00:00+00:00"
  }
}
```

> Rating barber otomatis dihitung ulang setelah ada review baru.

---

### GET `/manage/bookings`
Semua booking (admin lihat semua, barber hanya lihat miliknya).

**Auth:** ✅ | **Role:** `barber` / `admin`

**Query Parameters (opsional):**
| Param | Tipe | Contoh |
|-------|------|--------|
| status | string | `?status=pending` |
| barber_id | integer | `?barber_id=2` (admin only) |
| date | date | `?date=2026-12-20` |
| per_page | integer | default 15, maks 100 |

---

## 8. Produk

### GET `/products/categories`
Semua kategori produk aktif dengan jumlah produk.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Parfum",
      "slug": "parfum",
      "icon": "spray-can",
      "description": null,
      "sort_order": 1,
      "is_active": true,
      "products_count": 2
    }
  ]
}
```

---

### GET `/products/featured`
Produk unggulan (maks 10). Digunakan untuk bagian "Featured" di halaman utama.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "category_id": 1,
      "category": { "id": 1, "name": "Parfum" },
      "name": "Parfum Oud Hafer Edition",
      "slug": "parfum-oud-hafer-edition-1",
      "sku": "HFR-PRD-0001",
      "brand": "Hafer",
      "description": null,
      "image": "http://localhost/barberkim/public/storage/products/parfum.jpg",
      "price": 150000,
      "discount_price": null,
      "final_price": 150000,
      "has_discount": false,
      "stock": 50,
      "is_in_stock": true,
      "unit": "botol",
      "weight_gram": 100,
      "is_active": true,
      "is_featured": true,
      "total_sold": 25
    }
  ]
}
```

---

### GET `/products`
Daftar produk dengan filter, sort, dan pagination.

**Auth:** ❌ Tidak perlu

**Query Parameters (opsional):**
| Param | Tipe | Contoh | Keterangan |
|-------|------|--------|-----------|
| category_id | integer | `?category_id=2` | Filter per kategori |
| brand | string | `?brand=Gatsby` | Filter per brand |
| search | string | `?search=pomade` | Cari di nama & brand |
| featured | boolean | `?featured=1` | Hanya produk unggulan |
| sort_by | string | `?sort_by=price_asc` | `newest`, `price_asc`, `price_desc`, `popular` |
| per_page | integer | `?per_page=12` | Default 12, maks 50 |

**Response 200:** Paginated list dengan format sama seperti `/products/featured`.

---

### GET `/products/{id}`
Detail produk lengkap: galeri foto + 5 review terbaru + rata-rata rating.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": {
    "id": 3,
    "name": "Pomade Strong Hold",
    "slug": "pomade-strong-hold-3",
    "sku": "HFR-PRD-0003",
    "brand": "Suavecito",
    "description": "Pomade tahan lama untuk gaya klasik.",
    "image": "http://...",
    "price": 85000,
    "discount_price": null,
    "final_price": 85000,
    "has_discount": false,
    "stock": 100,
    "is_in_stock": true,
    "unit": "pcs",
    "weight_gram": 150,
    "is_active": true,
    "is_featured": true,
    "total_sold": 48,
    "avg_rating": 4.7,
    "total_reviews": 15,
    "images": [
      {
        "id": 1,
        "product_id": 3,
        "image_path": "products/gallery/pomade1.jpg",
        "is_primary": true,
        "sort_order": 0
      }
    ],
    "reviews": [
      {
        "id": 5,
        "rating": 5,
        "comment": "Hold-nya bagus, bisa dipakai seharian.",
        "image": null,
        "is_visible": true,
        "created_at": "2026-12-10T09:00:00+00:00",
        "customer": {
          "id": 5,
          "name": "Budi Santoso",
          "avatar": null
        }
      }
    ]
  }
}
```

---

## 9. Order (Pembelian Produk)

### POST `/orders`
Buat order pembelian produk baru.

**Auth:** ✅ | **Role:** `customer` / `admin`

**Request Body:**
```json
{
  "items": [
    { "product_id": 3, "quantity": 1 },
    { "product_id": 6, "quantity": 2 }
  ],
  "delivery_type": "pickup",
  "delivery_address": null,
  "delivery_fee": 0,
  "payment_method": "transfer",
  "voucher_code": "HAFER10",
  "notes": "Tolong dikemas rapi"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| items | array | ✅ | Min 1 item |
| items[].product_id | integer | ✅ | - |
| items[].quantity | integer | ✅ | Min 1 |
| delivery_type | string | ✅ | `pickup` / `delivery` |
| delivery_address | string | Jika delivery | Alamat lengkap |
| delivery_fee | number | ❌ | Default 0 |
| payment_method | string | ❌ | `cash` / `transfer` / `ewallet` / `qris` |
| voucher_code | string | ❌ | Validasi dulu via POST `/vouchers/validate` |
| notes | string | ❌ | Maks 500 karakter |

**Response 201:**
```json
{
  "success": true,
  "message": "Pesanan berhasil dibuat.",
  "data": {
    "id": 1,
    "order_code": "HFR-ORD-20261218-0001",
    "subtotal": 115000,
    "discount_amount": 11500,
    "delivery_fee": 0,
    "total_amount": 103500,
    "status": "pending",
    "payment_status": "unpaid",
    "payment_method": "transfer",
    "payment_proof": null,
    "delivery_type": "pickup",
    "delivery_address": null,
    "voucher_code": "HAFER10",
    "notes": "Tolong dikemas rapi",
    "cancellation_reason": null,
    "paid_at": null,
    "shipped_at": null,
    "delivered_at": null,
    "cancelled_at": null,
    "created_at": "2026-12-18T08:00:00+00:00",
    "items": [
      {
        "id": 1,
        "product_id": 3,
        "product_name": "Pomade Strong Hold",
        "product_sku": "HFR-PRD-0003",
        "unit_price": 85000,
        "quantity": 1,
        "subtotal": 85000
      },
      {
        "id": 2,
        "product_id": 6,
        "product_name": "Minyak Kemiri Murni 100ml",
        "product_sku": "HFR-PRD-0006",
        "unit_price": 15000,
        "quantity": 2,
        "subtotal": 30000
      }
    ],
    "customer": null
  }
}
```

> `product_name` dan `unit_price` adalah **snapshot** harga saat order dibuat. Tidak akan berubah walau harga produk diubah admin.

---

### GET `/orders/my`
Riwayat order customer yang login.

**Auth:** ✅ | **Role:** `customer`

**Query Parameters (opsional):**
| Param | Tipe | Contoh |
|-------|------|--------|
| status | string | `?status=pending` |
| per_page | integer | default 10, maks 50 |

---

### GET `/orders/{id}`
Detail order. Customer hanya bisa akses order miliknya.

**Auth:** ✅

**Response 200:** Sama seperti POST, ditambah `items[].product` dan `items[].review`.

---

### POST `/orders/{id}/payment-proof`
Upload bukti pembayaran.

**Auth:** ✅ | **Role:** `customer`  
**Content-Type:** `multipart/form-data`

**Request Body:**
| Field | Tipe | Keterangan |
|-------|------|-----------|
| payment_proof | file | jpg/jpeg/png/webp/pdf, maks 5MB |

**Response 200:**
```json
{
  "success": true,
  "message": "Bukti pembayaran berhasil diunggah."
}
```

---

### POST `/orders/{id}/cancel`
Customer membatalkan order (hanya status `pending` atau `confirmed`).

**Auth:** ✅ | **Role:** `customer`

**Request Body (opsional):**
```json
{ "reason": "Salah pilih produk" }
```

> Stok produk otomatis dikembalikan saat order dibatalkan.

---

### PATCH `/orders/{id}/status`
Admin update status order.

**Auth:** ✅ | **Role:** `admin`

**Request Body:**
```json
{ "status": "shipped" }
```

Nilai yang valid: `confirmed` / `processing` / `shipped` / `delivered` / `cancelled` / `returned`

> FCM otomatis dikirim ke customer saat status berubah ke `shipped`.

---

### GET `/manage/orders`
Semua order (admin).

**Auth:** ✅ | **Role:** `admin`

**Query Parameters (opsional):**
| Param | Tipe | Contoh |
|-------|------|--------|
| status | string | `?status=pending` |
| per_page | integer | default 15, maks 100 |

---

## 10. Voucher

### GET `/vouchers/active`
Daftar voucher promo yang sedang aktif. Tampilkan di halaman promo/checkout.

**Auth:** ❌ Tidak perlu

**Response 200:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "code": "HAFER10",
      "name": "Diskon 10%",
      "description": "Diskon 10% untuk semua transaksi",
      "type": "percentage",
      "value": 10,
      "min_purchase": 50000,
      "applies_to": "all",
      "valid_until": "2026-12-31"
    }
  ]
}
```

---

### POST `/vouchers/validate`
Validasi kode voucher dan hitung diskon sebelum checkout.

**Auth:** ❌ Tidak perlu

**Request Body:**
```json
{
  "code": "HAFER10",
  "amount": 115000,
  "applies_to": "order"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| code | string | ✅ | Kode voucher (otomatis uppercase) |
| amount | number | ✅ | Total belanja sebelum diskon |
| applies_to | string | ✅ | `booking` atau `order` |

**Response 200 (valid):**
```json
{
  "success": true,
  "message": "Voucher valid!",
  "data": {
    "code": "HAFER10",
    "name": "Diskon 10%",
    "type": "percentage",
    "value": 10,
    "discount_amount": 11500,
    "final_amount": 103500
  }
}
```

**Response 422 (tidak valid):**
```json
{
  "success": false,
  "message": "Voucher tidak aktif atau sudah kadaluarsa."
}
```

---

## 11. Notifikasi

### GET `/notifications`
Daftar notifikasi user yang login, dari terbaru.

**Auth:** ✅

**Query Parameters (opsional):**
| Param | Tipe | Contoh |
|-------|------|--------|
| unread | boolean | `?unread=1` (hanya yang belum dibaca) |
| per_page | integer | default 15, maks 50 |

**Response 200:**
```json
{
  "success": true,
  "unread_count": 3,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 10,
        "user_id": 5,
        "title": "Booking Dikonfirmasi! ✅",
        "body": "Booking #HFR-20261218-0001 Anda telah dikonfirmasi.",
        "type": "booking_confirmed",
        "data": {
          "booking_code": "HFR-20261218-0001",
          "notification_id": 10
        },
        "is_read": false,
        "sent_at": "2026-12-18T09:00:00+00:00",
        "read_at": null,
        "created_at": "2026-12-18T09:00:00+00:00"
      }
    ],
    "total": 10
  }
}
```

> Gunakan `unread_count` untuk badge di icon notifikasi.

---

### POST `/notifications/{id}/read`
Tandai satu notifikasi sebagai sudah dibaca.

**Auth:** ✅

**Response 200:**
```json
{
  "success": true,
  "message": "Notifikasi ditandai sebagai dibaca."
}
```

---

### POST `/notifications/mark-all-read`
Tandai semua notifikasi sebagai dibaca sekaligus.

**Auth:** ✅

**Response 200:**
```json
{
  "success": true,
  "message": "Semua notifikasi ditandai sebagai dibaca."
}
```

---

### DELETE `/notifications/{id}`
Hapus satu notifikasi.

**Auth:** ✅

---

### POST `/notifications/broadcast`
Admin broadcast notifikasi ke semua user atau per role.

**Auth:** ✅ | **Role:** `admin`

**Request Body:**
```json
{
  "title": "Promo Akhir Tahun! 🎉",
  "body": "Diskon 20% untuk semua layanan s/d 31 Desember.",
  "type": "promo",
  "target_role": "customer",
  "data": { "promo_id": 5 }
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| title | string | ✅ | Maks 100 karakter |
| body | string | ✅ | Maks 500 karakter |
| type | string | ✅ | Identifier tipe notif |
| target_role | string | ❌ | `customer` / `barber` / `all` (default: `all`) |
| data | object | ❌ | Payload tambahan untuk deep link |

---

## 12. Dashboard

### GET `/dashboard/customer`
Statistik ringkas untuk halaman beranda customer.

**Auth:** ✅ | **Role:** `customer`

**Response 200:**
```json
{
  "success": true,
  "data": {
    "stats": {
      "total_bookings": 10,
      "completed": 8,
      "cancelled": 1,
      "total_orders": 5,
      "total_spent": 850000
    },
    "upcoming_booking": {
      "id": 1,
      "booking_code": "HFR-20261218-0001",
      "booking_date": "2026-12-20",
      "start_time": "09:00:00",
      "status": "confirmed",
      "barber": {
        "id": 2,
        "name": "Ahmad Hafer",
        "avatar": null
      }
    }
  }
}
```

---

### GET `/dashboard/barber`
Statistik untuk halaman beranda barber.

**Auth:** ✅ | **Role:** `barber`

**Response 200:**
```json
{
  "success": true,
  "data": {
    "stats": {
      "bookings_today": 3,
      "bookings_this_month": 45,
      "revenue_today": 150000,
      "revenue_this_month": 2250000,
      "pending_bookings": 2,
      "rating": 4.85
    },
    "upcoming_bookings": [
      {
        "id": 1,
        "booking_code": "HFR-20261218-0001",
        "booking_date": "2026-12-20",
        "start_time": "09:00:00",
        "status": "confirmed",
        "customer": {
          "id": 5,
          "name": "Budi Santoso",
          "phone": "081234567890",
          "avatar": null
        }
      }
    ]
  }
}
```

---

### GET `/dashboard/admin`
Statistik lengkap untuk panel admin.

**Auth:** ✅ | **Role:** `admin`

**Response 200:**
```json
{
  "success": true,
  "data": {
    "bookings": {
      "today": 5,
      "this_month": 120,
      "pending": 8,
      "completed": 95,
      "cancelled": 7,
      "revenue_today": 375000,
      "revenue_this_month": 7200000
    },
    "orders": {
      "today": 3,
      "this_month": 48,
      "pending": 5,
      "revenue_today": 215000,
      "revenue_this_month": 3600000
    },
    "users": {
      "total_customers": 150,
      "total_barbers": 2,
      "new_today": 2,
      "new_this_month": 25
    },
    "low_stock": [
      { "id": 7, "name": "Hair Serum Anti Frizz", "stock": 2 }
    ],
    "recent_bookings": [ ... ],
    "booking_chart": [
      { "date": "2026-12-12", "total": 8 },
      { "date": "2026-12-13", "total": 12 }
    ]
  }
}
```

---

## 13. TypeScript Types (Expo)

```typescript
// types/api.ts

export type UserRole = 'customer' | 'barber' | 'admin';
export type Gender = 'male' | 'female' | 'other';

export type BookingStatus =
  | 'pending' | 'confirmed' | 'in_progress'
  | 'completed' | 'cancelled' | 'no_show';

export type PaymentStatus = 'unpaid' | 'paid' | 'refunded';
export type PaymentMethod = 'cash' | 'transfer' | 'ewallet' | 'qris';

export type OrderStatus =
  | 'pending' | 'confirmed' | 'processing'
  | 'shipped' | 'delivered' | 'cancelled' | 'returned';

export type DeliveryType = 'pickup' | 'delivery';
export type CalendarStatus = 'available' | 'day_off' | 'holiday' | 'fully_booked';
export type VoucherType = 'percentage' | 'fixed';
export type VoucherAppliesTo = 'booking' | 'order' | 'all';

// ─── User ─────────────────────────────────────────────────────
export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: UserRole;
  gender: Gender | null;
  date_of_birth: string | null;   // "Y-m-d"
  address: string | null;
  avatar: string | null;          // Full URL
  is_active: boolean;
  created_at: string;             // ISO 8601
  barber_profile?: BarberProfile | null;
}

export interface BarberProfile {
  nickname: string | null;
  bio: string | null;
  experience_years: number;
  rating: number;                 // 0.00 - 5.00
  total_reviews: number;
  total_bookings: number;
  is_available: boolean;
  specialization: string | null;
}

// ─── Service ──────────────────────────────────────────────────
export interface ServiceCategory {
  id: number;
  name: string;
  slug: string;
  icon: string | null;
  description: string | null;
  sort_order: number;
  is_active: boolean;
  services?: Service[];
}

export interface Service {
  id: number;
  category_id: number;
  category?: ServiceCategory | null;
  name: string;
  slug: string;
  description: string | null;
  image: string | null;           // Full URL
  price: number;
  discount_price: number | null;
  final_price: number;            // Harga yang digunakan
  has_discount: boolean;
  duration_minutes: number;
  is_active: boolean;
  sort_order: number;
}

// ─── Barber Calendar ──────────────────────────────────────────
export interface WorkSchedule {
  day_of_week: number;            // 0=Sun, 1=Mon, ..., 6=Sat
  day_name: string;
  start_time: string;             // "HH:MM:SS"
  end_time: string;
}

export interface CalendarDay {
  date: string;                   // "Y-m-d"
  status: CalendarStatus;
  start_time: string | null;
  end_time: string | null;
  note: string | null;
  source: 'calendar' | 'schedule' | 'default';
}

export interface BookingSlot {
  id: number;
  start_time: string;             // "HH:MM:SS"
  end_time: string;
  status: 'available' | 'booked' | 'blocked';
}

// ─── Booking ──────────────────────────────────────────────────
export interface BookingServiceItem {
  id: number;
  booking_id: number;
  service_id: number;
  service_name: string;
  service_price: number;
  duration_minutes: number;
}

export interface BookingReview {
  id: number;
  booking_id: number;
  customer_id: number;
  barber_id: number;
  rating: number;
  comment: string | null;
  image: string | null;
  is_visible: boolean;
  created_at: string;
}

export interface Booking {
  id: number;
  booking_code: string;           // "HFR-YYYYMMDD-XXXX"
  booking_date: string;           // "Y-m-d"
  start_time: string;             // "HH:MM:SS"
  end_time: string;
  total_price: number;
  status: BookingStatus;
  payment_status: PaymentStatus;
  payment_method: PaymentMethod | null;
  notes: string | null;
  cancellation_reason: string | null;
  confirmed_at: string | null;    // ISO 8601
  completed_at: string | null;
  cancelled_at: string | null;
  created_at: string;
  services: BookingServiceItem[] | null;
  barber: Pick<User, 'id' | 'name' | 'avatar'> | null;
  customer: Pick<User, 'id' | 'name' | 'phone'> | null;
  review: BookingReview | null;
}

// ─── Product ──────────────────────────────────────────────────
export interface ProductCategory {
  id: number;
  name: string;
  slug: string;
  icon: string | null;
  description: string | null;
  sort_order: number;
  is_active: boolean;
  products_count?: number;
}

export interface ProductImage {
  id: number;
  product_id: number;
  image_path: string;
  is_primary: boolean;
  sort_order: number;
}

export interface Product {
  id: number;
  category_id: number;
  category?: ProductCategory | null;
  name: string;
  slug: string;
  sku: string | null;
  brand: string | null;
  description: string | null;
  image: string | null;           // Full URL
  price: number;
  discount_price: number | null;
  final_price: number;
  has_discount: boolean;
  stock: number;
  is_in_stock: boolean;
  unit: string;                   // "pcs", "botol", "ml", dll
  weight_gram: number | null;
  is_active: boolean;
  is_featured: boolean;
  total_sold: number;
  images?: ProductImage[];        // Hanya di detail
  reviews?: ProductReview[];      // Hanya di detail
  avg_rating?: number;            // Hanya di detail
  total_reviews?: number;         // Hanya di detail
}

export interface ProductReview {
  id: number;
  rating: number;
  comment: string | null;
  image: string | null;
  is_visible: boolean;
  created_at: string;
  customer: Pick<User, 'id' | 'name' | 'avatar'>;
}

// ─── Order ────────────────────────────────────────────────────
export interface OrderItem {
  id: number;
  product_id: number;
  product_name: string;           // Snapshot
  product_sku: string | null;     // Snapshot
  unit_price: number;             // Snapshot
  quantity: number;
  subtotal: number;
  product?: Product | null;
  review?: ProductReview | null;
}

export interface Order {
  id: number;
  order_code: string;             // "HFR-ORD-YYYYMMDD-XXXX"
  subtotal: number;
  discount_amount: number;
  delivery_fee: number;
  total_amount: number;
  status: OrderStatus;
  payment_status: PaymentStatus;
  payment_method: PaymentMethod | null;
  payment_proof: string | null;   // Full URL
  delivery_type: DeliveryType;
  delivery_address: string | null;
  voucher_code: string | null;
  notes: string | null;
  cancellation_reason: string | null;
  paid_at: string | null;
  shipped_at: string | null;
  delivered_at: string | null;
  cancelled_at: string | null;
  created_at: string;
  items: OrderItem[] | null;
  customer?: Pick<User, 'id' | 'name' | 'phone'> | null;
}

// ─── Voucher ──────────────────────────────────────────────────
export interface Voucher {
  id: number;
  code: string;
  name: string;
  description: string | null;
  type: VoucherType;
  value: number;
  min_purchase: number;
  applies_to: VoucherAppliesTo;
  valid_until: string;            // "Y-m-d"
}

// ─── Notification ─────────────────────────────────────────────
export interface Notification {
  id: number;
  user_id: number;
  title: string;
  body: string;
  type: string;
  data: Record<string, any> | null;
  is_read: boolean;
  sent_at: string | null;
  read_at: string | null;
  created_at: string;
}

// ─── API Response Wrappers ────────────────────────────────────
export interface ApiResponse<T> {
  success: boolean;
  message?: string;
  data: T;
}

export interface PaginatedResponse<T> {
  success: boolean;
  data: {
    current_page: number;
    data: T[];
    last_page: number;
    per_page: number;
    total: number;
    next_page_url: string | null;
    prev_page_url: string | null;
  };
}

export interface NotificationListResponse {
  success: boolean;
  unread_count: number;
  data: {
    current_page: number;
    data: Notification[];
    last_page: number;
    per_page: number;
    total: number;
  };
}

export interface AuthResponse {
  success: boolean;
  message: string;
  data: {
    user: User;
    token: string;
  };
}
```

---

## 14. Contoh Implementasi Axios (Expo)

```typescript
// services/api.ts
import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

const BASE_URL = 'http://192.168.1.10/barberkim/public/api/v1';

const api = axios.create({
  baseURL: BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 15000,
});

// Inject token otomatis ke setiap request
api.interceptors.request.use(async (config) => {
  const token = await AsyncStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Handle error global
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (error.response?.status === 401) {
      await AsyncStorage.removeItem('auth_token');
      // Navigate ke halaman login
    }
    return Promise.reject(error);
  }
);

export default api;
```

```typescript
// services/authService.ts
import api from './api';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { AuthResponse, User } from '../types/api';

export const authService = {
  async login(email: string, password: string, fcmToken?: string): Promise<AuthResponse> {
    const { data } = await api.post<AuthResponse>('/auth/login', {
      email, password, fcm_token: fcmToken,
    });
    await AsyncStorage.setItem('auth_token', data.data.token);
    return data;
  },

  async register(payload: {
    name: string; email: string; phone: string;
    password: string; password_confirmation: string;
    fcm_token?: string;
  }): Promise<AuthResponse> {
    const { data } = await api.post<AuthResponse>('/auth/register', payload);
    await AsyncStorage.setItem('auth_token', data.data.token);
    return data;
  },

  async logout(): Promise<void> {
    await api.post('/auth/logout');
    await AsyncStorage.removeItem('auth_token');
  },

  async getProfile(): Promise<User> {
    const { data } = await api.get<{ success: boolean; data: User }>('/auth/profile');
    return data.data;
  },
};
```

```typescript
// services/bookingService.ts
import api from './api';
import { Booking, BookingSlot, CalendarDay, ApiResponse, PaginatedResponse } from '../types/api';

export const bookingService = {
  async getCalendar(barberId: number, month: string): Promise<CalendarDay[]> {
    // month: "2026-12"
    const { data } = await api.get(`/barbers/${barberId}/calendar`, {
      params: { month },
    });
    return data.data;
  },

  async getSlots(barberId: number, date: string): Promise<BookingSlot[]> {
    // date: "2026-12-20"
    const { data } = await api.get(`/barbers/${barberId}/slots`, {
      params: { date },
    });
    return data.data;
  },

  async create(payload: {
    barber_id: number;
    booking_slot_id: number;
    service_ids: number[];
    notes?: string;
    payment_method?: string;
  }): Promise<Booking> {
    const { data } = await api.post<ApiResponse<Booking>>('/bookings', payload);
    return data.data;
  },

  async getMyBookings(status?: string, page = 1): Promise<PaginatedResponse<Booking>> {
    const { data } = await api.get('/bookings/my', {
      params: { status, page, per_page: 10 },
    });
    return data;
  },

  async cancel(id: number, reason?: string): Promise<void> {
    await api.post(`/bookings/${id}/cancel`, { reason });
  },

  async review(id: number, payload: {
    rating: number; comment?: string; image?: FormData;
  }): Promise<void> {
    // Jika ada image, gunakan FormData
    await api.post(`/bookings/${id}/review`, payload);
  },
};
```

```typescript
// services/orderService.ts
import api from './api';
import { Order, ApiResponse, PaginatedResponse } from '../types/api';

export const orderService = {
  async create(payload: {
    items: { product_id: number; quantity: number }[];
    delivery_type: 'pickup' | 'delivery';
    delivery_address?: string;
    delivery_fee?: number;
    payment_method?: string;
    voucher_code?: string;
    notes?: string;
  }): Promise<Order> {
    const { data } = await api.post<ApiResponse<Order>>('/orders', payload);
    return data.data;
  },

  async uploadPaymentProof(orderId: number, file: FormData): Promise<void> {
    await api.post(`/orders/${orderId}/payment-proof`, file, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },

  async cancel(id: number, reason?: string): Promise<void> {
    await api.post(`/orders/${id}/cancel`, { reason });
  },

  async getMyOrders(status?: string, page = 1): Promise<PaginatedResponse<Order>> {
    const { data } = await api.get('/orders/my', {
      params: { status, page, per_page: 10 },
    });
    return data;
  },
};
```

---

## Akun Default untuk Testing

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@haferbarber.com | password123 |
| Barber | hafer@haferbarber.com | password123 |
| Barber | rizky@haferbarber.com | password123 |
| Customer | budi@example.com | password123 |

---

*Generated for Hafer Barber Shop — React Expo Mobile App*
