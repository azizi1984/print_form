<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Models\User;
use App\Enums\Status;

class AuthController extends Controller
{

    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'profile_id' => ['required', 'string'],
        ]);

        if (Auth::attempt([
            'username' => $credentials['username'], 
            'password' => $credentials['password'], 
            'profile_id' => $credentials['profile_id'],
            'status' => Status::Active->value
        ])) {
            
            $request->session()->regenerate();
 
            return redirect()->intended('dashboard'); 
        }
        
        return back()->withErrors([
            'username' => 'ชื่อผู้ใช้งาน รหัสผ่าน หรือ Profile ID ไม่ถูกต้อง',
        ])->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout(); 

        $request->session()->invalidate(); 
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function autoLogin(Request $request): RedirectResponse
    {
        $token = $request->input('token');

        if (empty($token) || !is_string($token)) {
            return redirect('/login')->withErrors(['username' => 'ไม่พบ Token สำหรับเข้าสู่ระบบ หรือ Token ไม่ถูกต้อง']);
        }

        $hashedToken = hash('sha256', $token);

        $user = User::where(function ($query) use ($hashedToken, $token) {
            $query->where('temporary_token', $hashedToken)
                ->orWhere('temporary_token', $token);
        })
            ->where('status', Status::Active->value)
            ->first();

        if ($user) {
            $isExpired = !$user->temporary_token_expires_at || now()->greaterThan($user->temporary_token_expires_at);

            // ล้าง temporary token ทันทีไม่ว่าจะสำเร็จหรือหมดอายุ (One-time use)
            $user->temporary_token = null;
            $user->temporary_token_expires_at = null;
            $user->save();

            if ($isExpired) {
                return redirect('/login')->withErrors(['username' => 'ลิงก์เข้าสู่ระบบชั่วคราวหมดอายุแล้ว กรุณาเข้าสู่ระบบใหม่อีกครั้ง']);
            }

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended('dashboard');
        }

        return redirect('/login')->withErrors(['username' => 'Token ไม่ถูกต้องหรือหมดอายุแล้ว']);
    }

}