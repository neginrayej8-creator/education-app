<?php

namespace App\Http\Controllers;

use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed'
        ]);

        $email = $request->email;
        $code = random_int(100000, 999999);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        if (!$user) {
            return response()->json([
                'message' => 'Register failed'
            ], 500);
        }

        $expiresAt = now()->addMinutes(10);
        $verificationCode = EmailVerificationCode::create([
            'email' => $request->email,
            'code' => Hash::make($code),
            'expires_at' => $expiresAt,
            'verified_at' => null,
        ]);


        Mail::raw('Your verification code is: ' . $code, function ($message) use ($email) {
            $message->to($email)
                ->subject('Email Verification Code');
        });

        return response()->json([
            'message' => 'Registeration success',
            'user' => $user
        ], 201);
    }

    public function verifyEmail(Request $request)
    {

        $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required|digits:6'
        ]);

        $verificationCode = EmailVerificationCode::where('email', $request->email)->first();

        if ($verificationCode && $verificationCode->verified_at !== null) {
            return response()->json([
                'message' => 'Email already verified'
            ], 422);
        }

        if (!$verificationCode || !Hash::check($request->code, $verificationCode->code)) {
            return response()->json([
                'message' => 'Invalid verification code'
            ], 422);
        }

        if ($verificationCode->expires_at < now()) {
            return response()->json([
                'message' => 'Verification code expired'
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        $user->email_verified_at = now();
        $user->save();

        $verificationCode->verified_at = now();
        $verificationCode->save();

        return response()->json([
            'message' => 'Email verified successfully'
        ], 200);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users',
            'password' => 'required|min:8'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->email_verified_at === null) {
            return response()->json([
                'message' => 'Please verify your email first'
            ], 403);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'The password entered is wrong'
            ], 401);
        }
        Auth::login($user);
        $request->session()->regenerate();
        return response()->json([
            'message' => 'Login successful',
            'user' => $user
        ], 200);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout successful'
        ], 200);
    }
}
