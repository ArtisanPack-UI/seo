<?php

/**
 * AuthorizeRedirectManagement Middleware.
 *
 * Guards the redirect API endpoints.
 *
 * @package    ArtisanPack_UI
 * @subpackage SEO
 *
 * @since      1.9.1
 */

declare( strict_types=1 );

namespace ArtisanPackUI\SEO\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires the redirect management ability.
 *
 * Redirects apply to the whole site, so being signed in isn't enough. The
 * ability name comes from `seo.redirects.authorization_ability`. An ability
 * the application hasn't defined is denied. The Livewire-only
 * `seo.redirects.authorization_enabled` setting doesn't turn this off.
 *
 * @package    ArtisanPack_UI
 * @subpackage SEO
 *
 * @since      1.9.1
 */
class AuthorizeRedirectManagement
{
	/**
	 * Handle an incoming request.
	 *
	 * @since 1.9.1
	 *
	 * @param  Request  $request  The incoming request.
	 * @param  Closure  $next     The next middleware.
	 *
	 * @throws AuthorizationException If the user may not manage redirects.
	 *
	 * @return Response
	 */
	public function handle( Request $request, Closure $next ): Response
	{
		Gate::authorize( (string) config( 'seo.redirects.authorization_ability', 'manage-redirects' ) );

		return $next( $request );
	}
}
