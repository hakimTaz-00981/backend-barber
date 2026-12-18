<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarberProfile;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::latest();

        if ($request->filled('role'))   $query->where('role', $request->role);
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%')
                  ->orWhere('email', 'like', '%'.$request->search.'%')
                  ->orWhere('phone', 'like', '%'.$request->search.'%');
        }

        $users = $query->paginate(15)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load('barberProfile');

        $stats = [];
        if ($user->isCustomer()) {
            $stats = [
                'total_bookings'  => $user->bookingsAsCustomer()->count(),
                'completed'       => $user->bookingsAsCustomer()->where('status', 'completed')->count(),
                'total_orders'    => $user->orders()->count(),
                'total_spent'     => $user->bookingsAsCustomer()->where('status', 'completed')->sum('total_price'),
            ];
        } elseif ($user->isBarber()) {
            $stats = [
                'total_bookings'  => $user->bookingsAsBarber()->count(),
                'completed'       => $user->bookingsAsBarber()->where('status', 'completed')->count(),
                'revenue'         => $user->bookingsAsBarber()->where('status', 'completed')->sum('total_price'),
                'rating'          => $user->barberProfile?->rating ?? 0,
            ];
        }

        return view('admin.users.show', compact('user', 'stats'));
    }

    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun {$user->name} {$status}.");
    }

    public function createBarber()
    {
        return view('admin.users.create-barber');
    }

    public function storeBarber(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:100',
            'email'            => 'required|email|unique:users,email',
            'phone'            => 'required|string|max:20|unique:users,phone',
            'password'         => 'required|min:8',
            'nickname'         => 'nullable|string|max:60',
            'bio'              => 'nullable|string',
            'experience_years' => 'nullable|integer|min:0',
            'specialization'   => 'nullable|string|max:200',
        ]);

        $user = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'phone'     => $validated['phone'],
            'password'  => $validated['password'],
            'role'      => 'barber',
            'is_active' => true,
        ]);

        BarberProfile::create([
            'user_id'          => $user->id,
            'nickname'         => $validated['nickname'] ?? null,
            'bio'              => $validated['bio'] ?? null,
            'experience_years' => $validated['experience_years'] ?? 0,
            'specialization'   => $validated['specialization'] ?? null,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Barber berhasil ditambahkan.');
    }
}
