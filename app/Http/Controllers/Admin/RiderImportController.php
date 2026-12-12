<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Admin\RiderImportRepository;
use App\Services\Admin\RiderImportService;
use Illuminate\Http\Request;

/** Riders from the club's member list (Baserow "Members" export, CSV). super_admin. */
class RiderImportController extends Controller
{
    public function __construct(protected RiderImportService $service)
    {
    }

    public function create()
    {
        return view('admin.riders.import', ['result' => null, 'columns' => RiderImportRepository::COLUMNS]);
    }

    /** "Only check" rolls everything back and shows what an import would do. The file is not kept. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt'],
            'check_only' => ['nullable', 'boolean'],
        ]);

        $result = $this->service->import($data['file']->getRealPath(), !$request->boolean('check_only'));

        if (!$result['success']) {
            return back()->with('error', $result['message']);
        }

        return view('admin.riders.import', ['result' => $result, 'columns' => RiderImportRepository::COLUMNS]);
    }
}
