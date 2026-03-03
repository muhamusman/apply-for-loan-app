<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminAccessToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        $admin = User::where('email', $credentials['email'])
            ->where('is_admin', true)
            ->first();

        if (!$admin || !Hash::check($credentials['password'], $admin->password)) {
            return response()->json(['message' => 'Invalid admin credentials.'], 401);
        }

        AdminAccessToken::where('user_id', $admin->id)->delete();

        $plainToken = Str::random(64);
        $ttlDays = max(1, (int) config('auth.admin_token_ttl_days', 7));

        AdminAccessToken::create([
            'user_id' => $admin->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays($ttlDays),
        ]);

        return response()->json([
            'token' => $plainToken,
            'expires_at' => now()->addDays($ttlDays)->toISOString(),
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $admin = $request->attributes->get('admin_user');

        return response()->json([
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $token = $request->attributes->get('admin_token');
        if ($token) {
            $token->delete();
        }

        return response()->json(['success' => true]);
    }
}
