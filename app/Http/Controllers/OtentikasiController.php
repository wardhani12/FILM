<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OtentikasiController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'userId' => 'required',
            'password' => 'required',
        ]);

        // Check if userId is email, name, or numeric id
        $query = Pengguna::where('email', $request->userId)
            ->orWhere('name', $request->userId);

        if (is_numeric($request->userId)) {
            $query->orWhere('id', (int)$request->userId);
        }

        $pengguna = $query->first();

        if (!$pengguna || sha1($request->password) !== $pengguna->password) {
            return back()->withErrors([
                'userId' => 'Kredensial tidak valid. Periksa kembali User ID / Email dan kata sandi Anda.',
            ])->withInput(['userId' => $request->userId]);
        }

        Auth::login($pengguna);
        $request->session()->regenerate();
        session(['active_user_id' => $pengguna->id]);

        return redirect()->intended('/home');
    }

    public function register(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:4',
        ]);

        $pengguna = Pengguna::create([
            'name' => explode('@', $request->email)[0],
            'email' => $request->email,
            'password' => sha1($request->password),
        ]);

        return redirect('/login')->with('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('cinematch.home')->with('success', 'Anda telah keluar dari akun.');
    }
}
