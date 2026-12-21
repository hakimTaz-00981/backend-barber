# Hafer Barber Shop — Expo Frontend Complete Code
> React Native Expo | TypeScript | Base URL: `http://{IP}/barberkim/public/api/v1`

---

## 📁 Struktur Folder

```
src/
├── config/
│   └── api.ts
├── types/
│   └── index.ts
├── services/
│   ├── api.ts
│   ├── authService.ts
│   ├── bookingService.ts
│   ├── orderService.ts
│   ├── productService.ts
│   ├── barberService.ts
│   └── notificationService.ts
├── utils/
│   ├── statusConfig.ts
│   ├── format.ts
│   └── error.ts
└── hooks/
    └── useApi.ts
```

---

## `src/config/api.ts`

```typescript
const BASE_URL = __DEV__
  ? 'http://192.168.1.X/barberkim/public/api/v1'  // ganti X dengan IP Laragon
  : 'https://your-production.com/api/v1';

export default BASE_URL;
```

---

## `src/types/index.ts`

```typescript
// ─── Enums ────────────────────────────────────────────────────
export type UserRole = 'customer' | 'barber' | 'admin';
export type Gender   = 'male' | 'female' | 'other';

export type BookingStatus =
  | 'pending' | 'confirmed' | 'in_progress'
  | 'completed' | 'cancelled' | 'no_show';

export type OrderStatus =
  | 'pending' | 'confirmed' | 'processing'
  | 'shipped' | 'delivered' | 'cancelled' | 'returned';

export type PaymentStatus  = 'unpaid' | 'paid' | 'refunded';
export type PaymentMethod  = 'cash' | 'transfer' | 'ewallet' | 'qris';
export type DeliveryType   = 'pickup' | 'delivery';
export type CalendarStatus = 'available' | 'day_off' | 'holiday' | 'fully_booked';

// ─── User ─────────────────────────────────────────────────────
export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: UserRole;
  gender: Gender | null;
  date_of_birth: string | null;
  address: string | null;
  avatar: string | null;
  is_active: boolean;
  created_at: string;
  barber_profile?: BarberProfile | null;
}

export interface BarberProfile {
  nickname: string | null;
  bio: string | null;
  experience_years: number;
  rating: number;
  total_reviews: number;
  total_bookings: number;
  is_available: boolean;
  specialization: string | null;
}

// ─── Booking ──────────────────────────────────────────────────
export interface BookingServiceItem {
  id: number;
  service_id: number;
  service_name: string;
  service_price: number;
  duration_minutes: number;
}

export interface BookingReview {
  id: number;
  rating: number;
  comment: string | null;
  image: string | null;
  created_at: string;
}

export interface Booking {
  id: number;
  booking_code: string;
  booking_date: string;         // "Y-m-d"
  start_time: string;           // "HH:MM:SS"
  end_time: string;
  total_price: number;
  status: BookingStatus;
  status_label: string;         // label bahasa Indonesia, dari API
  payment_status: PaymentStatus;
  payment_method: PaymentMethod | null;
  notes: string | null;
  cancellation_reason: string | null;
  confirmed_at: string | null;
  completed_at: string | null;
  cancelled_at: string | null;
  created_at: string;
  // Flags — gunakan ini, jangan hitung sendiri
  can_cancel: boolean;
  can_review: boolean;
  is_paid: boolean;
  // Relations
  services: BookingServiceItem[] | null;
  barber: Pick<User, 'id' | 'name' | 'avatar'> | null;
  customer: Pick<User, 'id' | 'name' | 'phone'> | null;
  review: BookingReview | null;
}

// ─── Product ──────────────────────────────────────────────────
export interface Product {
  id: number;
  category_id: number;
  name: string;
  slug: string;
  sku: string | null;
  brand: string | null;
  description: string | null;
  image: string | null;
  price: number;
  discount_price: number | null;
  final_price: number;          // gunakan ini untuk tampil & kalkulasi
  has_discount: boolean;
  stock: number;
  is_in_stock: boolean;         // gunakan ini untuk guard tombol beli
  unit: string;
  weight_gram: number | null;
  is_active: boolean;
  is_featured: boolean;
  total_sold: number;
}

// ─── Order ────────────────────────────────────────────────────
export interface OrderItemProduct {
  id: number;
  name: string;
  image: string | null;
  brand: string | null;
  is_in_stock: boolean;
}

export interface OrderItem {
  id: number;
  product_id: number;
  product_name: string;
  product_sku: string | null;
  unit_price: number;
  quantity: number;
  subtotal: number;
  product: OrderItemProduct | null;
  review: any | null;
}

export interface Order {
  id: number;
  order_code: string;
  subtotal: number;
  discount_amount: number;
  delivery_fee: number;
  total_amount: number;
  status: OrderStatus;
  status_label: string;         // label bahasa Indonesia, dari API
  payment_status: PaymentStatus;
  payment_method: PaymentMethod | null;
  payment_proof: string | null;
  delivery_type: DeliveryType;
  delivery_address: string | null;
  voucher_code: string | null;
  notes: string | null;
  cancellation_reason: string | null;
  confirmed_at: string | null;
  paid_at: string | null;
  shipped_at: string | null;
  delivered_at: string | null;
  cancelled_at: string | null;
  created_at: string;
  // Flags — gunakan ini
  can_cancel: boolean;
  can_upload_proof: boolean;
  is_paid: boolean;
  // Relations
  items: OrderItem[] | null;
  customer: Pick<User, 'id' | 'name' | 'phone'> | null;
}

// ─── API Response Wrappers ────────────────────────────────────
export interface ApiResponse<T> {
  success: boolean;
  message?: string;
  data: T;
  code?: string;
}

export interface PaginatedData<T> {
  current_page: number;
  data: T[];
  last_page: number;
  per_page: number;
  total: number;
  next_page_url: string | null;
  prev_page_url: string | null;
}

export interface PaginatedResponse<T> {
  success: boolean;
  data: PaginatedData<T>;
}

export interface AuthResponse {
  success: boolean;
  message: string;
  data: { user: User; token: string };
}
```

---

## `src/services/api.ts`

```typescript
import axios, { AxiosInstance } from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';
import BASE_URL from '../config/api';

const api: AxiosInstance = axios.create({
  baseURL: BASE_URL,
  timeout: 15000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Inject token ke setiap request
api.interceptors.request.use(async (config) => {
  const token = await AsyncStorage.getItem('auth_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

// Handle response error global
api.interceptors.response.use(
  (res) => res,
  async (error) => {
    if (error.response?.status === 401) {
      await AsyncStorage.multiRemove(['auth_token', 'auth_user']);
      // navigate ke login — gunakan router global atau event emitter
    }
    return Promise.reject(error);
  }
);

export default api;
```

---

## `src/utils/error.ts`

```typescript
export const stripHtml = (str: string): string =>
  str.replace(/<[^>]*>/g, '');

export const getErrorMessage = (error: any): string => {
  const data = error?.response?.data;
  if (!data) {
    if (error?.message === 'Network Error') return 'Tidak ada koneksi internet.';
    if (error?.code === 'ECONNABORTED')     return 'Koneksi timeout. Coba lagi.';
    return 'Terjadi kesalahan. Silakan coba lagi.';
  }

  // Error dengan code khusus — tangani spesifik di UI
  if (data.code) return stripHtml(data.message || 'Terjadi kesalahan.');

  // Validasi error
  if (data.errors) {
    const firstKey = Object.keys(data.errors)[0];
    return stripHtml(data.errors[firstKey][0]);
  }

  return stripHtml(data.message || 'Terjadi kesalahan.');
};

export const getValidationErrors = (error: any): Record<string, string> => {
  const errors = error?.response?.data?.errors ?? {};
  const result: Record<string, string> = {};
  for (const key in errors) {
    result[key] = stripHtml(errors[key][0]);
  }
  return result;
};
```

---

## `src/utils/statusConfig.ts`

```typescript
import { BookingStatus, OrderStatus } from '../types';

export const bookingStatusConfig: Record<BookingStatus, {
  label: string; color: string; bgColor: string; emoji: string;
}> = {
  pending:     { label: 'Menunggu',      color: '#D97706', bgColor: '#FEF3C7', emoji: '⏳' },
  confirmed:   { label: 'Dikonfirmasi', color: '#2563EB', bgColor: '#DBEAFE', emoji: '✅' },
  in_progress: { label: 'Berlangsung',  color: '#7C3AED', bgColor: '#EDE9FE', emoji: '✂️' },
  completed:   { label: 'Selesai',      color: '#059669', bgColor: '#D1FAE5', emoji: '🎉' },
  cancelled:   { label: 'Dibatalkan',   color: '#DC2626', bgColor: '#FEE2E2', emoji: '❌' },
  no_show:     { label: 'Tidak Hadir',  color: '#6B7280', bgColor: '#F3F4F6', emoji: '🚶' },
};

export const orderStatusConfig: Record<OrderStatus, {
  label: string; color: string; bgColor: string; step: number;
}> = {
  pending:    { label: 'Menunggu',      color: '#D97706', bgColor: '#FEF3C7', step: 1 },
  confirmed:  { label: 'Dikonfirmasi', color: '#2563EB', bgColor: '#DBEAFE', step: 2 },
  processing: { label: 'Diproses',     color: '#7C3AED', bgColor: '#EDE9FE', step: 3 },
  shipped:    { label: 'Dikirim',      color: '#0891B2', bgColor: '#CFFAFE', step: 4 },
  delivered:  { label: 'Diterima',     color: '#059669', bgColor: '#D1FAE5', step: 5 },
  cancelled:  { label: 'Dibatalkan',   color: '#DC2626', bgColor: '#FEE2E2', step: 0 },
  returned:   { label: 'Dikembalikan', color: '#6B7280', bgColor: '#F3F4F6', step: 0 },
};

export const paymentStatusConfig = {
  unpaid:   { label: 'Belum Bayar', color: '#D97706', bgColor: '#FEF3C7' },
  paid:     { label: 'Lunas',       color: '#059669', bgColor: '#D1FAE5' },
  refunded: { label: 'Dikembalikan',color: '#6B7280', bgColor: '#F3F4F6' },
};
```

---

## `src/utils/format.ts`

```typescript
export const formatRupiah = (amount: number): string =>
  'Rp ' + amount.toLocaleString('id-ID');

export const formatDate = (dateStr: string): string => {
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
};

export const formatDateShort = (dateStr: string): string => {
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

export const formatTime = (timeStr: string): string =>
  timeStr?.slice(0, 5) ?? '';   // "09:00:00" → "09:00"

export const formatDateTime = (isoStr: string): string => {
  const d = new Date(isoStr);
  return d.toLocaleDateString('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  });
};

export const getDiscountPercent = (price: number, discountPrice: number): number =>
  Math.round((price - discountPrice) / price * 100);
```

---

## `src/services/authService.ts`

```typescript
import api from './api';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { AuthResponse, User } from '../types';
import * as Notifications from 'expo-notifications';

const getFcmToken = async (): Promise<string | null> => {
  try {
    const { status } = await Notifications.requestPermissionsAsync();
    if (status !== 'granted') return null;
    const token = await Notifications.getExpoPushTokenAsync({
      projectId: 'YOUR_EXPO_PROJECT_ID', // ← ganti
    });
    return token.data;
  } catch {
    return null;
  }
};

export const authService = {
  async login(email: string, password: string): Promise<AuthResponse> {
    const fcm_token = await getFcmToken();
    const { data } = await api.post<AuthResponse>('/auth/login', {
      email, password, fcm_token,
    });
    await AsyncStorage.setItem('auth_token', data.data.token);
    await AsyncStorage.setItem('auth_user', JSON.stringify(data.data.user));
    return data;
  },

  async register(payload: {
    name: string; email: string; phone: string;
    password: string; password_confirmation: string;
    gender?: string; address?: string;
  }): Promise<AuthResponse> {
    const fcm_token = await getFcmToken();
    const { data } = await api.post<AuthResponse>('/auth/register', {
      ...payload, fcm_token,
    });
    await AsyncStorage.setItem('auth_token', data.data.token);
    await AsyncStorage.setItem('auth_user', JSON.stringify(data.data.user));
    return data;
  },

  async logout(): Promise<void> {
    try { await api.post('/auth/logout'); } catch {}
    await AsyncStorage.multiRemove(['auth_token', 'auth_user']);
  },

  async getProfile(): Promise<User> {
    const { data } = await api.get('/auth/profile');
    return data.data;
  },

  async updateProfile(payload: FormData): Promise<User> {
    const { data } = await api.post('/auth/profile', payload, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data.data;
  },

  async changePassword(currentPassword: string, newPassword: string): Promise<void> {
    await api.post('/auth/change-password', {
      current_password: currentPassword,
      password: newPassword,
      password_confirmation: newPassword,
    });
  },

  async updateFcmToken(): Promise<void> {
    const fcm_token = await getFcmToken();
    if (fcm_token) await api.post('/auth/fcm-token', { fcm_token });
  },

  async getStoredUser(): Promise<User | null> {
    const str = await AsyncStorage.getItem('auth_user');
    return str ? JSON.parse(str) : null;
  },
};
```

---

## `src/services/bookingService.ts`

```typescript
import api from './api';
import { Booking, PaginatedResponse, ApiResponse } from '../types';

export const bookingService = {
  // Ambil barber list → GET /barbers
  // Ambil kalender   → GET /barbers/{id}/calendar?month=2026-12
  // Ambil slot       → GET /barbers/{id}/slots?date=2026-12-20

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

  async getMyBookings(params?: {
    status?: string;
    per_page?: number;
    page?: number;
  }): Promise<PaginatedResponse<Booking>> {
    const { data } = await api.get('/bookings/my', { params });
    return data;
  },

  async getDetail(id: number): Promise<Booking> {
    const { data } = await api.get<ApiResponse<Booking>>(`/bookings/${id}`);
    return data.data;
  },

  async cancel(id: number, reason?: string): Promise<void> {
    await api.post(`/bookings/${id}/cancel`, { reason: reason ?? '' });
  },

  async submitReview(id: number, payload: {
    rating: number;
    comment?: string;
    image?: { uri: string; name: string; type: string };
  }): Promise<void> {
    // Jika ada gambar, pakai FormData
    if (payload.image) {
      const form = new FormData();
      form.append('rating', String(payload.rating));
      if (payload.comment) form.append('comment', payload.comment);
      form.append('image', payload.image as any);
      await api.post(`/bookings/${id}/review`, form, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
    } else {
      await api.post(`/bookings/${id}/review`, {
        rating: payload.rating,
        comment: payload.comment,
      });
    }
  },
};
```

---

## `src/services/orderService.ts`

```typescript
import api from './api';
import { Order, PaginatedResponse, ApiResponse } from '../types';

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

  async getMyOrders(params?: {
    status?: string;
    per_page?: number;
    page?: number;
  }): Promise<PaginatedResponse<Order>> {
    const { data } = await api.get('/orders/my', { params });
    return data;
  },

  async getDetail(id: number): Promise<Order> {
    const { data } = await api.get<ApiResponse<Order>>(`/orders/${id}`);
    return data.data;
  },

  async cancel(id: number, reason?: string): Promise<void> {
    await api.post(`/orders/${id}/cancel`, { reason: reason ?? '' });
  },

  async uploadPaymentProof(id: number, file: {
    uri: string; name: string; type: string;
  }): Promise<{ payment_proof_url: string }> {
    const form = new FormData();
    form.append('payment_proof', file as any);
    const { data } = await api.post(`/orders/${id}/payment-proof`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data.data;
  },
};
```

---

## `src/services/productService.ts`

```typescript
import api from './api';
import { Product, PaginatedResponse, ApiResponse } from '../types';

export const productService = {
  async getCategories() {
    const { data } = await api.get('/products/categories');
    return data.data;
  },

  async getFeatured(): Promise<Product[]> {
    const { data } = await api.get('/products/featured');
    return data.data;
  },

  async getList(params?: {
    category_id?: number;
    brand?: string;
    search?: string;
    featured?: boolean;
    sort_by?: 'newest' | 'price_asc' | 'price_desc' | 'popular';
    per_page?: number;
    page?: number;
  }): Promise<PaginatedResponse<Product>> {
    const { data } = await api.get('/products', { params });
    return data;
  },

  async getDetail(id: number): Promise<Product & {
    images: any[];
    reviews: any[];
    avg_rating: number;
    total_reviews: number;
  }> {
    const { data } = await api.get<ApiResponse<any>>(`/products/${id}`);
    return data.data;
  },
};
```

---

## `src/services/barberService.ts`

```typescript
import api from './api';

export const barberService = {
  async getAll() {
    const { data } = await api.get('/barbers');
    return data.data;
  },

  async getDetail(id: number) {
    const { data } = await api.get(`/barbers/${id}`);
    return data.data;
  },

  async getCalendar(id: number, month: string) {
    // month: "2026-12"
    const { data } = await api.get(`/barbers/${id}/calendar`, {
      params: { month },
    });
    return data.data; // array CalendarDay[]
  },

  async getAvailableSlots(id: number, date: string) {
    // date: "2026-12-20"
    const { data } = await api.get(`/barbers/${id}/slots`, {
      params: { date },
    });
    return data.data; // array BookingSlot[]
  },
};
```

---

## `src/services/notificationService.ts`

```typescript
import api from './api';

export const notificationService = {
  async getAll(params?: { unread?: boolean; per_page?: number; page?: number }) {
    const { data } = await api.get('/notifications', { params });
    return data; // { success, unread_count, data: paginated }
  },

  async markRead(id: number): Promise<void> {
    await api.post(`/notifications/${id}/read`);
  },

  async markAllRead(): Promise<void> {
    await api.post('/notifications/mark-all-read');
  },

  async delete(id: number): Promise<void> {
    await api.delete(`/notifications/${id}`);
  },

  async validateVoucher(params: {
    code: string;
    amount: number;
    applies_to: 'booking' | 'order';
  }) {
    const { data } = await api.post('/vouchers/validate', params);
    return data; // { success, data: { code, name, discount_amount, final_amount } }
  },

  async getActiveVouchers() {
    const { data } = await api.get('/vouchers/active');
    return data.data;
  },
};
```

---

## Contoh Screen: BookingListScreen

```tsx
// screens/BookingListScreen.tsx
import React, { useState, useEffect } from 'react';
import { View, Text, FlatList, TouchableOpacity, RefreshControl, StyleSheet } from 'react-native';
import { bookingService } from '../services/bookingService';
import { bookingStatusConfig } from '../utils/statusConfig';
import { formatDateShort, formatTime } from '../utils/format';
import { getErrorMessage } from '../utils/error';
import { Booking, BookingStatus } from '../types';

const FILTERS: { label: string; value: string }[] = [
  { label: 'Semua', value: '' },
  { label: 'Pending', value: 'pending' },
  { label: 'Konfirmasi', value: 'confirmed' },
  { label: 'Selesai', value: 'completed' },
  { label: 'Batal', value: 'cancelled' },
];

export default function BookingListScreen({ navigation }: any) {
  const [bookings, setBookings] = useState<Booking[]>([]);
  const [status, setStatus] = useState('');
  const [loading, setLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);

  const fetchBookings = async (p = 1, reset = false) => {
    if (loading) return;
    setLoading(true);
    try {
      const res = await bookingService.getMyBookings({
        status: status || undefined,
        per_page: 10,
        page: p,
      });
      const newData = res.data.data;
      setBookings(reset ? newData : (prev) => [...prev, ...newData]);
      setHasMore(res.data.current_page < res.data.last_page);
      setPage(p);
    } catch (err) {
      alert(getErrorMessage(err));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  useEffect(() => { fetchBookings(1, true); }, [status]);

  const onRefresh = () => { setRefreshing(true); fetchBookings(1, true); };
  const onEndReached = () => { if (hasMore && !loading) fetchBookings(page + 1); };

  const renderItem = ({ item }: { item: Booking }) => {
    const cfg = bookingStatusConfig[item.status];
    return (
      <TouchableOpacity
        style={styles.card}
        onPress={() => navigation.navigate('BookingDetail', { id: item.id })}
      >
        <View style={styles.cardRow}>
          <Text style={styles.code}>{item.booking_code}</Text>
          <View style={[styles.badge, { backgroundColor: cfg.bgColor }]}>
            <Text style={[styles.badgeText, { color: cfg.color }]}>
              {cfg.emoji} {cfg.label}
            </Text>
          </View>
        </View>
        <Text style={styles.barberName}>{item.barber?.name}</Text>
        <Text style={styles.dateText}>
          {formatDateShort(item.booking_date)} · {formatTime(item.start_time)} – {formatTime(item.end_time)}
        </Text>
        <Text style={styles.price}>Rp {item.total_price.toLocaleString('id-ID')}</Text>

        {/* Aksi cepat berdasarkan flags dari API */}
        <View style={styles.actions}>
          {item.can_cancel && (
            <TouchableOpacity
              style={styles.cancelBtn}
              onPress={() => navigation.navigate('BookingDetail', { id: item.id, openCancel: true })}
            >
              <Text style={styles.cancelBtnText}>Batalkan</Text>
            </TouchableOpacity>
          )}
          {item.can_review && (
            <TouchableOpacity
              style={styles.reviewBtn}
              onPress={() => navigation.navigate('WriteReview', { bookingId: item.id })}
            >
              <Text style={styles.reviewBtnText}>Beri Ulasan</Text>
            </TouchableOpacity>
          )}
        </View>
      </TouchableOpacity>
    );
  };

  return (
    <View style={styles.container}>
      {/* Filter Chips */}
      <View style={styles.filters}>
        {FILTERS.map((f) => (
          <TouchableOpacity
            key={f.value}
            style={[styles.chip, status === f.value && styles.chipActive]}
            onPress={() => setStatus(f.value)}
          >
            <Text style={[styles.chipText, status === f.value && styles.chipTextActive]}>
              {f.label}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      <FlatList
        data={bookings}
        keyExtractor={(i) => String(i.id)}
        renderItem={renderItem}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
        onEndReached={onEndReached}
        onEndReachedThreshold={0.3}
        ListEmptyComponent={
          !loading ? <Text style={styles.empty}>Tidak ada booking.</Text> : null
        }
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container:    { flex: 1, backgroundColor: '#F9FAFB' },
  filters:      { flexDirection: 'row', padding: 12, gap: 8 },
  chip:         { paddingHorizontal: 14, paddingVertical: 6, borderRadius: 999, backgroundColor: '#E5E7EB' },
  chipActive:   { backgroundColor: '#F59E0B' },
  chipText:     { fontSize: 13, color: '#6B7280' },
  chipTextActive:{ color: '#1C1917', fontWeight: '600' },
  card:         { backgroundColor: '#fff', marginHorizontal: 12, marginBottom: 10, padding: 14, borderRadius: 16, shadowColor: '#000', shadowOpacity: 0.05, shadowRadius: 4, elevation: 2 },
  cardRow:      { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 },
  code:         { fontFamily: 'monospace', fontSize: 13, fontWeight: '700', color: '#F59E0B' },
  badge:        { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999 },
  badgeText:    { fontSize: 11, fontWeight: '600' },
  barberName:   { fontSize: 15, fontWeight: '600', color: '#111827' },
  dateText:     { fontSize: 13, color: '#6B7280', marginTop: 2 },
  price:        { fontSize: 15, fontWeight: '700', color: '#111827', marginTop: 4 },
  actions:      { flexDirection: 'row', gap: 8, marginTop: 10 },
  cancelBtn:    { paddingHorizontal: 14, paddingVertical: 7, borderRadius: 10, backgroundColor: '#FEE2E2' },
  cancelBtnText:{ color: '#DC2626', fontSize: 13, fontWeight: '600' },
  reviewBtn:    { paddingHorizontal: 14, paddingVertical: 7, borderRadius: 10, backgroundColor: '#FEF3C7' },
  reviewBtnText:{ color: '#D97706', fontSize: 13, fontWeight: '600' },
  empty:        { textAlign: 'center', color: '#9CA3AF', marginTop: 40 },
});
```

---

## Contoh Screen: OrderListScreen

```tsx
// screens/OrderListScreen.tsx
import React, { useState, useEffect } from 'react';
import { View, Text, FlatList, TouchableOpacity, RefreshControl, StyleSheet } from 'react-native';
import { orderService } from '../services/orderService';
import { orderStatusConfig, paymentStatusConfig } from '../utils/statusConfig';
import { formatDateShort, formatRupiah } from '../utils/format';
import { getErrorMessage } from '../utils/error';
import { Order } from '../types';

export default function OrderListScreen({ navigation }: any) {
  const [orders, setOrders] = useState<Order[]>([]);
  const [status, setStatus] = useState('');
  const [refreshing, setRefreshing] = useState(false);

  const fetchOrders = async (reset = false) => {
    try {
      const res = await orderService.getMyOrders({ status: status || undefined });
      setOrders(res.data.data);
    } catch (err) {
      alert(getErrorMessage(err));
    } finally {
      setRefreshing(false);
    }
  };

  useEffect(() => { fetchOrders(true); }, [status]);

  const renderItem = ({ item }: { item: Order }) => {
    const sCfg = orderStatusConfig[item.status];
    const pCfg = paymentStatusConfig[item.payment_status];

    return (
      <TouchableOpacity
        style={styles.card}
        onPress={() => navigation.navigate('OrderDetail', { id: item.id })}
      >
        <View style={styles.row}>
          <Text style={styles.code}>{item.order_code}</Text>
          <View style={[styles.badge, { backgroundColor: sCfg.bgColor }]}>
            <Text style={[styles.badgeText, { color: sCfg.color }]}>{sCfg.label}</Text>
          </View>
        </View>

        <Text style={styles.meta}>
          {item.items?.length ?? 0} item · {formatDateShort(item.created_at)}
        </Text>

        <View style={styles.row}>
          <Text style={styles.total}>{formatRupiah(item.total_amount)}</Text>
          <View style={[styles.payBadge, { backgroundColor: pCfg.bgColor }]}>
            <Text style={[styles.payText, { color: pCfg.color }]}>{pCfg.label}</Text>
          </View>
        </View>

        {/* Aksi berdasarkan flags dari API */}
        <View style={styles.actions}>
          {item.can_upload_proof && (
            <TouchableOpacity
              style={styles.proofBtn}
              onPress={() => navigation.navigate('UploadProof', { orderId: item.id })}
            >
              <Text style={styles.proofBtnText}>Upload Bukti Bayar</Text>
            </TouchableOpacity>
          )}
          {item.can_cancel && (
            <TouchableOpacity
              style={styles.cancelBtn}
              onPress={() => navigation.navigate('OrderDetail', { id: item.id, openCancel: true })}
            >
              <Text style={styles.cancelBtnText}>Batalkan</Text>
            </TouchableOpacity>
          )}
        </View>
      </TouchableOpacity>
    );
  };

  return (
    <FlatList
      style={{ backgroundColor: '#F9FAFB' }}
      data={orders}
      keyExtractor={(i) => String(i.id)}
      renderItem={renderItem}
      refreshControl={
        <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); fetchOrders(true); }} />
      }
      ListEmptyComponent={<Text style={styles.empty}>Tidak ada pesanan.</Text>}
    />
  );
}

const styles = StyleSheet.create({
  card:          { backgroundColor: '#fff', margin: 12, marginBottom: 0, padding: 14, borderRadius: 16, elevation: 2 },
  row:           { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 4 },
  code:          { fontFamily: 'monospace', fontSize: 13, fontWeight: '700', color: '#F59E0B' },
  badge:         { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999 },
  badgeText:     { fontSize: 11, fontWeight: '600' },
  meta:          { fontSize: 12, color: '#9CA3AF', marginBottom: 6 },
  total:         { fontSize: 16, fontWeight: '700', color: '#111827' },
  payBadge:      { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999 },
  payText:       { fontSize: 11, fontWeight: '600' },
  actions:       { flexDirection: 'row', gap: 8, marginTop: 10 },
  proofBtn:      { paddingHorizontal: 14, paddingVertical: 7, borderRadius: 10, backgroundColor: '#DBEAFE' },
  proofBtnText:  { color: '#2563EB', fontSize: 13, fontWeight: '600' },
  cancelBtn:     { paddingHorizontal: 14, paddingVertical: 7, borderRadius: 10, backgroundColor: '#FEE2E2' },
  cancelBtnText: { color: '#DC2626', fontSize: 13, fontWeight: '600' },
  empty:         { textAlign: 'center', color: '#9CA3AF', marginTop: 40 },
});
```

---

## Contoh: Product Card (dengan guard stok)

```tsx
// components/ProductCard.tsx
import React from 'react';
import { View, Text, Image, TouchableOpacity, StyleSheet } from 'react-native';
import { Product } from '../types';
import { formatRupiah, getDiscountPercent } from '../utils/format';

interface Props {
  product: Product;
  onPress: () => void;
  onAddToCart: () => void;
}

export default function ProductCard({ product, onPress, onAddToCart }: Props) {
  return (
    <TouchableOpacity style={styles.card} onPress={onPress}>
      {product.image ? (
        <Image source={{ uri: product.image }} style={styles.image} />
      ) : (
        <View style={[styles.image, styles.imagePlaceholder]} />
      )}

      {/* Badge diskon */}
      {product.has_discount && product.discount_price && (
        <View style={styles.discountBadge}>
          <Text style={styles.discountText}>
            {getDiscountPercent(product.price, product.discount_price)}% OFF
          </Text>
        </View>
      )}

      {/* Badge stok habis */}
      {!product.is_in_stock && (
        <View style={styles.outOfStockOverlay}>
          <Text style={styles.outOfStockText}>Stok Habis</Text>
        </View>
      )}

      <View style={styles.info}>
        {product.brand && <Text style={styles.brand}>{product.brand}</Text>}
        <Text style={styles.name} numberOfLines={2}>{product.name}</Text>

        <View style={styles.priceRow}>
          <Text style={styles.price}>{formatRupiah(product.final_price)}</Text>
          {product.has_discount && (
            <Text style={styles.originalPrice}>{formatRupiah(product.price)}</Text>
          )}
        </View>

        <TouchableOpacity
          style={[styles.addBtn, !product.is_in_stock && styles.addBtnDisabled]}
          onPress={onAddToCart}
          disabled={!product.is_in_stock}
        >
          <Text style={styles.addBtnText}>
            {product.is_in_stock ? 'Tambah' : 'Habis'}
          </Text>
        </TouchableOpacity>
      </View>
    </TouchableOpacity>
  );
}

const styles = StyleSheet.create({
  card:               { backgroundColor: '#fff', borderRadius: 16, overflow: 'hidden', elevation: 2, width: 170 },
  image:              { width: '100%', height: 150, resizeMode: 'cover' },
  imagePlaceholder:   { backgroundColor: '#F3F4F6' },
  discountBadge:      { position: 'absolute', top: 8, left: 8, backgroundColor: '#EF4444', borderRadius: 999, paddingHorizontal: 7, paddingVertical: 3 },
  discountText:       { color: '#fff', fontSize: 10, fontWeight: '700' },
  outOfStockOverlay:  { position: 'absolute', top: 0, left: 0, right: 0, height: 150, backgroundColor: 'rgba(0,0,0,0.4)', justifyContent: 'center', alignItems: 'center' },
  outOfStockText:     { color: '#fff', fontWeight: '700', fontSize: 14 },
  info:               { padding: 10 },
  brand:              { fontSize: 11, color: '#9CA3AF', marginBottom: 2 },
  name:               { fontSize: 13, fontWeight: '600', color: '#111827', marginBottom: 6 },
  priceRow:           { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 8 },
  price:              { fontSize: 14, fontWeight: '700', color: '#111827' },
  originalPrice:      { fontSize: 11, color: '#9CA3AF', textDecorationLine: 'line-through' },
  addBtn:             { backgroundColor: '#F59E0B', borderRadius: 10, paddingVertical: 8, alignItems: 'center' },
  addBtnDisabled:     { backgroundColor: '#E5E7EB' },
  addBtnText:         { color: '#1C1917', fontSize: 13, fontWeight: '700' },
});
```

---

## Poin Penting — Jangan Sampai Salah

| ❌ Jangan | ✅ Lakukan |
|-----------|-----------|
| Hitung sendiri `can_cancel` di frontend | Gunakan `booking.can_cancel` dari API |
| Hitung sendiri `can_review` di frontend | Gunakan `booking.can_review` dari API |
| Hitung sendiri `can_upload_proof` | Gunakan `order.can_upload_proof` dari API |
| Tampilkan semua status hardcode | Gunakan `status_label` dari API untuk teks |
| Cache stok > 5 menit | Re-fetch saat screen focus |
| Tampilkan `<strong>` HTML di mobile | Gunakan `stripHtml()` dari `utils/error.ts` |
| Buat logika batal sendiri | Cek `can_cancel` lalu panggil service |

---

*Hafer Barber Shop — Backend v2.1 | Frontend Guide | Desember 2026*
