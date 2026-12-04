<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;


class InvitationController extends Controller
{
    public function invite(Request $request)
    {
        $token = Str::random(64);

        Invitation::create([
            'name'=>$request->name,
            'email'=>$request->email,
            'token'=>$token
        ]);

        return response()->json([
            'message'=>'Invitation created',
            'token'=>$token
        ]);
    }

    public function accept(Request $request)
    {
        $invite = Invitation::where(
            'token',
            $request->token
        )->firstOrFail();

        $user = User::create([
            'name'=>$invite->name,
            'email'=>$invite->email,
            'password'=>Hash::make($request->password)
        ]);

        $invite->update([
            'accepted'=>true
        ]);

        return response()->json($user);
    }
}
