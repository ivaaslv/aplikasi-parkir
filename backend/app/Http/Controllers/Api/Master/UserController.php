<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\UserRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
{
    $perPage = min(100, max(1, (int) request()->input('per_page', 20)));
    $paginator = User::select(['id_user', 'nama_lengkap', 'username', 'role', 'status_aktif', 'created_at'])
        ->orderByDesc('id_user')
        ->paginate($perPage);

    return response()->json([
        'success' => true,
        'data' => $paginator->items(),
        'meta' => [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ],
    ], 200);
}
    public function store(UserRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status_aktif' => array_key_exists('status_aktif', $validated)
                ? (int) filter_var($validated['status_aktif'], FILTER_VALIDATE_BOOLEAN)
                : 1,
        ]);

        LogAktivitas::create([
            'id_user' => auth('api')->id(),
            'aktivitas' => "Menambah user {$user->username} ({$user->role})",
            'status' => 'berhasil',
            'waktu_aktivitas' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil ditambahkan',
            'data' => $user,
        ], 201);
    }

    public function show(string $id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $user,
        ], 200);
    }

    public function update(UserRequest $request, string $id)
    {
        $user = User::find($id);

        if (! $user) {
            LogAktivitas::create([
                'id_user' => auth('api')->id(),
                'aktivitas' => "Gagal mengubah user (ID #{$id} tidak ditemukan)",
                'status' => 'gagal',
                'waktu_aktivitas' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan',
            ], 404);
        }

        $validated = $request->validated();
        $payload = [];

        foreach (['nama_lengkap', 'username', 'role'] as $field) {
            if (array_key_exists($field, $validated)) {
                $payload[$field] = $validated[$field];
            }
        }

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if (array_key_exists('status_aktif', $validated)) {
            $payload['status_aktif'] = (int) filter_var($validated['status_aktif'], FILTER_VALIDATE_BOOLEAN);
        }

        $user->update($payload);

        LogAktivitas::create([
            'id_user' => auth('api')->id(),
            'aktivitas' => "Mengubah data user {$user->username}",
            'status' => 'berhasil',
            'waktu_aktivitas' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil diperbarui',
            'data' => $user->fresh(),
        ], 200);
    }

    public function destroy(string $id)
    {
        $user = User::find($id);

        if (! $user) {
            LogAktivitas::create([
                'id_user' => auth('api')->id(),
                'aktivitas' => "Gagal menghapus user (ID #{$id} tidak ditemukan)",
                'status' => 'gagal',
                'waktu_aktivitas' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan',
            ], 404);
        }

        if ((int) $user->id_user === (int) auth('api')->id()) {
            LogAktivitas::create([
                'id_user' => auth('api')->id(),
                'aktivitas' => "Gagal menghapus user {$user->username}: tidak dapat menghapus akun sendiri",
                'status' => 'gagal',
                'waktu_aktivitas' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Tidak bisa menghapus akun sendiri yang sedang login',
            ], 400);
        }

        $username = $user->username;

        try {
            $user->delete();
        } catch (QueryException $e) {
            LogAktivitas::create([
                'id_user' => auth('api')->id(),
                'aktivitas' => "Gagal menghapus user {$username}: masih terhubung dengan data transaksi/kendaraan",
                'status' => 'gagal',
                'waktu_aktivitas' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'User tidak dapat dihapus karena masih terhubung dengan riwayat data sistem',
            ], 409);
        }

        LogAktivitas::create([
            'id_user' => auth('api')->id(),
            'aktivitas' => "Menghapus user {$username}",
            'status' => 'berhasil',
            'waktu_aktivitas' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil dihapus',
        ], 200);
    }
}