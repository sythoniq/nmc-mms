<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Models\User;

class Auth
{
	/**
		 * Handle an incoming request.
		 *
		 * @param  Closure(Request): (Response)  $next
		 */
	public function handle(Request $request, Closure $next): Response
	{
		if (!$request->header('authorization')) {
			return response()->json("Missing Auth Header", 400);
		}
		$token = explode(" ", $request->header('authorization'))[1];

		try {
			$decoded = JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));

			$user = User::firstwhere('user_email', $decoded->email);

			if (!$user) {
				return response()->json([ "message" => "Unauthorized, User not found!", "success" => false ], 401);
			}
			
			$request->merge([
				"user" => $user,
				"is_authenticated" => true,
			]);

			return $next($request);
		} catch(\Throwable $e) {
			return response()->json(["success" => false, "message" => "Unauthorized", "error" => $e ], 401);
		}
	}
}
