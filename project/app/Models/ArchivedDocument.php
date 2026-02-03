<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArchivedDocument extends Model
{
    use HasFactory;

    protected $table = 'archived_documents';

    protected $fillable = [
        'type',
        'file_path',
        'client_id',
        'contractor_id',
        'admin_id',
        'project_id',
    ];


    public function client(){
        return $this->belongsTo(Client::class, 'client_id');
    }


    public function contractor()
    {
        return $this->belongsTo(Contractor::class, 'contractor_id');
    }


    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }


    public function project(){
        return $this->belongsTo(Project::class, 'project_id');
    }
}
