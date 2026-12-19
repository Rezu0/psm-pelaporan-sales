<?php

namespace App\Http\Controllers;

use App\Models\ReportImage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ReportImageController extends Controller
{
    // Untuk user yang login (route report-images.show)
    public function show(ReportImage $image)
    {
        $laporan = $image->report()->withTrashed()->firstOrFail();

        // sales hanya boleh melihat foto laporannya sendiri
        if (Auth::user()->role === 'sales' && (int) $laporan->user_id !== (int) Auth::id()) {
            abort(403);
        }

        return $this->kirim($image);
    }

    // Untuk halaman bagikan tanpa login (route report-images.shared, dijaga middleware signed)
    public function shared(ReportImage $image)
    {
        return $this->kirim($image);
    }

    private function kirim(ReportImage $image)
    {
        // Masih di VPS
        if (! $image->isArchived() && Storage::disk('public')->exists($image->path)) {
            return response()->stream(function () use ($image) {
                $stream = Storage::disk('public')->readStream($image->path);

                if ($stream === false) {
                    abort(404);
                }

                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }, 200, [
                'Content-Type'  => mime_content_type(Storage::disk('public')->path($image->path)) ?: 'application/octet-stream',
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        // Sudah diarsip: stream dari Drive lewat rclone
        $process = new Process([
            'rclone', '--config', (string) config('services.rclone.config'),
            'cat', config('services.rclone.remote').'/'.$image->path,
        ]);
        $process->setTimeout(60);

        return response()->stream(function () use ($process) {
            $process->run(function ($type, $buffer) {
                if ($type === Process::OUT) {
                    echo $buffer;
                    flush();
                }
            });
        }, 200, [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}