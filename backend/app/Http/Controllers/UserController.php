<?php

namespace App\Http\Controllers;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Handles hand-rolled JWT authentication (register, login, current user)
 * and basic user/role management for assigning technicians and administering access.
 */
class UserController extends Controller
{
	/**
		 * Register a new user account with a hashed password.
		 *
		 * Defaults `user_role` to `personnel` when omitted so standard operators can
		 * sign up and report machine breakdowns immediately.
		 */
	public function register(Request $request): JsonResponse
	{
		if (count($request->all()) <= 0) {
			return response()->json(['success' => false, 'message' => 'Body is empty'], 400);
		}

		$validated = $request->validate([
			'user_email' => 'required|email|max:255|unique:users,user_email',
			'user_password' => 'required|string|min:8|max:255',
			'user_role' => 'sometimes|nullable|in:admin,manager,technician,personnel,management',
		]);

		$user = User::create([
			'user_email' => $validated['user_email'],
			'user_hash' => Hash::make($validated['user_password']),
			'user_role' => $validated['user_role'] ?? 'personnel',
		]);

		// Status 200 is preserved to match the existing frontend Register component check.
		return response()->json($user, 200);
	}

	/**
		 * Authenticate a user by email/password and issue an HS256 JWT token.
		 */
	public function login(Request $request): JsonResponse
	{
		if (count($request->all()) <= 0) {
			return response()->json(['success' => false, 'message' => 'Body is empty'], 400);
		}

		$validated = $request->validate([
			'user_email' => 'required|email|max:255',
			'user_password' => 'required|string|max:255',
		]);

		$user = User::where('user_email', $validated['user_email'])->first();
		if (! $user) {
			return response()->json(['success' => false, 'message' => 'User not found!'], 404);
		}

		if (! Hash::check($validated['user_password'], $user->user_hash)) {
			return response()->json(['success' => false, 'message' => 'Invalid credentials'], 401);
		}

		$key = (string) config('jwt.secret');
		$ttl = (int) config('jwt.ttl', 1800);
		$now = time();

		$payload = [
			'sub' => $user->user_email,
			'role' => $user->user_role,
			'iat' => $now,
			'exp' => $now + $ttl,
		];

		$token = JWT::encode($payload, $key, 'HS256');

		return response()->json([
			'success' => true,
			'message' => 'User logged In',
			'token' => $token,
			'user' => $user,
		], 200);
	}

	/**
		 * Return the currently authenticated user resolved by the `JwtAuth` middleware.
		 */
	public function currentUser(Request $request): JsonResponse
	{
		return response()->json([
			'success' => true,
			'user' => $request->user(),
		], 200);
	}

	/**
		 * List system users, optionally filtered by `role` (e.g. `?role=technician`)
		 * so managers and admins can select assignees for requests and work orders.
		 */
	public function index(Request $request): JsonResponse
	{
		$query = User::query()->orderBy('user_email');

		if ($request->filled('role')) {
			$query->where('user_role', $request->query('role'));
		}

		return response()->json([
			'success' => true,
			'users' => $query->get(),
		], 200);
	}

	/**
		 * Update a user's role (System Administrator only).
		 */
	public function updateRole(Request $request, int $user_id): JsonResponse
	{
		$user = User::findOrFail($user_id);

		$validated = $request->validate([
			'user_role' => 'required|in:admin,manager,technician,personnel,management',
		]);

		$user->user_role = $validated['user_role'];
		$user->save();

		return response()->json([
			'success' => true,
			'user' => $user,
		], 200);
	}
	public function getUserById(Request $request, int $user_id): JsonResponse
	{
		$user = User::findOrFail($user_id);

		return response()->json([
			'success' => true,
			'user' => $user
		], 200);
	}
}
