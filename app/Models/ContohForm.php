<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContohForm extends Model
{
    use HasFactory;

     protected $table = 'rtisan  make:filament-resource ContohForm 
'; // Nama tabel eksplisit

    protected $guarded = [];
}

