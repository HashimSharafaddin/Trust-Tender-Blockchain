<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Client extends Authenticatable{

    use HasFactory, Notifiable;

    protected $fillable = [
        'email',
        'password',
        'phone_number',
        'mobile_number',
        'address',
        'person_name',
        'company_name',
        'license_number',
        'remember_token',
        'evm_address',
        'evm_encrypted_private_key',
        'public_key',
        'encrypted_private_key',
        'verification_status',
        'verified_at',
        'logo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'encrypted_private_key',
    ];

    protected function casts(): array{
        return [
            'password' => 'hashed',
            'verification_status' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }


    public function projects()
    {
        return $this->hasMany(Project::class, 'client_id');
    }


    public function archivedDocuments(){
        return $this->hasMany(ArchivedDocument::class, 'client_id');
    }


    public function notifications(){
        return $this->hasMany(Notification::class, 'client_id');
    }

}
