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

class JwtAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('authorization', '');

        if (!str_starts_with($header, 'Bearer ')) {
            return response()->json(['success' => false, 'message' => 'Missing bearer token'], 401);
        }

        try {
            $payload = JWT::decode(substr($header, 7), new Key(config('jwt.secret'), config('jwt.algo')));
        } catch (ExpiredException) {
            return response()->json(['success' => false, 'message' => 'Token expired'], 401);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        }

        $user = User::where('user_email', $payload->sub)->first();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt', $payload);

        return $next($request);
    }
}
