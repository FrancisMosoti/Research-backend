<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    public function forgot(Request $request)
    {
        Password::sendResetLink([
            'email'=>$request->email
        ]);

        return response()->json([
            'message'=>'Reset link sent'
        ]);
    }
}
