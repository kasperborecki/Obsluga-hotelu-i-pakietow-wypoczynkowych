<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeSwaggerDocumentation
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production')) {
            $username = (string) config('services.swagger_docs.username');
            $passwordHash = (string) config('services.swagger_docs.password_hash');

            if ($username === '' || $passwordHash === '') {
                abort(404);
            }

            if (
                ! hash_equals($username, (string) $request->getUser())
                || ! Hash::check((string) $request->getPassword(), $passwordHash)
            ) {
                return response('Unauthorized', 401, [
                    'WWW-Authenticate' => 'Basic realm="API documentation"',
                ]);
            }
        }

        return $next($request);
    }
}
