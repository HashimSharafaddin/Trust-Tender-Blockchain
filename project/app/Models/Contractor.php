<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Contractor extends Authenticatable{

    use HasFactory, Notifiable;

    protected $fillable = [
        'person_name',
        'email',
        'password',
        'remember_token',
        'phone_number',
        'mobile_number',
        'address',
        'company_name',
        'license_number',
        'evm_address',
        'evm_encrypted_private_key',
        'public_key',
        'verification_status',
        'verified_at',
        'status',
        'logo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'verification_status' => 'boolean',
            'verified_at' => 'datetime',
            'status' => 'boolean',
        ];
    }


    public function bids()
    {
        return $this->hasMany(Bid::class, 'contractor_id');
    }


    public function archivedDocuments(){
        return $this->hasMany(ArchivedDocument::class, 'contractor_id');
    }


    public function notifications(){
        return $this->hasMany(Notification::class, 'contractor_id');
    }
}
