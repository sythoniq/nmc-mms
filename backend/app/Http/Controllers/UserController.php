<?php

namespace App\Http\Controllers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

use App\Models\User;

class UserController extends Controller
{
	// Register controller ;;
	public function register(Request $request) {
		if (count($request->all()) <= 0) {
			return response()->json("Body is empty", 400);
		};

		$validated = $request->validate([
			'user_email' => 'required|string|max:255',
			'user_password' => 'required|string|max:255',
			'user_role' => 'sometimes|nullable|string|max:255',
		]);

		$user = User::create([
			'user_email' => $validated['user_email'],
			'user_hash' => Hash::make($validated['user_password']),
			'user_role' => $validated['user_role'] ?? 'personnel',
		]);
		return response()->json($user, 200);
	}

	// Login Controller :>
	public function login(Request $request) {
		if (count($request->all()) <= 0) {
			return response()->json("Body is empty", 400);
		}

		$validated = $request->validate([
			'user_email' => 'required|string|max:255',
			'user_password' => 'required|string|max:255'
		]);

		$user = User::where('user_email', $validated['user_email'])->first();
		if (!$user) {
			return response()->json("User not found!", 404);
		}

		if (!Hash::check($validated['user_password'], $user['user_hash'])) {
			return respones()->json("Invalid credentials", 404);
		}

		$key = env('JWT_SECRET');
		$payload = [
			'sub' => $user->user_email,
			'iat' => time(),
			'exp' => time() + 1800,
		];

		$token = JWT::encode($payload, $key, 'HS256');

		return response()->json([
			'success' => true, 'message' => "User logged In", 'token' => $token], 200);
	}

	public function currentUser(Request $request) {
	}
}
