<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class ApplicationPartner extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'application_partners';
    protected $primaryKey = 'application_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'application_name',
        'application_code',
        'token',
        'status',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function getAuthPassword()
    {
        return $this->token;
    }
}
