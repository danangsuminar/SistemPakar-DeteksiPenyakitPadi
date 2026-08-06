<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penyakit extends Model
{
    protected $table = 'penyakit';
    protected $fillable = ['kode', 'nama', 'deskripsi'];

    public function obats()
    {
        return $this->belongsToMany(Obat::class, 'penyakit_obat', 'penyakit_id', 'obat_id');
    }

    public function gejalas()
    {
        return $this->belongsToMany(Gejala::class, 'gejala_penyakit', 'penyakit_id', 'gejala_id');
    }
}
