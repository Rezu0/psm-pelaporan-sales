<?php

namespace App\Console\Commands;

use App\Models\ReportImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

#[Signature('images:archive')]
#[Description('Pindahkan foto laporan ke Google Drive lewat rclone')]
class ArchiveImages extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('services.rclone.config');
        $remote = config('services.rclone.remote');
        $disk   = Storage::disk('public');

        ReportImage::whereNull('synced_at')
            ->where('created_at', '<', now()->subDay())
            ->chunkById(50, function ($images) use ($config, $remote, $disk) {
                foreach ($images as $image) {
                    if (! $disk->exists($image->path)) {
                        $this->warn("Lewati #{$image->id}: file lokal tidak ada");
                        continue;
                    }

                    $tujuan = $remote.'/'.$image->path;

                    // 1. Upload ke Drive
                    $upload = Process::timeout(300)->run([
                        'rclone', '--config', $config,
                        'copyto', $disk->path($image->path), $tujuan, '--checksum',
                    ]);

                    if ($upload->failed()) {
                        Log::error("Arsip gagal #{$image->id}", ['error' => $upload->errorOutput()]);
                        $this->error("Gagal upload #{$image->id}");
                        continue; // synced_at tetap null, dicoba lagi besok malam
                    }

                    // 2. Pastikan file benar-benar ada di Drive
                    $cek = Process::timeout(60)->run([
                        'rclone', '--config', $config, 'lsf', $tujuan,
                    ]);

                    if ($cek->failed() || trim($cek->output()) === '') {
                        Log::error("Verifikasi arsip gagal #{$image->id}");
                        $this->error("Verifikasi gagal #{$image->id}");
                        continue;
                    }

                    // 3. Baru tandai di database, lalu hapus dari VPS
                    $image->update(['synced_at' => now()]);
                    $disk->delete($image->path); // thumbnail sengaja tidak dihapus

                    $this->info("Diarsip #{$image->id}");
                    $this->error("Gagal upload #{$image->id}: ".trim($upload->errorOutput()));
                }
            });

        return self::SUCCESS;
    }
}