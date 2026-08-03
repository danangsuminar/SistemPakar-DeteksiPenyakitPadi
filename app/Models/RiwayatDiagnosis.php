<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatDiagnosis extends Model
{
    protected $table = 'riwayat_diagnosis';
    protected $fillable = ['tanggal', 'hasil', 'id_petani', 'nama_petani', 'id_diagnosis'];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function petani()
    {
        return $this->belongsTo(User::class, 'id_petani');
    }

    public function diagnosis()
    {
        return $this->belongsTo(Diagnosis::class, 'id_diagnosis');
    }
}
