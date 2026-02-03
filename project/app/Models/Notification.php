<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model{
    use HasFactory;

    protected $fillable = [
        'for_admin',
        'client_id',
        'contractor_id',
        'data',
        'status',
    ];

    protected $casts = [
        'for_admin' => 'boolean',
        'status' => 'boolean',
    ];


    public function getDataAttribute($value)   {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return $decoded !== null ? $decoded : [];
        }
        return $value ?? [];
    }


    public function setDataAttribute($value){
        $this->attributes['data'] = is_string($value) ? $value : json_encode($value);
    }


    public function client(){
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function contractor(){
        return $this->belongsTo(Contractor::class, 'contractor_id');
    }







}
