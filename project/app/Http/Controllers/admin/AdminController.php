<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    /**
     * Display a listing of admins.
     */
    public function index()
    {
        $admins = Admin::with('role', 'createdBy')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('admin-views.admins.list', [
            'title' => translate('admins'),
            'admins' => $admins
        ]);
    }

    /**
     * Show the form for creating a new admin.
     */
    public function create()
    {
        $roles = AdminRole::where('status', 1)->orderBy('name')->get();
        
        return view('admin-views.admins.create', [
            'title' => translate('create_admin'),
            'roles' => $roles
        ]);
    }

    /**
     * Store a newly created admin in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:admins',
            'phone' => 'nullable|string|max:255',
            'password' => ['required', 'confirmed', Password::defaults()],
            'role_id' => 'nullable|exists:admin_roles,id',
            'status' => 'required|boolean',
        ]);

        Admin::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role_id' => $validated['role_id'] ?? null,
            'status' => $validated['status'],
            'super_admin' => 0,
            'created_by_id' => auth('admin')->id(),
        ]);

        return redirect()->route('admin.admins.list')
            ->with('success', translate('admin_created_successfully'));
    }

    /**
     * Update the status of the specified admin.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean'
        ]);

        $admin = Admin::findOrFail($id);
        
        // Prevent disabling super admin accounts
        if ($admin->super_admin == 1 && $request->status == 0) {
            return redirect()->back()
                ->with('error', translate('cannot_disable_super_admin'));
        }

        $admin->update([
            'status' => $request->status
        ]);

        return redirect()->back()
            ->with('success', translate('admin_status_updated'));
    }
}
