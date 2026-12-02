<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Services\FullTrackResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamController extends Controller
{
    public function streamSong(
        Request $request,
        Song $song,
        FullTrackResolverService $resolver,
    ): StreamedResponse|JsonResponse {
        $resolved = $resolver->resolve($song);

        if ($resolved['type'] === 'local' && isset($resolved['path'])) {
            return $this->streamLocalWithRange(
                $request,
                $resolved['path'],
                $resolved['mime'] ?? 'audio/mpeg',
            );
        }

        if ($resolved['type'] === 'remote' && isset($resolved['url'])) {
            return $this->proxyRemoteWithRange($request, $resolved['url']);
        }

        return response()->json([
            'message' => 'Sumber audio tidak tersedia untuk lagu ini.',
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

    private function proxyRemoteWithRange(Request $request, string $remoteUrl): StreamedResponse|JsonResponse
    {
        $rangeHeader = $request->header('Range');
        $reqHeaders = ['User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'];
        if (is_string($rangeHeader) && $rangeHeader !== '') {
            $reqHeaders[] = "Range: {$rangeHeader}";
        } else {
            $reqHeaders[] = 'Range: bytes=0-';
        }

        // Probe first byte-range via GET (avoids YouTube/googlevideo 403 on HEAD requests).
        $chProbe = curl_init($remoteUrl);
        curl_setopt_array($chProbe, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => ['User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Range: bytes=0-1'],
            CURLOPT_HEADER => true,
        ]);
        $probeRaw = curl_exec($chProbe);
        $status = (int) curl_getinfo($chProbe, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($chProbe, CURLINFO_CONTENT_TYPE) ?: 'audio/mp4';
        $effectiveUrl = curl_getinfo($chProbe, CURLINFO_EFFECTIVE_URL) ?: $remoteUrl;
        curl_close($chProbe);

        if ($status >= 400 || $status === 0) {
            return response()->json(['message' => 'Gagal mengakses stream audio eksternal.'], 502);
        }

        $totalSize = null;
        if (is_string($probeRaw) && preg_match('/Content-Range:\s*bytes\s+\d+-\d+\/(\d+)/i', $probeRaw, $m)) {
            $totalSize = (int) $m[1];
        }

        $respStatus = (is_string($rangeHeader) && $rangeHeader !== '' && $totalSize !== null) ? 206 : 200;
        $respHeaders = [
            'Content-Type' => str_contains($contentType, 'audio') || str_contains($contentType, 'mp4') ? $contentType : 'audio/mp4',
            'Accept-Ranges' => 'bytes',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Expose-Headers' => 'Content-Range, Accept-Ranges, Content-Length',
            'Cache-Control' => 'public, max-age=3600',
        ];

        if ($totalSize !== null) {
            if ($respStatus === 206 && preg_match('/bytes=(\d+)-(\d*)/', (string) $rangeHeader, $rm)) {
                $start = (int) $rm[1];
                $end = $rm[2] !== '' ? min((int) $rm[2], $totalSize - 1) : ($totalSize - 1);
                $respHeaders['Content-Range'] = "bytes {$start}-{$end}/{$totalSize}";
                $respHeaders['Content-Length'] = (string) max(0, ($end - $start) + 1);
            } else {
                $respHeaders['Content-Length'] = (string) $totalSize;
            }
        }

        return response()->stream(function () use ($effectiveUrl, $reqHeaders): void {
            $ch = curl_init($effectiveUrl);
            curl_setopt_array($ch, [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_HTTPHEADER => $reqHeaders,
                CURLOPT_WRITEFUNCTION => function ($chHandle, string $data): int {
                    echo $data;
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();

                    return connection_aborted() ? 0 : strlen($data);
                },
            ]);
            curl_exec($ch);
            curl_close($ch);
        }, $respStatus, $respHeaders);
    }
}
