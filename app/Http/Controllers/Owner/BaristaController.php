<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BaristaController extends Controller
{
    public function index()
    {
        $baristas = User::where('role', 'barista')
            ->withCount(['productions as total_batch' => fn ($q) => $q->where('status', 'selesai')])
            ->withSum(['productions as total_cup' => fn ($q) => $q->where('status', 'selesai')], 'qty_hasil')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('owner.barista.index', compact('baristas'));
    }

    public function create()
    {
        return view('owner.barista.create');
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
            'role' => 'barista',
            'is_active' => true,
        ]);

        return redirect()->route('owner.barista.index')->with('success', 'Barista berhasil ditambahkan.');
    }

    public function edit(User $barista)
    {
        abort_unless($barista->role === 'barista', 404);

        return view('owner.barista.edit', compact('barista'));
    }

    public function update(Request $r, User $barista)
    {
        abort_unless($barista->role === 'barista', 404);

        $r->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $barista->id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|min:8|confirmed',
        ]);

        $barista->update([
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone,
            'is_active' => $r->boolean('is_active'),
        ]);

        if ($r->filled('password')) {
            $barista->update(['password' => Hash::make($r->password)]);
        }

        return redirect()->route('owner.barista.index')->with('success', 'Data barista diperbarui.');
    }

    public function toggleStatus(User $barista)
    {
        abort_unless($barista->role === 'barista', 404);
        $barista->update(['is_active' => ! $barista->is_active]);

        return back()->with('success', 'Status barista diperbarui.');
    }
}

