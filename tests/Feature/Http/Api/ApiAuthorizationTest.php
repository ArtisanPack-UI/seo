<?php

/**
 * API Authorization Tests.
 *
 * Being signed in must not be enough to manage redirects or record SEO.
 *
 * @package    ArtisanPack_UI
 * @subpackage SEO
 *
 * @since      1.9.1
 */

declare( strict_types=1 );

use ArtisanPackUI\SEO\Http\Controllers\Api\RedirectApiController;
use ArtisanPackUI\SEO\Models\Redirect;
use ArtisanPackUI\SEO\Traits\HasSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses( RefreshDatabase::class );

/**
 * Test model for API authorization tests.
 */
class ApiAuthorizationTestModel extends Model
{
	use HasSeo;

	protected $table = 'api_authorization_test_pages';

	protected $fillable = [ 'title', 'content' ];
}

/**
 * Test policy that allows one ability at a time.
 */
class ApiAuthorizationTestPolicy
{
	public static array $allowed = [];

	public function view( User $user, ApiAuthorizationTestModel $page ): bool
	{
		return in_array( 'view', self::$allowed, true );
	}

	public function update( User $user, ApiAuthorizationTestModel $page ): bool
	{
		return in_array( 'update', self::$allowed, true );
	}
}

beforeEach( function (): void {
	Schema::create( 'api_authorization_test_pages', function ( Blueprint $table ): void {
		$table->id();
		$table->string( 'title' )->nullable();
		$table->text( 'content' )->nullable();
		$table->timestamps();
	} );

	$this->artisan( 'migrate', [ '--path' => realpath( __DIR__ . '/../../../../database/migrations' ) ] );

	Relation::morphMap( [ 'api_authorization_test_page' => ApiAuthorizationTestModel::class ] );

	config( [ 'seo.redirects.cache_enabled' => false ] );

	ApiAuthorizationTestPolicy::$allowed = [];

	$this->withoutMiddleware( Illuminate\Auth\Middleware\Authenticate::class );
	$this->actingAs( ( new User() )->forceFill( [ 'id' => 1 ] ) );

	$this->page     = ApiAuthorizationTestModel::create( [ 'title' => 'Draft', 'content' => 'Not public yet.' ] );
	$this->redirect = Redirect::create( [ 'from_path' => '/a', 'to_path' => '/b' ] );
} );

afterEach( function (): void {
	Schema::dropIfExists( 'api_authorization_test_pages' );
} );

dataset( 'redirect endpoints', [
	'index'   => [ 'GET', '', [] ],
	'store'   => [ 'POST', '', [ 'from_path' => '/login', 'to_path' => 'https://evil.example' ] ],
	'bulk'    => [ 'POST', '/bulk', [ 'action' => 'delete', 'ids' => [ 1 ] ] ],
	'test'    => [ 'POST', '/test', [ 'url' => '/a' ] ],
	'show'    => [ 'GET', '/1', [] ],
	'update'  => [ 'PUT', '/1', [ 'to_path' => 'https://evil.example' ] ],
	'destroy' => [ 'DELETE', '/1', [] ],
] );

dataset( 'record endpoints', [
	'meta show'      => [ 'GET', 'meta/api_authorization_test_page/1', [], 'view' ],
	'meta update'    => [ 'PUT', 'meta/api_authorization_test_page/1', [ 'no_index' => true ], 'update' ],
	'meta preview'   => [ 'GET', 'meta/api_authorization_test_page/1/preview', [], 'view' ],
	'schema show'    => [ 'GET', 'schema/api_authorization_test_page/1', [], 'view' ],
	'schema update'  => [ 'PUT', 'schema/api_authorization_test_page/1', [ 'schema_type' => 'Article' ], 'update' ],
	'analysis run'   => [ 'POST', 'analysis/analyze', [ 'model_type' => 'api_authorization_test_page', 'model_id' => 1 ], 'update' ],
	'analysis show'  => [ 'GET', 'analysis/api_authorization_test_page/1', [], 'view' ],
] );

it( 'refuses redirect endpoints when the ability is not defined', function ( string $method, string $path, array $data ): void {
	$this->json( $method, '/api/seo/redirects' . $path, $data )->assertForbidden();

	expect( Redirect::count() )->toBe( 1 )
		->and( $this->redirect->fresh()->to_path )->toBe( '/b' );
} )->with( 'redirect endpoints' );

it( 'refuses redirect endpoints when the ability is denied', function ( string $method, string $path, array $data ): void {
	Gate::define( 'manage-redirects', fn ( User $user ): bool => false );

	$this->json( $method, '/api/seo/redirects' . $path, $data )->assertForbidden();
} )->with( 'redirect endpoints' );

it( 'allows redirect endpoints with the ability', function ( string $method, string $path, array $data ): void {
	Gate::define( 'manage-redirects', fn ( User $user ): bool => true );

	$this->json( $method, '/api/seo/redirects' . $path, $data )->assertSuccessful();
} )->with( 'redirect endpoints' );

it( 'checks the ability on routes cached before 1.9.1', function (): void {
	Route::get( '/stale-redirects', [ RedirectApiController::class, 'index' ] );

	$this->getJson( '/stale-redirects' )->assertForbidden();
} );

it( 'uses the configured redirect ability', function (): void {
	config( [ 'seo.redirects.authorization_ability' => 'edit-site' ] );
	Gate::define( 'manage-redirects', fn ( User $user ): bool => true );

	$this->getJson( '/api/seo/redirects' )->assertForbidden();

	Gate::define( 'edit-site', fn ( User $user ): bool => true );

	$this->getJson( '/api/seo/redirects' )->assertOk();
} );

it( 'refuses record endpoints when the model has no policy', function ( string $method, string $path, array $data ): void {
	$this->json( $method, '/api/seo/' . $path, $data )->assertForbidden();

	expect( $this->page->fresh()->seoMeta )->toBeNull();
} )->with( 'record endpoints' );

it( 'asks the record policy for the right ability', function ( string $method, string $path, array $data, string $ability ): void {
	Gate::policy( ApiAuthorizationTestModel::class, ApiAuthorizationTestPolicy::class );

	ApiAuthorizationTestPolicy::$allowed = array_values( array_diff( [ 'view', 'update' ], [ $ability ] ) );
	$this->json( $method, '/api/seo/' . $path, $data )->assertForbidden();

	ApiAuthorizationTestPolicy::$allowed = [ $ability ];
	$this->json( $method, '/api/seo/' . $path, $data )->assertSuccessful();
} )->with( 'record endpoints' );

it( 'covers every SEO API route', function (): void {
	$routes = collect( Route::getRoutes()->getRoutes() )
		->map( fn ( $route ): string => (string) $route->getName() )
		->filter( fn ( string $name ): bool => str_starts_with( $name, 'seo.api.' ) && ! str_starts_with( $name, 'seo.api.ai.' ) )
		->sort()
		->values()
		->all();

	expect( $routes )->toBe( [
		'seo.api.analysis.analyze',
		'seo.api.analysis.get',
		'seo.api.meta.get',
		'seo.api.meta.preview',
		'seo.api.meta.update',
		'seo.api.redirects.bulk',
		'seo.api.redirects.destroy',
		'seo.api.redirects.index',
		'seo.api.redirects.show',
		'seo.api.redirects.store',
		'seo.api.redirects.test',
		'seo.api.redirects.update',
		'seo.api.schema.get',
		'seo.api.schema.types',
		'seo.api.schema.update',
	] );
} );
