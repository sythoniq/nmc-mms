<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Hand-rolled JWT authentication middleware.
 *
 * Extracts the Bearer token from the `Authorization` header, verifies its
 * HS256 signature and expiration using `config('jwt.secret')`, loads the
 * matching User via the `sub` (email) claim, and binds that user onto both
 * Laravel's `Auth` facade and `$request->user()`.
 */
class JwtAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('authorization', '');

        if (! str_starts_with($header, 'Bearer ')) {
            return response()->json(['success' => false, 'message' => 'Missing bearer token'], 401);
        }

        try {
            $payload = JWT::decode(substr($header, 7), new Key((string) config('jwt.secret'), 'HS256'));
        } catch (ExpiredException) {
            return response()->json(['success' => false, 'message' => 'Token expired'], 401);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        }

        $user = User::where('user_email', $payload->sub ?? null)->first();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        // Bind the authenticated user so controllers and Role middleware can read `$request->user()`.
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt', $payload);

        return $next($request);
    }
}
