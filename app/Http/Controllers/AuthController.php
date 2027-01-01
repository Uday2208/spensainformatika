<?php

namespace App\Http\Controllers;

use App\Services\FileStorageService;
use App\Support\Audit;
use App\Support\SesiPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Jika user adalah siswa namun profil siswanya sudah tidak ada (kelas terhapus), tolak login
            if ($user->role === 'siswa' && ! $user->siswa) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($request->wantsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Akun siswa ini sudah tidak aktif / kelas telah dihapus.',
                    ], 403);
                }

                return back()->withErrors([
                    'username' => 'Akun siswa ini sudah tidak aktif / kelas telah dihapus.',
                ])->onlyInput('username');
            }

            RateLimiter::clear('login:'.$request->input('username').'|'.$request->ip());
            $request->session()->regenerate();
            Audit::catat('login', 'users', $user->id, "Login {$user->name} ({$user->role})");
            if ($request->wantsJson()) {
                // Reaksi robot berhasil di halaman login, lalu JS menuju redirect ini.
                return response()->json([
                    'ok' => true,
                    'nama' => $user->name,
                    'redirect' => $this->redirectBasedOnRole($user)->getTargetUrl(),
                ]);
            }

            return $this->redirectBasedOnRole($user);
        }

        Audit::catat('login_gagal', null, null,
            'Login gagal untuk username '.mb_substr((string) $request->input('username'), 0, 60));
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => false,
                'message' => 'Username atau password salah.',
            ], 422);
        }

        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            Audit::catat('logout', 'users', Auth::id(), 'Logout '.Auth::user()->name);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Halaman ganti password sendiri (guru & admin). */
    public function showGantiPassword()
    {
        abort_unless(in_array(Auth::user()->role, ['guru', 'admin'], true), 403);

        return view('auth.ganti-password', [
            'wajib' => ! empty(Auth::user()->must_change_password),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        abort_unless(in_array($user->role, ['guru', 'admin'], true), 403);
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $data = ['password' => Hash::make($request->password)];
        if (Schema::hasColumn('users', 'must_change_password')) {
            $data['must_change_password'] = false;
        }
        $user->update($data);

        // Tendang session perangkat lain + cabut remember token;
        // session ini dipertahankan lalu diperbarui id-nya.
        SesiPengguna::tendangSemua($user, $request->session()->getId());
        $request->session()->regenerate();
        Audit::catat('ganti_password_sendiri', 'users', $user->id, "Ganti password sendiri ({$user->role})");

        return $this->redirectBasedOnRole($user)
            ->with('success', 'Password berhasil diganti. Perangkat lain sudah dikeluarkan dan harus login ulang.');
    }

    private function redirectBasedOnRole($user)
    {
        if (in_array($user->role, ['guru', 'admin'], true) && ! empty($user->must_change_password)) {
            return redirect()->route('ganti-password');
        }
        if ($user->role === 'admin') {
            return redirect('/app/dashboard-admin');
        } elseif ($user->role === 'guru') {
            return redirect('/app/dashboard-guru');
        } elseif ($user->role === 'siswa') {
            return redirect('/app/dashboard-siswa');
        }

        return redirect('/');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user = Auth::user();

        if ($request->hasFile('avatar')) {
            try {
                // Upload baru DULU sebelum menghapus yang lama
                $newAvatarPath = FileStorageService::upload($request->file('avatar'), 'avatars');

                // Simpan referensi avatar lama
                $oldAvatar = $user->avatar;

                // Simpan avatar baru ke database
                $user->avatar = $newAvatarPath;
                $user->save();

                // Hapus avatar lama SETELAH avatar baru berhasil tersimpan
                if ($oldAvatar && ! str_starts_with($oldAvatar, 'data:image')) {
                    FileStorageService::delete($oldAvatar, 'avatars');
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Foto profil berhasil diperbarui.',
                        'avatar_url' => $user->avatar_url,
                    ]);
                }

                return back()->with('success', 'Foto profil berhasil diperbarui.');
            } catch (\Exception $e) {
                Log::error('Gagal unggah avatar', ['error' => $e->getMessage()]);
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Foto gagal diunggah. Coba foto lain atau ulangi beberapa saat lagi.',
                    ], 500);
                }

                return back()->with('error', 'Gagal mengunggah foto. Silakan coba lagi.');
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => 'File foto tidak ditemukan.',
            ], 400);
        }

        return back()->with('error', 'File foto tidak diterima oleh server.');
    }
}
