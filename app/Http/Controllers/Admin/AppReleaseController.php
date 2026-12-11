<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AppReleaseService;
use App\Support\AppReleases;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** System > App & downloads (super admins): APK uploads, the website download link and the app's update rules. */
class AppReleaseController extends Controller
{
    /** Largest APK accepted (KB). PHP's upload_max_filesize / post_max_size must allow it too. */
    public const MAX_KB = 200 * 1024;

    public function __construct(protected AppReleaseService $service)
    {
    }

    public function index()
    {
        return view('admin.app-releases.index', [
            'releases' => $this->service->releases(),
            'settings' => AppReleases::settings(),
            'current' => AppReleases::currentAndroid(),
            'phpLimit' => self::phpUploadLimit(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'apk' => ['required', 'file', 'extensions:apk', 'max:' . self::MAX_KB],
            'version' => ['required', 'string', 'regex:' . AppReleases::VERSION_PATTERN,
                Rule::unique('tbl_app_releases', 'version')->where('platform', 'android')],
            'notes_en' => ['nullable', 'string', 'max:1000'],
            'notes_ar' => ['nullable', 'string', 'max:1000'],
            'make_current' => ['nullable', 'boolean'],
            'require_update' => ['nullable', 'boolean'],
            'force' => ['nullable', 'boolean'],
        ]);

        $result = $this->service->upload(
            $request->file('apk'), $data['version'], $data['notes_en'] ?? null, $data['notes_ar'] ?? null,
            (bool) ($data['make_current'] ?? false), (bool) ($data['require_update'] ?? false), (bool) ($data['force'] ?? false),
        );

        return $result['success']
            ? redirect()->route('admin.app-releases.index')->with('success', $result['message'])
            : back()->withInput()->with('error', $result['message']);
    }

    public function makeCurrent(int $id)
    {
        return $this->redirectWith($this->service->makeCurrent($id), 'admin.app-releases.index');
    }

    public function download(int $id)
    {
        $release = $this->service->find($id);
        abort_unless(is_file($release->path()), 404);

        return response()->download($release->path(), $release->downloadName(), ['Content-Type' => 'application/vnd.android.package-archive']);
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->service->delete($id), 'admin.app-releases.index');
    }

    public function updateSettings(Request $request)
    {
        $rules = ['show_download' => ['required', Rule::in(['0', '1'])]];
        foreach (AppReleases::PLATFORMS as $p) {
            $rules += [
                "{$p}.minimum_version" => ['nullable', 'string', 'regex:' . AppReleases::VERSION_PATTERN],
                "{$p}.force" => ['nullable', 'boolean'],
                "{$p}.url" => ['nullable', 'url:https,http', 'max:500'],
                "{$p}.message_en" => ['nullable', 'string', 'max:500'],
                "{$p}.message_ar" => ['nullable', 'string', 'max:500'],
            ];
        }
        $data = $request->validate($rules);

        $platformRules = [];
        foreach (AppReleases::PLATFORMS as $p) {
            $platformRules[$p] = [
                'minimum_version' => $data[$p]['minimum_version'] ?? null,
                'force' => (bool) ($data[$p]['force'] ?? false),
                'url' => $data[$p]['url'] ?? null,
                'message_en' => $data[$p]['message_en'] ?? null,
                'message_ar' => $data[$p]['message_ar'] ?? null,
            ];
        }

        return $this->redirectWith($this->service->saveSettings($data['show_download'] === '1', $platformRules), 'admin.app-releases.index');
    }

    /** The smaller of upload_max_filesize and post_max_size, in bytes (0 = no limit). */
    public static function phpUploadLimit(): int
    {
        $bytes = function (string $v): int {
            $v = trim($v);
            $n = (int) $v;

            return match (strtolower(substr($v, -1))) {
                'g' => $n * 1024 ** 3,
                'm' => $n * 1024 ** 2,
                'k' => $n * 1024,
                default => $n,
            };
        };
        $limits = array_filter([$bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))]);

        return $limits ? min($limits) : 0;
    }
}
