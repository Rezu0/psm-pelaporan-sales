<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class ReportImage extends Model
{
    protected $fillable = ['report_id', 'path', 'thumb_path', 'size_bytes', 'synced_at'];

    protected $casts = [
        'synced_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function isArchived(): bool
    {
        return $this->synced_at !== null;
    }

    // Gambar penuh: selalu lewat route, controller yang memilih VPS atau Drive
    public function getUrlAttribute(): string
    {
        return route('report-images.show', $this);
    }

    public function getThumbUrlAttribute(): string
    {
        return $this->thumb_path
            ? asset('storage/'.$this->thumb_path)
            : $this->url;   // fallback untuk data lama tanpa thumbnail
    }

    protected static function booted(): void
    {
        // Saat satu gambar dihapus lewat model, hapus juga filenya
        static::deleting(function (ReportImage $image) {
            Storage::disk('public')->delete(array_filter([$image->path, $image->thumb_path]));

            if ($image->isArchived()) {
                Process::timeout(60)->run([
                    'rclone', '--config', config('services.rclone.config'),
                    'deletefile', config('services.rclone.remote').'/'.$image->path,
                ]);
            }
        });
    }
}