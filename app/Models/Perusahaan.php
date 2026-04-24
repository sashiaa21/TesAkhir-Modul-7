<?php

namespace App\Models;
use App\Models\Perusahaan; // FIX (huruf besar)

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// tambahan untuk DB
use Illuminate\Support\Facades\DB;

class Perusahaan extends Model // FIX (huruf besar)
{
    use HasFactory;

    protected $table = 'perusahaan';

    protected $guarded = [];

    public static function getKodePerusahaan()
    {
        $sql = "SELECT IFNULL(MAX(kode_perusahaan), 'PR-000') as kode_perusahaan 
                FROM perusahaan";
        $kodeperusahaan = DB::select($sql);

        foreach ($kodeperusahaan as $kdprsh) {
            $kd = $kdprsh->kode_perusahaan;
        }

        $noawal = substr($kd,-3);
        $noakhir = $noawal+1;
        
        $noakhir = 'PR-'.str_pad($noakhir,3,"0",STR_PAD_LEFT); 

        return $noakhir;
    }
}