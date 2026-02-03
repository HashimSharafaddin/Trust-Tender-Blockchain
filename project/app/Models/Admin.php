<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'super_admin',
        'role_id',
        'status',
        'remember_token',
        'created_by_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'super_admin' => 'boolean',
            'status' => 'boolean',
        ];
    }

    /**
     * Get the role that owns the admin.
     */
    public function role()
    {
        return $this->belongsTo(AdminRole::class, 'role_id');
    }

    /**
     * Get the admin who created this admin.
     */
    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by_id');
    }

    /**
     * Get all admins created by this admin.
     */
    public function createdAdmins()
    {
        return $this->hasMany(Admin::class, 'created_by_id');
    }

    /**
     * Get the archived documents for the admin.
     */
    public function archivedDocuments()
    {
        return $this->hasMany(ArchivedDocument::class, 'admin_id');
    }
}
