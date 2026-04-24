<?php

namespace App\Http\Controllers;

use App\Models\Perusahaan;
use App\Http\Requests\StorePerusahaanRequest;
use App\Http\Requests\UpdatePerusahaanRequest;

// tambahan untuk menangani form request
use Illuminate\Foundation\Http\FormRequest;

class PerusahaanController extends Controller
{
    public function index()
    {
        //query data
        $perusahaan = Perusahaan::all(); // FIX (huruf besar)
        return view('perusahaan.view',
                    [
                        'perusahaan' => $perusahaan
                    ]
                  );
    }

    public function create()
    {
        return view('perusahaan.create',
                    [
                        'kode_perusahaan' => Perusahaan::getKodePerusahaan()
                    ]
                  );
    }

    public function store(StorePerusahaanRequest $request)
    {
        $validated = $request->validate([
            'kode_perusahaan' => 'required',
            'nama_perusahaan' => 'required|unique:perusahaan|min:5|max:255',
            'alamat_perusahaan' => 'required',
        ]);

        Perusahaan::create($request->all());
        
        return redirect()->route('perusahaan.index')->with('success','Data Berhasil di Input');
    }

    public function show(Perusahaan $perusahaan)
    {
        //
    }

    public function edit(Perusahaan $perusahaan)
    {
        return view('perusahaan.edit', compact('perusahaan'));
    }

    public function update(UpdatePerusahaanRequest $request, Perusahaan $perusahaan)
    {
        $validated = $request->validate([
            'kode_perusahaan' => 'required',
            'nama_perusahaan' => 'required|min:5|max:255',
            'alamat_perusahaan' => 'required',
        ]);
    
        $perusahaan->update($validated);
    
        return redirect()->route('perusahaan.index')->with('success','Data Berhasil di Ubah');
    }

    public function destroy(Perusahaan $perusahaan)
    {
        //hapus dari database
        $perusahaan->delete(); // FIX (hapus $id yang tidak ada)

        return redirect()->route('perusahaan.index')->with('success','Data Berhasil di Hapus');
    }
}