<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Class SiteRestricted
 * @package App\Http\Middleware
 * @author The Laminar
 */
class SiteRestricted
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  \Closure $next
     * @param  string|null $guard
     *
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = null)
    {
        /* uncomment to test and show the form */
        /* session */
//        session()->forget(env('SITE_RESTRICTION_VAR)');

        /* cookie */
//        Cookie::queue(
//            Cookie::forget(env('SITE_RESTRICTION_VAR)')
//        );
        /* uncomment to test and show the restricted page */

        $SITE_RESTRICTION_TYPE='cookie';

        if(config('restrict.site_restriction_always') == 'true')
        {
            session()->forget('password_entered');
            \Cookie::queue(
                \Cookie::forget('password_entered')
            );
        }
        
        if (config('restrict.site_restriction') == 'true') {
            if ($SITE_RESTRICTION_TYPE == 'cookie') {
                /* cookie */
                if (!($request->cookies->has('password_entered') && $request->cookie('password_entered'))) {
                    if (!($request->getMethod() == 'POST' && $request->getPathInfo() == '/site_restricted')) {
                        return response(view('errors.site_restricted'));
                    }
                }
            } else {
                /* session */
                if (!session()->has('password_entered') && !session()->get('password_entered')) {
                    if (!($request->getMethod() == 'POST' && $request->getPathInfo() == '/site_restricted')) {
                        return response(view('errors.site_restricted'));
                    }
                }
            }
        }

        return $next($request);
    }
}
