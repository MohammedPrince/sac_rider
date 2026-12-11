<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Admin\ServerToolsRepository;
use App\Services\Admin\ServerToolsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Server tools (super admins): health, database backups, artisan commands, queued jobs and log files. */
class ServerToolsController extends Controller
{
    public const LOG_LINES = [100, 300, 1000];

    public function __construct(protected ServerToolsService $service)
    {
    }

    public function index()
    {
        return view('admin.server-tools.index', [
            'overview' => $this->service->overview(),
            'backups' => $this->service->backups(),
            'jobs' => $this->service->jobs(),
            'push' => $this->service->pushStatus(),
            'commands' => ServerToolsRepository::COMMANDS,
        ]);
    }

    public function runCommand(Request $request)
    {
        $data = $request->validate(['command' => ['required', Rule::in(array_keys(ServerToolsRepository::COMMANDS))]]);
        $result = $this->service->runCommand($data['command']);

        return redirect()->to(route('admin.server-tools.index') . '#commands')
            ->with($result['success'] ? 'success' : 'error', $result['message'])
            ->with('command_output', $result['output'] ?? null);
    }

    /** Sends a test notification to one rider's phones now and shows what Firebase answered. */
    public function testPush(Request $request)
    {
        $data = $request->validate(['rider_id' => ['required', 'integer', 'exists:tbl_riders,id']]);
        $result = $this->service->testPush((int) $data['rider_id']);

        return redirect()->to(route('admin.server-tools.index') . '#push')->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function createBackup()
    {
        $result = $this->service->createBackup();

        return redirect()->to(route('admin.server-tools.index') . '#backups')->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function downloadBackup(string $name)
    {
        $path = $this->service->backupPath($name);
        abort_if($path === null, 404);

        return response()->download($path, $name, ['Content-Type' => 'application/gzip']);
    }

    public function deleteBackup(string $name)
    {
        $result = $this->service->deleteBackup($name);

        return redirect()->to(route('admin.server-tools.index') . '#backups')->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function retryJob(string $uuid)
    {
        $result = $this->service->retryFailed($uuid);

        return redirect()->to(route('admin.server-tools.index') . '#jobs')->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function forgetJob(string $uuid)
    {
        $result = $this->service->forgetFailed($uuid);

        return redirect()->to(route('admin.server-tools.index') . '#jobs')->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function logs(Request $request)
    {
        $files = $this->service->logFiles();
        $file = $request->query('file', $files[0]['name'] ?? null);
        $lines = in_array((int) $request->query('lines'), self::LOG_LINES, true) ? (int) $request->query('lines') : 300;
        $search = trim((string) $request->query('q')) ?: null;

        return view('admin.server-tools.logs', [
            'files' => $files,
            'file' => $file,
            'lines' => $lines,
            'search' => $search,
            'entries' => $this->service->readLog($file, $lines, $search),
        ]);
    }

    public function downloadLog(Request $request)
    {
        $path = $this->service->logPath($request->query('file'));
        abort_if($path === null, 404);

        return response()->download($path, basename($path), ['Content-Type' => 'text/plain']);
    }

    public function clearLog(Request $request)
    {
        $data = $request->validate(['file' => ['required', 'string', 'max:100']]);
        $result = $this->service->clearLog($data['file']);

        return redirect()->route('admin.server-tools.logs', ['file' => $data['file']])->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
