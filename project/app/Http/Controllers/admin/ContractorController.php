<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contractor;
use App\Models\ArchivedDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContractorController extends Controller
{
    /**
     * Display a listing of contractors.
     */
    public function index(Request $request)
    {
        $query = Contractor::query();

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('person_name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('mobile_number', 'like', "%{$search}%");
            });
        }

        $contractors = $query->orderBy('created_at', 'desc')->get();

        return view('admin-views.contractors.list', [
            'title' => translate('contractors'),
            'contractors' => $contractors,
            'search' => $request->search ?? ''
        ]);
    }

    /**
     * Display pending contractors (unverified).
     */
    public function pending()
    {
        $contractors = Contractor::where('verification_status', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin-views.contractors.pending', [
            'title' => 'Pending Contractors',
            'contractors' => $contractors
        ]);
    }

    /**
     * Display the specified contractor.
     */
    public function show($id)
    {
        $contractor = Contractor::findOrFail($id);
        // Get only registration documents (exclude project attachments)
        $documents = ArchivedDocument::where('contractor_id', $id)
            ->whereNull('project_id')
            ->where('type', 'license')
            ->get();

        // Get projects that this contractor has bid on
        $projects = \App\Models\Project::whereHas('bids', function($query) use ($id) {
            $query->where('contractor_id', $id);
        })->with(['client', 'bids' => function($query) use ($id) {
            $query->where('contractor_id', $id);
        }])->orderBy('created_at', 'desc')
            ->get();

        return view('admin-views.contractors.show', [
            'title' => 'Contractor Details',
            'contractor' => $contractor,
            'documents' => $documents,
            'projects' => $projects
        ]);
    }


    public function approve($id){
        $contractor = Contractor::findOrFail($id);

        $contractor->update([
            'verification_status' => 1,
            'verified_at' => now(),
        ]);


        $data = [
            'title' =>  'account_approved',
            'description' => 'Account approved by admin',
            'contractor_id' => $id,
            'type' => 'account_approved',
        ];

        DB::table('notifications')->insert([
            'for_admin' => false,
            'data' => json_encode($data),
            'contractor_id' => $id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);


        // Optionally update the archived document admin_id if reviewing license
        $documents = ArchivedDocument::where('contractor_id', $id)
            ->where('type', 'license')
            ->whereNull('admin_id')
            ->get();

        foreach ($documents as $document) {
            $document->update([
                'admin_id' => auth('admin')->id(),
            ]);
        }

        return redirect()->back()->with('success', 'Contractor approved successfully.');
    }

    /**
     * View/download a document.
     */
    public function viewDocument($id)
    {
        $document = ArchivedDocument::findOrFail($id);

        if (!Storage::disk('public')->exists($document->file_path)) {
            return redirect()->back()->with('error', 'File not found.');
        }

        return Storage::disk('public')->response($document->file_path);
    }
}
