<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Http\Responses\ApiResponses;

class UserAdminController extends Controller
{
    use ApiResponses;

    // GET /api/admin/users?role=manicurist|admin|client
    public function index(Request $request)
    {
        $auth = $request->user();
        if (!$auth || !$auth->isAdmin()) {
            return $this->fail('No autorizado', 403);
        }

        $query = User::query()->select('id','name','email','role','specialty');
        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }
        return $this->ok($query->orderBy('name')->paginate(20), 'Usuarios listados');
    }

    // POST /api/admin/users
    public function store(Request $request)
    {
        $auth = $request->user();
        if (!$auth || !$auth->isAdmin()) {
            return $this->fail('No autorizado', 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|string|email|max:100|unique:users',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:30',
            'role' => 'required|in:manicurist,admin',
            'specialty' => 'nullable|in:hands,feet'
        ]);

        if ($validated['role'] === 'manicurist' && empty($validated['specialty'])) {
            return $this->fail('La manicurista requiere specialty hands|feet', 422);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'specialty' => $validated['specialty'] ?? null,
        ]);

        return $this->created($user, 'Usuario creado');
    }

    // PATCH /api/admin/users/{user}/role
    public function updateRole(Request $request, User $user)
    {
        $auth = $request->user();
        if (!$auth || !$auth->isAdmin()) {
            return $this->fail('No autorizado', 403);
        }

        $validated = $request->validate([
            'role' => 'required|in:client,manicurist,admin',
            'specialty' => 'nullable|in:hands,feet'
        ]);

        if ($validated['role'] === 'manicurist' && empty($validated['specialty'])) {
            return $this->fail('La manicurista requiere specialty hands|feet', 422);
        }

        $user->update([
            'role' => $validated['role'],
            'specialty' => $validated['role'] === 'manicurist' ? ($validated['specialty'] ?? $user->specialty) : null,
        ]);

        return $this->ok($user->fresh(), 'Rol actualizado');
    }
}


