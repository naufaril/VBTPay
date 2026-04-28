<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function checkAdmin(): bool
    {
        /** @var User $user */
        $user = Auth::user();
        return $user->hasAnyRole(['pengurus', 'bendahara']);
    }

    public function index(Request $request): JsonResponse
    {
        if (!$this->checkAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $users = User::with('roles')
            ->when($request->role,   fn($q) => $q->role($request->role))
            ->when($request->search, fn($q) => $q->where(function($q2) use ($request) {
                $q2->where('name', 'like', "%{$request->search}%")
                   ->orWhere('email', 'like', "%{$request->search}%");
            }))
            ->orderBy('name')
            ->paginate(20);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$this->checkAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:users',
            'password'        => 'required|string|min:6',
            'role'            => 'required|in:warga,pengurus,bendahara,satpam,vendor',
            'phone'           => 'nullable|string|max:20',
            'block_number'    => 'nullable|string|max:10',
            'house_number'    => 'nullable|string|max:10',
            'whatsapp_number' => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name'            => $data['name'],
            'email'           => $data['email'],
            'password'        => Hash::make($data['password']),
            'phone'           => $data['phone'] ?? null,
            'block_number'    => $data['block_number'] ?? null,
            'house_number'    => $data['house_number'] ?? null,
            'whatsapp_number' => $data['whatsapp_number'] ?? null,
            'is_active'       => true,
        ]);

        $user->assignRole($data['role']);

        return response()->json([
            'message' => 'User berhasil ditambahkan',
            'user'    => $user->load('roles'),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        if (!$this->checkAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json($user->load('roles', 'bills', 'complaints'));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if (!$this->checkAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'email'           => 'sometimes|email|unique:users,email,' . $user->id,
            'password'        => 'sometimes|nullable|string|min:6',
            'role'            => 'sometimes|in:warga,pengurus,bendahara,satpam,vendor',
            'phone'           => 'nullable|string|max:20',
            'block_number'    => 'nullable|string|max:10',
            'house_number'    => 'nullable|string|max:10',
            'whatsapp_number' => 'nullable|string|max:20',
            'is_active'       => 'sometimes|boolean',
        ]);

        // Hash password kalau diisi
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        // Pisahkan role dari data update
        $role = $data['role'] ?? null;
        unset($data['role']);

        $user->update($data);

        if ($role) {
            $user->syncRoles([$role]);
        }

        return response()->json([
            'message' => 'User berhasil diperbarui',
            'user'    => $user->fresh()->load('roles'),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if (!$this->checkAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Jangan hapus diri sendiri
        if ($user->id === Auth::id()) {
            return response()->json(['message' => 'Tidak bisa menghapus akun sendiri'], 422);
        }

        $user->delete();
        return response()->json(['message' => 'User berhasil dihapus']);
    }

    public function roles(): JsonResponse
    {
        $roles = Role::orderBy('name')->get();
        return response()->json($roles);
    }
}