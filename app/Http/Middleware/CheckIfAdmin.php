<?php

namespace App\Http\Middleware;

use Closure;

class CheckIfAdmin
{
    private $skipedPaths = [
        'api/redirects',
        'api/reviews',
        'api/reviews/{id}/inappropriate',
        'api/reviews/storefront',
    ];

    /**
     * Answer to unauthorized access request.
     *
     * @param  [type] $request [description]
     *
     * @return [type] [description]
     */
    private function respondToUnauthorizedRequest($request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response(trans('backpack::base.unauthorized'), 401);
        } else {
            return redirect()->guest(backpack_url('login'));
        }
    }

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $route = $request->route();

        if (in_array($route->uri, $this->skipedPaths)) {
            return $next($request);
        }

        if (backpack_auth()->guest()) {
            return $this->respondToUnauthorizedRequest($request);
        }

        if ( ! backpack_user()->hasRole('Admin')) {
            if (backpack_user()->checkIfUserHasRoute($request->route())) {
                return $next($request);
            }

            return $this->respondToUnauthorizedRequest($request);
        }

        return $next($request);
    }
}
