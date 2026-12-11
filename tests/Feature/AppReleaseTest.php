<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AppRelease;
use App\Support\AppReleases;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Feature\Api\ApiTestCase;
use ZipArchive;

class AppReleaseTest extends ApiTestCase
{
    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach (AppRelease::all() as $release) {
            @unlink($release->path());
        }
        foreach ($this->tmp as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function boss(string $role = 'super_admin'): static
    {
        return $this->actingAs(Admin::forceCreate([
            'name' => 'Boss', 'username' => $role, 'email' => "{$role}@sac.test",
            'password' => 'admin-pass-1', 'role' => $role, 'is_active' => true,
        ]), 'admin');
    }

    /** A tiny file shaped like an APK: a ZIP with AndroidManifest.xml. */
    private function apk(bool $real = true): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'apk');
        $this->tmp[] = $path;
        if ($real) {
            $zip = new ZipArchive();
            $zip->open($path, ZipArchive::OVERWRITE);
            $zip->addFromString('AndroidManifest.xml', 'manifest');
            $zip->addFromString('classes.dex', str_repeat('x', 2000));
            $zip->close();
        } else {
            file_put_contents($path, 'not a zip at all');
        }

        return new UploadedFile($path, 'app-release.apk', 'application/vnd.android.package-archive', null, true);
    }

    private function upload(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('admin.app-releases.store'), $extra + [
            'apk' => $this->apk(), 'version' => '0.2.0', 'notes_en' => 'Faster sync', 'make_current' => '1',
        ]);
    }

    public function test_only_super_admins_manage_releases(): void
    {
        $this->boss('coach')->get(route('admin.app-releases.index'))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->boss()->get(route('admin.app-releases.index'))->assertOk()->assertSee(__('admin.releases.upload_title'));
        $this->get(route('admin.app-releases.index') . '?lang=ar')->assertOk()->assertSee('التطبيق والتنزيلات');
    }

    public function test_an_uploaded_apk_becomes_the_website_download(): void
    {
        $this->get('/')->assertOk()->assertSee(__('site.download.coming_soon'));
        $this->get('/download/android')->assertNotFound();

        $this->boss()->upload()->assertRedirect(route('admin.app-releases.index'))->assertSessionHas('success');

        $release = AppRelease::sole();
        $this->assertSame('0.2.0', $release->version);
        $this->assertFileExists($release->path());
        $this->assertSame(hash_file('sha256', $release->path()), $release->sha256);
        $this->assertSame($release->id, AppReleases::currentAndroid()?->id);

        $this->get('/')->assertSee(route('download.android'))->assertSee(__('site.download.android_apk'));
        $this->get('/download/android')->assertOk()->assertDownload('sac-rider-0.2.0.apk');
        $this->assertSame(1, $release->fresh()->downloads);

        // The same version twice is refused; the current one cannot be deleted.
        $this->upload()->assertSessionHasErrors('version');
        $this->delete(route('admin.app-releases.destroy', $release->id))->assertSessionHas('error');
    }

    public function test_files_that_are_not_apks_are_refused(): void
    {
        $this->boss();
        $this->post(route('admin.app-releases.store'), ['apk' => $this->apk(false), 'version' => '0.2.0'])
            ->assertSessionHas('error', __('admin.releases.not_apk'));
        $this->post(route('admin.app-releases.store'), ['apk' => UploadedFile::fake()->create('x.exe', 10), 'version' => '0.2.0'])
            ->assertSessionHasErrors('apk');
        $this->post(route('admin.app-releases.store'), ['apk' => $this->apk(), 'version' => 'v2 beta'])
            ->assertSessionHasErrors('version');
        $this->assertSame(0, AppRelease::count());
    }

    public function test_the_download_links_can_be_hidden(): void
    {
        $this->boss()->put(route('admin.app-releases.settings'), ['show_download' => '0'])->assertSessionHas('success');

        $this->get('/')->assertOk()->assertDontSee('id="download"', false)->assertDontSee('href="#download"', false);

        $this->put(route('admin.app-releases.settings'), ['show_download' => '1']);
        $this->get('/')->assertSee('id="download"', false);
    }

    public function test_app_status_carries_the_update_rules(): void
    {
        $this->api('GET', 'app/status')->assertOk()->assertJsonPath('data.update', ['android' => null, 'ios' => null]);

        // Uploading with "ask riders to update" + forced sets the Android rule to this version.
        $this->boss()->upload(['require_update' => '1', 'force' => '1']);

        $this->api('GET', 'app/status', [], null, 'ar')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.update.android.minimum_version', '0.2.0')
            ->assertJsonPath('data.update.android.latest_version', '0.2.0')
            ->assertJsonPath('data.update.android.force', true)
            ->assertJsonPath('data.update.android.url', route('download.android'))
            ->assertJsonPath('data.update.android.message', __('api.update.force', [], 'ar'))
            ->assertJsonPath('data.update.ios', null);

        // An own link and message, optional update. (api() signed the admin out: sign in again.)
        $this->actingAs(Admin::where('username', 'super_admin')->sole(), 'admin');
        $this->put(route('admin.app-releases.settings'), [
            'show_download' => '1',
            'android' => ['minimum_version' => '0.3.0', 'force' => '0', 'url' => 'https://play.google.com/store/apps/details?id=sd.sac.rider', 'message_en' => 'Please update.'],
            'ios' => ['minimum_version' => ''],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->api('GET', 'app/status')
            ->assertJsonPath('data.update.android.minimum_version', '0.3.0')
            ->assertJsonPath('data.update.android.force', false)
            ->assertJsonPath('data.update.android.url', 'https://play.google.com/store/apps/details?id=sd.sac.rider')
            ->assertJsonPath('data.update.android.message', 'Please update.');

        $this->actingAs(Admin::where('username', 'super_admin')->sole(), 'admin');
        $this->put(route('admin.app-releases.settings'), ['show_download' => '1', 'android' => ['minimum_version' => 'latest']])
            ->assertSessionHasErrors('android.minimum_version');
    }

    public function test_an_older_release_can_be_offered_again_and_deleted(): void
    {
        $this->boss()->upload();
        $this->upload(['apk' => $this->apk(), 'version' => '0.2.1']);
        [$new, $old] = [AppRelease::where('version', '0.2.1')->sole(), AppRelease::where('version', '0.2.0')->sole()];
        $this->assertSame($new->id, AppReleases::currentAndroid()->id);

        $this->post(route('admin.app-releases.current', $old->id))->assertSessionHas('success');
        $this->assertSame($old->id, AppReleases::currentAndroid()->id);

        $path = $new->path();
        $this->delete(route('admin.app-releases.destroy', $new->id))->assertSessionHas('success');
        $this->assertFileDoesNotExist($path);
        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'app_release_uploaded']);
    }
}
