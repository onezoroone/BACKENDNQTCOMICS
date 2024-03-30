<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request){
        $credentials = $request->validate([
            'email' => 'required|email',
            'password'=> 'required'
        ]);

        if (!Auth::attempt($credentials)) {
            return response([
                'status' => 'error',
                'message' => 'Tài khoản hoặc mật khẩu không chính xác.'
            ], 422);
        }
        $user = User::where('email', $request->email)->first();
        $token = $user->createToken('main')->plainTextToken;
        $cookie = cookie('jwt', $token, 60 * 24 * 90);
        return response()->json([
            'status' => 'success',
            'token' => $token
        ])->withCookie($cookie);
    }

    public function signup(Request $request){
        $request->validate([
            'name' => "required",
            'email' => "required|email|unique:users,email",
            'password' => [
                'required',
            ]
        ],[
            'name.required' => 'Tên không được để trống.',
            'email.required' => 'Email không được để trống.',
            'email.unique' => 'Email đã được sử dụng.',
            'email.email' => 'Email không đúng định dạng.',
            'password.required' => 'Mật khẩu không được để trống.',
        ]);

        DB::table('users')->insert([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response([
            'message' => 'Tạo tài khoản thành công.'
        ]);
    }

    public function logout(Request $request){
        $user = $request->user();
        $user->currentAccessToken()->delete();
        return response('', 204);
    }
}
