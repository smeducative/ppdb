<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PesertaPPDB extends Model
{
    use HasFactory, SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $table = 'peserta_ppdb';

    protected $guarded = [];

    protected $casts = [
        'akademik' => 'array',
        'non_akademik' => 'array',
        'tanggal_lahir' => 'date',
        'bertindik' => 'boolean',
        'bertato' => 'boolean',
        'yatim_piatu' => 'boolean',
    ];

    protected $with = ['jurusan'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->id = Str::uuid();
            $tahunAjaran = PpdbSetting::tahunAjaran();
            $periode = TahunAjaranPeriode::resolveForDate(now())
                ?? TahunAjaranPeriode::query()->where('nama', $tahunAjaran)->first()
                ?? TahunAjaranPeriode::active();

            $model->no_urut = $model->getNoUrut($model->jurusan_id, $periode, $tahunAjaran);
            $model->semester = $tahunAjaran;

            $jurusan = Jurusan::find($model->jurusan_id);
            $model->no_pendaftaran = $jurusan->abbreviation.'-'.Str::padLeft($model->no_urut, 3, 0).'-'.now()->format('m-y');

            $model->attributes['nama_lengkap'] = str($model->attributes['nama_lengkap'])->title();
            $model->attributes['tempat_lahir'] = str($model->attributes['tempat_lahir'])->title();
        });

        static::updating(function ($model) {
            $model->attributes['nama_lengkap'] = str($model->attributes['nama_lengkap'])->title();
            $model->attributes['tempat_lahir'] = str($model->attributes['tempat_lahir'])->title();
        });
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class)->withTrashed();
    }

    public function getNoUrut($jurusanId, ?TahunAjaranPeriode $periode = null, ?string $tahunAjaran = null): int
    {
        $resolvedPeriode = $periode ?? TahunAjaranPeriode::resolveForDate(now()) ?? TahunAjaranPeriode::active();
        $resolvedTahunAjaran = $tahunAjaran ?? PpdbSetting::tahunAjaran();

        $query = $this->whereJurusanId($jurusanId)->withTrashed();

        if ($resolvedPeriode !== null) {
            [$start, $end] = $resolvedPeriode->dateRange();
            $query->whereBetween('created_at', [$start, $end]);
        } else {
            $query->where('semester', $resolvedTahunAjaran);
        }

        return (int) ($query->max('no_urut') ?? 0) + 1;
    }

    /**
     * Filter peserta berdasarkan rentang waktu periode tahun ajaran.
     */
    public function scopeInPeriode(Builder $query, ?TahunAjaranPeriode $periode, string $column = 'created_at'): Builder
    {
        if ($periode !== null) {
            return $query->whereBetween($column, $periode->dateRange());
        }

        return $query->where('semester', PpdbSetting::tahunAjaran());
    }

    public function kwitansi()
    {
        return $this->hasMany(Kwitansi::class, 'peserta_ppdb_id');
    }

    public function ukuranSeragam()
    {
        return $this->hasOne(UkuranSeragam::class, 'peserta_ppdb_id');
    }

    public function toWhatsapp($no)
    {
        if (! $no) {
            return $no;
        }

        $no = preg_replace('/^0/', '62', $no);
        $no = preg_replace('/^8/', '628', $no);

        // Menghasilkan URL WhatsApp
        return 'https://wa.me/'.$no;
    }
}
