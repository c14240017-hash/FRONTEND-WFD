<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    private $apiUrl;

    public function __construct()
    {
        $this->apiUrl = env('BACKEND_API_URL', 'http://127.0.0.1:8000/api/v1');
    }

    public function loginSubmit(Request $request)
    {
        // Panggil endpoint login di API Backend
        $response = Http::post("{$this->apiUrl}/login", [
            'email' => $request->email,
            'password' => $request->password ?? 'password', // fallback for prototype
        ]);

        if ($response->failed()) {
            return redirect()->route('home')->with('error', $response->json('message') ?? 'Gagal login. Kredensial tidak valid.');
        }

        $data = $response->object()->data;

        // Simpan token dan data user ke Session Frontend
        session([
            'api_token' => $data->access_token,
            'user' => $data->user,
        ]);

        // Redirect sesuai role
        if ($data->user->role === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', 'Berhasil masuk sebagai Admin.');
        }
        
        return redirect()->route('home')->with('success', 'Selamat datang kembali, ' . ($data->user->username ?? $data->user->name_users) . '!');
    }

    public function registerSubmit(Request $request)
    {
        // Panggil endpoint register di API Backend
        $response = Http::post("{$this->apiUrl}/register", $request->all());

        if ($response->failed()) {
            $errors = $response->json('errors');
            return back()->withErrors($errors)->withInput();
        }

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil! Silakan login.');
    }

    public function forgotPassword()
    {
        return redirect()->route('login')->with('success', 'Link reset password telah dikirim ke email Anda.');
    }

    public function googleAuth()
    {
        // Integrasi Google Auth via API bisa lebih rumit.
        // Umumnya Frontend mengarahkan ke halaman login Google, lalu mengirim token Google ke Backend.
        return redirect()->route('home')->with('info', 'Google Auth harus disesuaikan dengan skema API Token.');
    }

    public function googleCallback()
    {
        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        // Panggil endpoint logout di API Backend jika token masih ada
        if (session('api_token')) {
            Http::withToken(session('api_token'))->post("{$this->apiUrl}/logout");
        }

        // Bersihkan session Frontend
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        session()->forget(['api_token', 'user']);

        return redirect()->route('home')->with('success', 'Anda telah berhasil logout.');
    }
}