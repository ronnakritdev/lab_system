<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'email'          => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_internal' => 'required|string|max:20',
            'phone_mobile'   => ['required', 'regex:/^0[0-9]{9}$/'],
            'password'       => 'nullable|string|min:8|confirmed',
        ], ['phone_mobile.regex' => 'เบอร์มือถือต้องเป็นตัวเลข 10 หลัก']);

        if (empty($data['password'])) unset($data['password']);
        $user->update($data);

        return back()->with('success', 'บันทึกข้อมูลส่วนตัวแล้ว');
    }
}