<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Foundation\Auth\User as Authenticatable;

use Illuminate\Notifications\Notifiable;


class User extends Authenticatable

{

    use Notifiable;


    protected $fillable = [

        'name', 'employee_id', 'phone_internal', 'phone_mobile',

        'email', 'password', 'role', 'lab_id',

    ];


    protected $hidden = ['password', 'remember_token'];


    protected function casts(): array

    {

        return ['password' => 'hashed'];

    }


    public function lab(): BelongsTo { return $this->belongsTo(Lab::class); }

    public function borrowings(): HasMany { return $this->hasMany(Borrowing::class); }


    public function isAdmin(): bool { return $this->role === 'admin'; }


    public function isAdminOfLab($labId): bool

    {

        return $this->isAdmin() && (int) $this->lab_id === (int) $labId;

    }

}