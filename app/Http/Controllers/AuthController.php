<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showRegister()
    {
        $this->rememberPreviousPage();
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'employee_id'    => 'required|string|max:30|unique:users,employee_id',
            'email'          => 'required|email|max:150|unique:users,email',  
            'phone_internal' => 'required|string|max:20',
            'phone_mobile'   => ['required', 'regex:/^0[0-9]{9}$/'],
            'password'       => 'required|string|min:8|confirmed',
        ], [
            'employee_id.unique' => 'เลขประจำตัวพนักงานนี้สมัครสมาชิกแล้ว',
            'email.unique'       => 'อีเมลนี้ถูกใช้สมัครสมาชิกแล้ว',  
            'phone_mobile.regex' => 'เบอร์มือถือต้องเป็นตัวเลข 10 หลัก เช่น 0812345678',
        ]);

        $user = User::create($data + ['role' => 'user']);
        Auth::login($user);

        return redirect()->intended(route('home'))->with('success', 'สมัครสมาชิกสำเร็จ');
    }

    public function showLogin()
    {
        $this->rememberPreviousPage();
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'employee_id' => 'required|string',
            'password'    => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('home'));
        }

        return back()->withErrors(['employee_id' => 'เลขประจำตัวพนักงานหรือรหัสผ่านไม่ถูกต้อง'])
                     ->onlyInput('employee_id');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    // หลัง login ให้กลับไปหน้าเดิม เช่น หน้าแสดงเครื่องมือ
    private function rememberPreviousPage(): void
    {
        $prev = url()->previous();
        if (! str_contains($prev, '/login') && ! str_contains($prev, '/register')) {
            session(['url.intended' => $prev]);
        }
    }
}