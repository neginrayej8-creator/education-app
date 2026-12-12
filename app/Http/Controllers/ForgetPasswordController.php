<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class ForgetPasswordController extends Controller
{
    public function forgetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users'
        ]);

        $email = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if ($email) {
            if (Carbon::parse($email->created_at)->addMinutes(30) > now()) {
                return response()->json([
                    'message' => 'Password reset email has already been sent'
                ], 409);
            }

            DB::table('password_reset_tokens')
                ->where('email', $request->email)
                ->delete();
        }

        $token = str()->random(64);

        DB::table('password_reset_tokens')->insert([
            'email' => $request->email,
            'token' => $token,
            'created_at' => Carbon::now()
        ]);

        Mail::raw('Your password reset token is: ' . $token, function ($message) use ($request) {
            $message->to($request->email);
            $message->subject('Reset Password');
        });

        return response()->json([
            'message' => 'Password reset email sent successfully'
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'password' => 'required|confirmed|min:8'
        ]);

        $password_reset = DB::table('password_reset_tokens')->where([
            'token' => $request->token
        ])->first();

        if (!$password_reset) {
            return response()->json([
                'message' => 'Invalid Data'
            ], 409);
        }

        if (Carbon::parse($password_reset->created_at)->addMinutes(30) < now()) {
            return response()->json([
                'message' => 'Password reset token expired'
            ], 410);
        }

        $user = User::where('email', $password_reset->email);
        $user->update([
            'password' => Hash::make($request->password)
        ]);

        DB::table('password_reset_tokens')->where([
            'token' => $request->token
        ])->delete();

        return response()->json([
            'message' => 'Password reset successfully'
        ], 200);
    }
}
