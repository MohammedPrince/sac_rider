<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Repositories\Admin\ServerToolsRepository;
use App\Support\Server\DatabaseBackup;
use App\Support\Server\LogReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Feature\Api\ApiTestCase;

class ServerToolsTest extends ApiTestCase
{
    private string $backupDir;

    private string $logDir;

    protected function setUp(): void
    {
        parent::setUp();
        // Never touch the real backups.
        $this->backupDir = storage_path('framework/testing/backups-' . Str::random(6));
        $this->logDir = storage_path('framework/testing/logs-' . Str::random(6));
        File::ensureDirectoryExists($this->logDir);
        DatabaseBackup::$directory = $this->backupDir;
    }

    protected function tearDown(): void
    {
        DatabaseBackup::$directory = null;
        File::deleteDirectory($this->backupDir);
        File::deleteDirectory($this->logDir);
        parent::tearDown();
    }

    private function as(string $role): static
    {
        $admin = Admin::forceCreate([
            'name' => ucfirst($role), 'username' => $role, 'email' => "{$role}@sac.test",
            'password' => 'admin-pass-1', 'role' => $role, 'is_active' => true,
        ]);

        return $this->actingAs($admin, 'admin');
    }

    public function test_only_super_admins_see_server_tools(): void
    {
        $this->as('coach')->get(route('admin.server-tools.index'))->assertForbidden();
        $this->app['auth']->forgetGuards();

        $this->as('super_admin')->get(route('admin.server-tools.index'))
            ->assertOk()->assertSee(__('admin.server.backups_title'))->assertSee('php artisan optimize');
        $this->get(route('admin.server-tools.index') . '?lang=ar')->assertOk()->assertSee('أدوات الخادم');
    }

    public function test_a_backup_holds_every_table_and_can_be_downloaded_and_deleted(): void
    {
        $this->rider('approved', ['full_name' => "O'Brien Backup"]);
        $this->as('super_admin');

        $name = DatabaseBackup::create();
        try {
            $this->assertMatchesRegularExpression(DatabaseBackup::NAME_PATTERN, $name);
            $sql = gzdecode(file_get_contents(DatabaseBackup::path($name)));
            $this->assertStringContainsString('CREATE TABLE "tbl_riders"', $sql);
            $this->assertStringContainsString("'O''Brien Backup'", $sql, 'Values are quoted.');

            $this->get(route('admin.server-tools.backups.download', $name))->assertOk()->assertDownload($name);
            $this->get(route('admin.server-tools.index'))->assertSee($name);

            $this->delete(route('admin.server-tools.backups.destroy', $name))->assertSessionHas('success');
            $this->assertNull(DatabaseBackup::path($name));
        } finally {
            DatabaseBackup::delete($name);
        }
    }

    public function test_the_backup_button_and_the_artisan_command_make_a_backup(): void
    {
        $before = count(DatabaseBackup::all());
        $this->as('super_admin')->post(route('admin.server-tools.backups.store'))->assertSessionHas('success');
        $made = DatabaseBackup::all();
        $this->assertCount($before + 1, $made);
        DatabaseBackup::delete($made[0]['name']);

        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'server_backup', 'category' => 'system']);
    }

    public function test_odd_backup_names_never_reach_the_disk(): void
    {
        $this->assertNull(DatabaseBackup::path('../.env'));
        $this->assertNull(DatabaseBackup::path('sac-20260101-000000.sql.gz/../../x'));
        $this->as('super_admin')->get('/admin/server-tools/backups/..%2F.env')->assertNotFound();
    }

    public function test_only_listed_commands_run_and_their_output_is_shown(): void
    {
        $this->as('super_admin');

        $this->post(route('admin.server-tools.command'), ['command' => 'view_clear'])
            ->assertSessionHas('success')
            ->assertSessionHas('command_output');
        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'server_command']);

        $this->post(route('admin.server-tools.command'), ['command' => 'db:wipe'])->assertSessionHasErrors('command');
        $this->assertArrayNotHasKey('db:wipe', ServerToolsRepository::COMMANDS);
    }

    public function test_failed_jobs_are_listed_and_can_be_deleted(): void
    {
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid, 'connection' => 'database', 'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\SendNotificationPush']),
            'exception' => "RuntimeException: FCM said no\n#0 stack", 'failed_at' => now(),
        ]);

        $this->as('super_admin')->get(route('admin.server-tools.index'))
            ->assertSee('SendNotificationPush')->assertSee('FCM said no')->assertDontSee('#0 stack');

        $this->delete(route('admin.server-tools.jobs.forget', $uuid))->assertSessionHas('success');
        $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);
    }

    public function test_the_log_tail_reads_the_end_and_hides_the_sms_log(): void
    {
        $lines = [];
        for ($i = 1; $i <= 500; $i++) {
            $lines[] = "[2026-12-11 10:00:00] local." . ($i % 50 === 0 ? 'ERROR' : 'INFO') . ": line {$i}";
        }
        $path = $this->logDir . '/test.log';
        file_put_contents($path, implode("\n", $lines) . "\n");

        $tail = LogReader::tail($path, 100);
        $this->assertCount(100, $tail);
        $this->assertStringEndsWith('line 401', $tail[0]);
        $this->assertStringEndsWith('line 500', end($tail));

        $errors = LogReader::tail($path, 100, 'error');
        $this->assertCount(10, $errors);

        $this->assertNull(LogReader::path('sms.log'));
        $this->assertNull(LogReader::path('../.env'));
    }

    public function test_the_logs_page_shows_and_clears_a_log(): void
    {
        $name = 'servertools-test.log';
        $path = storage_path('logs/' . $name);
        file_put_contents($path, "[2026-12-11 10:00:00] local.ERROR: something broke\n");

        try {
            $this->as('super_admin')->get(route('admin.server-tools.logs', ['file' => $name]))
                ->assertOk()->assertSee('something broke')->assertDontSee('sms.log');

            $this->delete(route('admin.server-tools.logs.clear'), ['file' => $name])->assertSessionHas('success');
            $this->assertSame('', file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }
}
