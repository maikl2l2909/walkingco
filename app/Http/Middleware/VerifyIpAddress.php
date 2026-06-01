<?php

namespace App\Http\Middleware;

use App\User;
use Closure;
use App\Support\IP;
use Illuminate\Support\Facades\Log;

class VerifyIpAddress
{
    protected $except = [
        'a/dashboard',
        'a/logout',
        'a/edit-account-info',
        'a/change-password',
    ];

    private function respondToUnauthorizedRequest($request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response(trans('backpack::base.unauthorized'), 403);
        } else {
            return redirect()->to(backpack_url('edit-account-info'));
        }
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        /** @var User $user */

        $user = backpack_user();
        $route = $request->route();

        if (!$user || in_array($route->uri, $this->except)) {
            return $next($request);
        }

        $allowedIps = $user->getAllowedIps();
        if (empty($allowedIps)) {
            return $next($request);
        }

        $remoteIpAddress = $request->getClientIp();
        foreach ($allowedIps as $allowedIp) {
            if (strpos($allowedIp, '/') && IP::ipCIDRCheck($remoteIpAddress, $allowedIp)) {
                return $next($request);
            }

            if ($allowedIp === $remoteIpAddress) {
                return $next($request);
            }
        }

        return $this->respondToUnauthorizedRequest($request);
    }
}
