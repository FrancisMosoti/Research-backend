<?php

namespace App\Http\Controllers\Api;

use App\Mail\InvitationMail;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function index()
    {
        return Invitation::query()
            ->latest()
            ->get([
                'id',
                'name',
                'email',
                'accepted',
                'created_at',
                'updated_at',
            ]);
    }

    public function invite(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email', 'unique:invitations,email'],
        ]);

        $token = Str::random(64);

        DB::transaction(function () use ($validated, $token): void {
            $invitation = Invitation::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'token' => $token,
            ]);

            Mail::to($invitation->email)->send(new InvitationMail($invitation));
        });

        return response()->json([
            'message' => 'Invitation sent',
        ], 201);
    }

    public function resend(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        DB::transaction(function () use ($validated): void {
            $invitation = Invitation::query()
                ->where('email', $validated['email'])
                ->where('accepted', false)
                ->lockForUpdate()
                ->firstOrFail();

            $invitation->update([
                'token' => Str::random(64),
            ]);

            Mail::to($invitation->email)->send(new InvitationMail($invitation));
        });

        return response()->json([
            'message' => 'Invitation resent',
        ]);
    }

    public function show(string $token)
    {
        $invitation = Invitation::query()
            ->where('token', $token)
            ->where('accepted', false)
            ->firstOrFail();

        return response()->json([
            'name' => $invitation->name,
            'email' => $invitation->email,
        ]);
    }

    public function accept(Request $request, string $token)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated, $token) {
            $invitation = Invitation::query()
                ->where('token', $token)
                ->where('accepted', false)
                ->lockForUpdate()
                ->firstOrFail();

            $user = User::create([
                'name' => $invitation->name,
                'email' => $invitation->email,
                'password' => $validated['password'],
            ]);

            $invitation->update(['accepted' => true]);

            return $user;
        });

        return response()->json($user);
    }
}
