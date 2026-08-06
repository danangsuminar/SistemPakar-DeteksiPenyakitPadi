<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gejala extends Model
{
    protected $table = 'gejala';
    protected $fillable = ['kode', 'deskripsi'];

    public function penyakits()
    {
        return $this->belongsToMany(Penyakit::class, 'gejala_penyakit', 'gejala_id', 'penyakit_id');
    }
}
