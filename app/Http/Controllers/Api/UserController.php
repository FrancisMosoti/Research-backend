<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserController extends Controller
{
    public function index(): Collection
    {
        return User::query()->get([
            'id',
            'name',
            'email',
            'created_at',
            'updated_at',
        ]);
    }
}
