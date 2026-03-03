<?php

namespace App\Http\Middleware;

use App\Models\AdminAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (!str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $plainToken = trim(substr($header, 7));
        if ($plainToken === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $token = AdminAccessToken::with('user')
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if (
            !$token ||
            !$token->user ||
            !$token->user->is_admin ||
            ($token->expires_at && $token->expires_at->isPast())
        ) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $request->attributes->set('admin_user', $token->user);
        $request->attributes->set('admin_token', $token);
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
