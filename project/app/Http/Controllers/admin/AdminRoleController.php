<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use Illuminate\Http\Request;

class AdminRoleController extends Controller
{
    /**
     * Display a listing of admin roles.
     */
    public function index()
    {
        $roles = AdminRole::withCount('admins')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('admin-views.admin-roles.list', [
            'title' => translate('admin_roles'),
            'roles' => $roles
        ]);
    }

    /**
     * Show the form for creating a new admin role.
     */
    public function create()
    {
        return view('admin-views.admin-roles.create', [
            'title' => translate('create_admin_role')
        ]);
    }

    /**
     * Store a newly created admin role in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:admin_roles',
            'modules' => 'nullable|array',
            'status' => 'required|boolean',
        ]);

        AdminRole::create([
            'name' => $validated['name'],
            'modules' => $validated['modules'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()->route('admin.admin-roles.list')
            ->with('success', translate('admin_role_created_successfully'));
    }

    /**
     * Show the form for editing the specified admin role.
     */
    public function edit($id)
    {
        $role = AdminRole::findOrFail($id);
        
        return view('admin-views.admin-roles.edit', [
            'title' => translate('edit_admin_role'),
            'role' => $role
        ]);
    }

    /**
     * Update the specified admin role in storage.
     */
    public function update(Request $request, $id)
    {
        $role = AdminRole::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:admin_roles,name,' . $id,
            'modules' => 'nullable|array',
            'status' => 'required|boolean',
        ]);

        $role->update([
            'name' => $validated['name'],
            'modules' => $validated['modules'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()->route('admin.admin-roles.list')
            ->with('success', translate('admin_role_updated_successfully'));
    }
}
