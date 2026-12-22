<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class RiderController extends Controller
{
    public function index()
    {
        $riders = User::where('role', 'rider')
            ->withCount(['restockSebagaiRider as total_pengantaran' => fn ($q) => $q->where('status', 'selesai')])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('owner.rider.index', compact('riders'));
    }

    public function create()
    {
        return view('owner.rider.create');
    }

    public function store(Request $r)
    {
        $r->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
        ]);

        User::create([
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone,
            'password' => Hash::make($r->password),
            'role' => 'rider',
            'is_active' => true,
        ]);

        return redirect()->route('owner.rider.index')->with('success', 'Rider berhasil ditambahkan.');
    }

    public function edit(User $rider)
    {
        abort_unless($rider->role === 'rider', 404);

        return view('owner.rider.edit', compact('rider'));
    }

    public function update(Request $r, User $rider)
    {
        abort_unless($rider->role === 'rider', 404);

        $r->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $rider->id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|min:8|confirmed',
        ]);

        $rider->update([
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone,
            'is_active' => $r->boolean('is_active'),
        ]);

        if ($r->filled('password')) {
            $rider->update(['password' => Hash::make($r->password)]);
        }

        return redirect()->route('owner.rider.index')->with('success', 'Data rider diperbarui.');
    }

    public function toggleStatus(User $rider)
    {
        abort_unless($rider->role === 'rider', 404);
        $rider->update(['is_active' => ! $rider->is_active]);

        return back()->with('success', 'Status rider diperbarui.');
    }
}

