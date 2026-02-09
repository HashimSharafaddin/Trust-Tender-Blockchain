<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ArchivedDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller{

    public function index(Request $request)
    {
        $query = Client::query();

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

        $clients = $query->orderBy('created_at', 'desc')->get();

        return view('admin-views.clients.list', [
            'title' => translate('clients'),
            'clients' => $clients,
            'search' => isset($request->search) ? $request->search : ''
        ]);
    }



    public function pending()
    {
        $clients = Client::where('verification_status', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin-views.clients.pending', [
            'title' => 'Pending Clients',
            'clients' => $clients
        ]);
    }



    public function show($id){

        $client = Client::findOrFail($id);
        // Get only registration documents (exclude project attachments)
        $documents = ArchivedDocument::where('client_id', $id)
            ->where('type', 'license')
            ->whereNull('project_id')
            ->get();
        $projects = $client->projects()->orderBy('created_at', 'desc')->get();

        return view('admin-views.clients.show', [
            'title' => 'Client Details',
            'client' => $client,
            'documents' => $documents,
            'projects' => $projects
        ]);
    }


    public function approve($id){
        $client = Client::findOrFail($id);

        $client->update([
            'verification_status' => 1,
            'verified_at' => now(),
        ]);


        $data = [
            'title' =>  'account_approved',
            'description' => 'Account approved by admin',
            'client_id' => $id,
            'type' => 'account_approved',
        ];

        DB::table('notifications')->insert([
            'for_admin' => false,
            'data' => json_encode($data),
            'client_id' => $id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);


        // Optionally update the archived document admin_id if reviewing license
        $documents = ArchivedDocument::where('client_id', $id)
            ->where('type', 'license')
            ->whereNull('admin_id')
            ->get();

        foreach ($documents as $document) {
            $document->update([
                'admin_id' => auth('admin')->id(),
            ]);
        }

        return redirect()->back()->with('success', 'Client approved successfully.');
    }

    public function viewDocument($id){

        $document = ArchivedDocument::findOrFail($id);

        if (!Storage::disk('public')->exists($document->file_path)) {
            return redirect()->back()->with('error', 'File not found.');
        }

        return Storage::disk('public')->response($document->file_path);
    }
}
