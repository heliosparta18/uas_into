<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Services\FullTrackResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamController extends Controller
{
    public function streamSong(
        Request $request,
        Song $song,
        FullTrackResolverService $resolver,
    ): StreamedResponse|RedirectResponse|JsonResponse {
        $resolved = $resolver->resolve($song);

        if ($resolved['type'] === 'local' && isset($resolved['path'])) {
            return $this->streamLocalWithRange(
                $request,
                $resolved['path'],
                $resolved['mime'] ?? 'audio/mpeg',
            );
        }

        if ($resolved['type'] === 'remote' && isset($resolved['url'])) {
            return redirect()->away($resolved['url'], 302, [
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response()->json([
            'message' => 'Sumber audio full-track tidak tersedia untuk lagu ini.',
        ], 404);
    }

    private function streamLocalWithRange(Request $request, string $path, string $mime): StreamedResponse
    {
        $size = filesize($path) ?: 0;
        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;

        $rangeHeader = $request->header('Range');
        if (is_string($rangeHeader) && preg_match('/bytes=(\d*)-(\d*)/', $rangeHeader, $matches)) {
            $reqStart = $matches[1] !== '' ? (int) $matches[1] : 0;
            $reqEnd = $matches[2] !== '' ? (int) $matches[2] : $end;

            if ($reqStart <= $reqEnd && $reqStart < $size) {
                $start = $reqStart;
                $end = min($reqEnd, $size - 1);
                $status = 206;
            }
        }

        $length = max(0, ($end - $start) + 1);

        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Content-Length' => (string) $length,
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Expose-Headers' => 'Content-Range, Accept-Ranges, Content-Length',
            'Cache-Control' => 'public, max-age=86400',
        ];

        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        return response()->stream(function () use ($path, $start, $length): void {
            $handle = fopen($path, 'rb');
            if ($handle === false) {
                return;
            }

            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && ! feof($handle)) {
                $chunkSize = min(8192, $remaining);
                $buffer = fread($handle, $chunkSize);
                if ($buffer === false) {
                    break;
                }
                echo $buffer;
                $remaining -= strlen($buffer);
                if (connection_aborted()) {
                    break;
                }
            }
            fclose($handle);
        }, $status, $headers);
    }
}
