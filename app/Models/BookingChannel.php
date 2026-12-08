<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingChannel extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
        'ref_branch_id',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'booking_channels';
}
