<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class Report extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'segment_id', 'company_name', 'contact_name', 'action',
        'contact_phone', 'contact_email', 'market_date', 'description',
    ];

    protected $casts = [
        'market_date' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | SCOPE  (isi keduanya TEBAKAN dari nama dan cara pemanggilannya)
    |--------------------------------------------------------------------------
    */

    // Report::milik(Auth::id())  -> laporan milik satu user
    public function scopeMilik(Builder $query, ?int $userId = null): Builder
    {
        return $query->where('user_id', $userId ?? Auth::id());
    }

    // ->cari($kata)  -> pencarian teks; kosong = tanpa filter
    public function scopeCari(Builder $query, ?string $kata = null): Builder
    {
        $kata = trim((string) $kata);

        if ($kata !== '') {
            $like = '%'.addcslashes($kata, '%_\\').'%';

            $query->where(function (Builder $q) use ($like) {
                $q->where('company_name', 'like', $like)
                  ->orWhere('contact_name', 'like', $like)
                  ->orWhere('contact_phone', 'like', $like)
                  ->orWhere('contact_email', 'like', $like);
            });
        }

        // terbaru dulu (tebakan)
        return $query->latest('market_date')->latest('id');
    }

    /*
    |--------------------------------------------------------------------------
    | TEKS BAGIKAN  (format teks TEBAKAN, sesuaikan dengan aslinya)
    |--------------------------------------------------------------------------
    */

    public function teksBagikan(): string
    {
        $link = URL::signedRoute('laporan.bagikan', ['id' => $this->id]);

        return implode("\n", [
            '*Laporan Sales*',
            '',
            'Perusahaan : '.$this->company_name,
            'Segmen     : '.($this->segment->nama ?? '-'),
            'Sales      : '.($this->user->name ?? '-'),
            'Kunjungan  : '.$this->market_date->format('d M Y, H:i'),
            'Kontak     : '.($this->contact_name ?: '-').($this->contact_phone ? ' ('.$this->contact_phone.')' : ''),
            '',
            'Deskripsi:',
            $this->description ?: '-',
            '',
            'Detail & foto: '.$link,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(Segment::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ReportImage::class);
    }

    // Foto yang berlaku = baris terbaru (setiap edit foto menambah baris baru).
    // Dua nama untuk relasi yang sama: Blade lama memakai ->foto.
    public function foto(): HasOne
    {
        return $this->hasOne(ReportImage::class)->latestOfMany();
    }

    public function coverImage(): HasOne
    {
        return $this->hasOne(ReportImage::class)->latestOfMany();
    }
}