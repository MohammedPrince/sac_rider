<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** On the server the app sits in public_html/Repositories/sac_rider: links must still use APP_URL. */
class RootUrlTest extends TestCase
{
    use RefreshDatabase;

    /** The request as LiteSpeed hands it over when someone opens the folder address. */
    private function viaFolderAddress(string $path)
    {
        return $this->call('GET', '/Repositories/sac_rider/public' . $path, server: [
            'SCRIPT_NAME' => '/Repositories/sac_rider/public/index.php',
            'SCRIPT_FILENAME' => base_path('public/index.php'),
            'PHP_SELF' => '/Repositories/sac_rider/public/index.php',
            'HTTP_HOST' => 'sac-app.com',
            'HTTPS' => 'on',
        ]);
    }

    public function test_in_production_links_use_app_url_even_through_the_folder_address(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://sac-app.com']);
        (new AppServiceProvider($this->app))->boot();

        $html = $this->viaFolderAddress('/admin/login')->assertOk()->getContent();

        $this->assertStringContainsString('action="https://sac-app.com/admin/login"', $html);
        $this->assertStringContainsString('href="https://sac-app.com/favicon.ico', $html);
        $this->assertStringNotContainsString('Repositories/sac_rider', $html);
    }

    public function test_locally_the_folder_address_is_kept(): void
    {
        // WAMP: http://localhost/GitRepo/SAC/public must keep working.
        $html = $this->viaFolderAddress('/admin/login')->assertOk()->getContent();

        $this->assertStringContainsString('/Repositories/sac_rider/public/admin/login', $html);
    }
}
