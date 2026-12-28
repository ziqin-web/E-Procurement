<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['division', 'roles'])->latest();

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        if ($request->filled('role')) {
            $query->role($request->string('role'));
        }

        if ($request->filled('division_id')) {
            $query->where('division_id', $request->integer('division_id'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->boolean('status'));
        }

        return response()->json($query->paginate(min((int) $request->input('per_page', 15), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'is_active' => ['boolean'],
        ]);

        $roles = $data['roles'] ?? [];
        unset($data['roles']);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $data['is_active'] ?? true;

        $user = User::create($data);
        $user->syncRoles($roles);

        Audit::log('created', $user, 'User baru dibuat');

        return response()->json($user->load('division', 'roles'), 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(User::with(['division', 'roles', 'vendor'])->findOrFail($id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'is_active' => ['boolean'],
        ]);

        $roles = $data['roles'] ?? null;
        unset($data['roles']);

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        if ($roles !== null) {
            $user->syncRoles($roles);
        }

        Audit::log('updated', $user, 'User diperbarui');

        return response()->json($user->fresh(['division', 'roles']));
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Tidak bisa menghapus akun sendiri.'], 422);
        }

        $user->delete();
        Audit::log('deleted', $user, 'User dihapus');

        return response()->json(['deleted' => true]);
    }

    // reset password oleh admin, sekalian cabut semua token user
    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:8']]);

        $user = User::findOrFail($id);
        $user->update(['password' => Hash::make($data['password'])]);
        $user->tokens()->delete();

        Audit::log('password_reset', $user, 'Password direset admin');

        return response()->json(['message' => 'Password berhasil direset.']);
    }
}
