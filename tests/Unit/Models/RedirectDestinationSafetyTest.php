<?php

/**
 * Redirect Destination Safety Tests.
 *
 * A captured part of the visitor's URL must never choose the host.
 *
 * @package    ArtisanPack_UI
 * @subpackage SEO
 *
 * @since      1.9.1
 */

declare( strict_types=1 );

use ArtisanPackUI\SEO\Http\Middleware\HandleRedirects;
use ArtisanPackUI\SEO\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses( RefreshDatabase::class );

function safetyRedirect( string $type, string $from, string $to ): Redirect
{
	return new Redirect( [ 'match_type' => $type, 'from_path' => $from, 'to_path' => $to, 'status_code' => 301 ] );
}

it( 'keeps rules without a host on this site', function ( string $type, string $from, string $to, string $path, string $expected ): void {
	$redirect    = safetyRedirect( $type, $from, $to );
	$destination = $redirect->getResolvedDestination( $path );

	expect( $destination )->toBe( $expected )
		->and( $redirect->isSafeDestination( $destination ) )->toBeTrue();
} )->with( [
	'wildcard, double slash'     => [ 'wildcard', '/old/*', '/*', '/old//evil.example/x', '/evil.example/x' ],
	'wildcard, many slashes'     => [ 'wildcard', '/old/*', '/*', '/old////evil.example', '/evil.example' ],
	'wildcard, backslash'        => [ 'wildcard', '/old/*', '/*', '/old/\\evil.example', '/evil.example' ],
	'wildcard, tab'              => [ 'wildcard', '/old/*', '/*', "/old/\t/evil.example", '/evil.example' ],
	'wildcard, bare placeholder' => [ 'wildcard', '/go/*', '*', '/go/https://evil.example', '/https://evil.example' ],
	'regex, double slash'        => [ 'regex', '^/old/(.*)$', '/$1', '/old//evil.example/x', '/evil.example/x' ],
	'regex, bare placeholder'    => [ 'regex', '^/go/(.*)$', '$1', '/go/https://evil.example', '/https://evil.example' ],
	'wildcard, normal use'       => [ 'wildcard', '/old/*', '/*', '/old/page/two', '/page/two' ],
	'regex, normal use'          => [ 'regex', '^/blog/(\d+)$', '/posts/$1', '/blog/12', '/posts/12' ],
	'relative destination'       => [ 'wildcard', '/old/*', 'new/*', '/old/page', '/new/page' ],
] );

it( 'keeps rules with a host on that host', function ( string $type, string $from, string $to, string $path, bool $safe ): void {
	$redirect = safetyRedirect( $type, $from, $to );

	expect( $redirect->isSafeDestination( $redirect->getResolvedDestination( $path ) ) )->toBe( $safe );
} )->with( [
	'path placeholder'               => [ 'wildcard', '/old/*', 'https://new.example/*', '/old/page', true ],
	'path placeholder, double slash' => [ 'wildcard', '/old/*', 'https://new.example/*', '/old//evil.example', true ],
	'no placeholder'                 => [ 'wildcard', '/old/*', 'https://new.example/', '/old/page', true ],
	'protocol relative'              => [ 'wildcard', '/old/*', '//new.example/*', '/old/page', true ],
	'port kept'                      => [ 'wildcard', '/old/*', 'https://new.example:8443/*', '/old/page', true ],
	'after host, starts the path'    => [ 'regex', '^/old(/.*)$', 'https://new.example$1', '/old/page', true ],
	'after host, longer domain'      => [ 'regex', '^/old(.*)$', 'https://new.example$1', '/old.evil.example', false ],
	'after host, user name'          => [ 'regex', '^/old(.*)$', 'https://new.example$1', '/old@evil.example', false ],
	'after host, port'               => [ 'regex', '^/old(.*)$', 'https://new.example$1', '/old:8080', false ],
	'subdomain'                      => [ 'regex', '^/s/([a-z]+)/(.*)$', 'https://$1.new.example/$2', '/s/shop/x', true ],
	'subdomain, own host'            => [ 'regex', '^/s/(.*)$', 'https://$1.new.example/', '/s/evil.example/x', false ],
	'whole host'                     => [ 'wildcard', '/go/*', 'https://*', '/go/evil.example', false ],
	'subdomain, port kept'           => [ 'regex', '^/s/([a-z]+)$', 'https://$1.new.example:8443/', '/s/shop', true ],
	'short IP address'               => [ 'regex', '^/s/(.*)$', 'https://$1.0.1/', '/s/127', false ],
	'hexadecimal IP address'         => [ 'regex', '^/s/(.*)$', 'https://$1.0.0x1/', '/s/127', false ],
	'fixed IP address'               => [ 'regex', '^/s/(.*)$', 'https://10.0.0.1/$1', '/s/page', true ],
	'whole host, one fixed label'    => [ 'wildcard', '/go/*', 'https://*.com/', '/go/evil', false ],
] );

it( 'leaves exact rules alone', function (): void {
	$redirect = safetyRedirect( 'exact', '/old', 'https://partner.example/x' );

	expect( $redirect->getResolvedDestination( '/old' ) )->toBe( 'https://partner.example/x' )
		->and( $redirect->isSafeDestination( 'https://partner.example/x' ) )->toBeTrue();
} );

it( 'never sends a visitor to a captured host', function ( string $to, string $path, ?string $location ): void {
	$this->artisan( 'migrate', [ '--path' => realpath( __DIR__ . '/../../../database/migrations' ) ] );
	config( [ 'seo.redirects.cache_enabled' => false, 'app.url' => 'https://site.test' ] );
	Redirect::create( [ 'match_type' => 'wildcard', 'from_path' => '/old/*', 'to_path' => $to, 'status_code' => 301 ] );

	$request = Request::create( 'https://site.test' . $path );
	app()->instance( 'request', $request );

	$response = app( HandleRedirects::class )->handle( $request, fn () => response( 'passed on' ) );

	expect( $response->headers->get( 'Location' ) )->toBe( $location )
		->and( $response->getStatusCode() )->toBe( null === $location ? 200 : 301 );
} )->with( [
	'local rule'          => [ '/*', '/old//evil.example/x', 'https://site.test/evil.example/x' ],
	'host in placeholder' => [ 'https://*', '/old/evil.example', null ],
	'fixed host'          => [ 'https://new.example/*', '/old/page?a=1', 'https://new.example/page?a=1' ],
] );
