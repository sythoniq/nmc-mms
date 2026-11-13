<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Role
{
	/**
		 * Handle an incoming request.
		 *
		 * @param  Closure(Request): (Response)  $next
		 */
	public function handle(Request $request, Closure $next, ...$role): Response
	{
		
		return response()->json([$role], 200);
	}
}
