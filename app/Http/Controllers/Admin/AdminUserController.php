<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\Admin\AdminUserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Admin accounts (super admins only) and the activity log. */
class AdminUserController extends Controller
{
    public function __construct(protected AdminUserService $adminUserService)
    {
    }

    public function index()
    {
        return view('admin.admins.index', ['admins' => $this->adminUserService->getAdmins()]);
    }

    public function create()
    {
        return view('admin.admins.form', ['admin' => null]);
    }

    public function edit(int $id)
    {
        return view('admin.admins.form', ['admin' => $this->adminUserService->getAdmin($id)]);
    }

    public function store(Request $request)
    {
        return $this->redirectWith(
            $this->adminUserService->saveAdmin(null, $this->validated($request, null), Auth::guard('admin')->id()),
            'admin.admins.index'
        );
    }

    public function update(Request $request, int $id)
    {
        return $this->redirectWith(
            $this->adminUserService->saveAdmin($id, $this->validated($request, $id), Auth::guard('admin')->id()),
            'admin.admins.index'
        );
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->adminUserService->deleteAdmin($id, Auth::guard('admin')->id()), 'admin.admins.index');
    }

    public function logs(Request $request)
    {
        $category = $request->query('category') ?: null;
        $search = trim((string) $request->query('q')) ?: null;

        return view('admin.logs.index', [
            'logs' => $this->adminUserService->getLogs($category, $search),
            'category' => $category,
            'search' => $search,
        ]);
    }

    private function validated(Request $request, ?int $id): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:150', 'alpha_dash', Rule::unique('tbl_admins', 'username')->ignore($id)],
            'email' => ['nullable', 'email', 'max:191', Rule::unique('tbl_admins', 'email')->ignore($id)],
            'role' => ['required', Rule::in(Admin::ROLES)],
            'is_active' => ['required', 'boolean'],
            'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
    }
}
