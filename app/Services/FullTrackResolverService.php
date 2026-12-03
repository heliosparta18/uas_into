<?php

namespace App\Services;

use App\Models\Song;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FullTrackResolverService
{
    private const MIN_FULL_TRACK_BYTES = 1048576; // 1 MB minimum for cached full tracks

    /**
     * Resolve a playable full-track audio source for the given song (zero 30s fallbacks).
     *
     * @return array{type: 'local'|'error', path?: string, mime?: string, source?: string, message?: string}
     */
    public function resolve(Song $song): array
    {
        // Layer 1: Local file in public/ or valid (>1MB) cache in storage/app/public/songs/
        $local = $this->findLocalFile($song);
        if ($local !== null) {
            return $local;
        }

        // Layer 2: Download full-track audio via base_path('bin/yt-dlp.exe')
        return $this->downloadViaYtDlp($song);
    }

    public function getYtDlpBinary(): ?string
    {
        $lockedPath = base_path('bin/yt-dlp.exe');
        if (is_file($lockedPath)) {
            return $lockedPath;
        }

        $unixPath = base_path('bin/yt-dlp');
        if (is_file($unixPath)) {
            return $unixPath;
        }

        return null;
    }

    /**
     * Layer 1: Check public/ and storage/app/public/songs/ for valid full-track audio files.
     * Any cached file in storage/app/public/songs/ smaller than 1 MB is deleted automatically.
     *
     * @return array{type: 'local', path: string, mime: string, source: string}|null
     */
    public function findLocalFile(Song $song): ?array
    {
        $allowedAudioDir = realpath(public_path('audio'));
        $allowedSongsDir = realpath(storage_path('app/public/songs'));

        $filePath = (string) ($song->file_path ?? '');
        if ($filePath !== '' && ! str_starts_with($filePath, 'http') && ! str_starts_with($filePath, 'pending://')) {
            if (str_contains($filePath, '..')) {
                Log::warning('DYSA Security: Upaya path traversal diblokir pada file_path.', [
                    'song_id' => $song->id,
                    'file_path' => $filePath,
                ]);

                return null;
            }

            $publicCandidate = realpath(public_path($filePath));
            if ($publicCandidate !== false && is_file($publicCandidate) && filesize($publicCandidate) > 0) {
                $inAudio = $allowedAudioDir !== false && str_starts_with($publicCandidate, $allowedAudioDir);
                $inSongs = $allowedSongsDir !== false && str_starts_with($publicCandidate, $allowedSongsDir);

                if (! $inAudio && ! $inSongs) {
                    Log::warning('DYSA Security: Akses file di luar direktori audio/songs diblokir.', [
                        'song_id' => $song->id,
                        'resolved' => $publicCandidate,
                    ]);

                    return null;
                }

                return [
                    'type' => 'local',
                    'path' => $publicCandidate,
                    'mime' => $this->guessMime($publicCandidate),
                    'source' => 'local-public',
                ];
            }
        }

        foreach (['webm', 'm4a', 'mp3', 'ogg'] as $ext) {
            $relative = "songs/{$song->slug}.{$ext}";
            if (Storage::disk('public')->exists($relative)) {
                $fullPath = Storage::disk('public')->path($relative);
                $size = @filesize($fullPath) ?: 0;

                if ($size < self::MIN_FULL_TRACK_BYTES) {
                    @unlink($fullPath);
                    Log::warning('DYSA FullTrackResolver: Menghapus cache korup/klip <1MB untuk diunduh ulang.', [
                        'song' => $song->title,
                        'file' => $relative,
                        'size' => $size,
                    ]);

                    continue;
                }

                return [
                    'type' => 'local',
                    'path' => $fullPath,
                    'mime' => $this->guessMime($fullPath),
                    'source' => 'local-cache',
                ];
            }
        }

        return null;
    }

    /**
     * @return array{type: 'local'|'error', path?: string, mime?: string, source?: string, message?: string}
     */
    private function downloadViaYtDlp(Song $song): array
    {
        $bin = $this->getYtDlpBinary();
        if ($bin === null) {
            $msg = 'Binary bin/yt-dlp.exe tidak ditemukan.';
            Log::error("DYSA FullTrackResolver: {$msg}");

            return ['type' => 'error', 'message' => $msg];
        }

        try {
            Storage::disk('public')->makeDirectory('songs');
            $tmpDir = storage_path('app/tmp');
            if (! is_dir($tmpDir)) {
                mkdir($tmpDir, 0775, true);
            }

            $outputTemplate = Storage::disk('public')->path("songs/{$song->slug}.%(ext)s");
            $isMerryXmasMissYou = stripos($song->title, 'Merry Christmas, I Miss You') !== false;
            $query = $isMerryXmasMissYou
                ? '"Bleachers" "Merry Christmas, I Miss You" audio'
                : trim("{$song->artist_name} - {$song->title} official audio lyrics");

            $baseArgs = [
                $bin,
                '--no-playlist',
                '--no-part',
                '--no-check-certificates',
                '--geo-bypass',
                '-f',
                'bestaudio[ext=webm]/bestaudio[ext=m4a]/bestaudio',
                '-o',
                $outputTemplate,
            ];

            $env = [
                'TEMP' => $tmpDir,
                'TMP' => $tmpDir,
                'TMPDIR' => $tmpDir,
                'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
                'PATH' => getenv('PATH') ?: 'C:\\Windows\\System32;C:\\Windows',
                'USERPROFILE' => getenv('USERPROFILE') ?: $tmpDir,
            ];

            $result = null;
            if ($isMerryXmasMissYou) {
                $result = Process::timeout(120)
                    ->env($env)
                    ->run([
                        ...$baseArgs,
                        '--max-downloads',
                        '1',
                        '--match-filter',
                        "title!*='Please Don\\'t Call' & title!*='please don\\'t call'",
                        "ytsearch5:{$query}",
                    ]);
            } elseif ($song->duration > 45) {
                $minDur = max(30, $song->duration - 25);
                $maxDur = $song->duration + 25;
                $result = Process::timeout(120)
                    ->env($env)
                    ->run([
                        ...$baseArgs,
                        '--max-downloads',
                        '1',
                        '--match-filter',
                        "duration >= {$minDur} & duration <= {$maxDur}",
                        "ytsearch5:{$query}",
                    ]);
            }

            if ($this->findLocalFile($song) === null) {
                $searchPrefix = $isMerryXmasMissYou ? 'ytsearch1:' : 'ytsearch1:';
                $result = Process::timeout(120)
                    ->env($env)
                    ->run([
                        ...$baseArgs,
                        "{$searchPrefix}{$query}",
                    ]);
            }

            $cached = $this->findLocalFile($song);
            if ($cached === null) {
                $err = trim($result->errorOutput() ?: $result->output());
                Log::error('DYSA yt-dlp gagal mengunduh full-track.', [
                    'song' => $song->title,
                    'artist' => $song->artist_name,
                    'exit_code' => $result->exitCode(),
                    'error' => $err,
                ]);

                return [
                    'type' => 'error',
                    'message' => 'yt-dlp gagal: '.Str::limit($err !== '' ? $err : 'cek laravel.log', 110),
                ];
            }

            $ext = pathinfo($cached['path'], PATHINFO_EXTENSION);
            $song->file_path = "storage/songs/{$song->slug}.{$ext}";
            $song->save();

            return $cached;
        } catch (Throwable $e) {
            Log::error('DYSA yt-dlp exception.', [
                'song' => $song->title,
                'exception' => $e->getMessage(),
            ]);

            return [
                'type' => 'error',
                'message' => 'Terjadi kesalahan saat memproses full-track audio.',
            ];
        }
    }

    private function guessMime(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'm4a', 'mp4' => 'audio/mp4',
            'ogg' => 'audio/ogg',
            'webm' => 'audio/webm',
            'wav' => 'audio/wav',
            default => 'audio/mpeg',
        };
    }
}
