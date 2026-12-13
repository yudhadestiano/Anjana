<?php

namespace App\Libraries;

/**
 * Orkestrator pembuatan video marketing 30-45 detik MP4 lengkap dengan suara narasi Indonesia.
 */
class GtmVideoGeneratorService
{
    public static function isServerRendererAvailable(): bool
    {
        if (! self::isFunctionUsable('proc_open') && ! self::isFunctionUsable('exec')) {
            return false;
        }

        return self::resolvePythonBinary() !== null && self::resolveFfmpegBinary() !== null;
    }

    /**
     * Hasilkan langsung video MP4 (30-45 detik) untuk proyek video yang ada dan perbarui database.
     *
     * @param array<string, mixed> $project
     *
     * @return array{
     *   ok: bool,
     *   video_url: string|null,
     *   voiceover_url: string|null,
     *   duration_sec: float,
     *   audio_source: string,
     *   error: string|null
     * }
     */
    public static function generateDirectShortVideo(array $project): array
    {
        if (self::isFunctionUsable('set_time_limit')) {
            @set_time_limit(120);
        }
        $id = (int) ($project['id'] ?? 0);
        if ($id <= 0) {
            return ['ok' => false, 'video_url' => null, 'voiceover_url' => null, 'duration_sec' => 0.0, 'audio_source' => 'none', 'error' => 'ID proyek video tidak valid.'];
        }

        if (! self::isFunctionUsable('proc_open') && ! self::isFunctionUsable('exec')) {
            return [
                'ok'            => false,
                'video_url'     => null,
                'voiceover_url' => null,
                'duration_sec'  => 0.0,
                'audio_source'  => 'none',
                'error'         => 'Render MP4 otomatis tidak tersedia di hosting ini karena fungsi proses server (proc_open/exec) dinonaktifkan PHP. Gunakan Generate Ide, Script & Narasi AI lalu unggah video final secara manual.',
            ];
        }

        $pythonBin = self::resolvePythonBinary();
        $ffmpegBin = self::resolveFfmpegBinary();
        $script    = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'render_gtm_video.py';

        if ($pythonBin === null || $ffmpegBin === null || ! is_file($script)) {
            return [
                'ok'           => false,
                'video_url'    => null,
                'voiceover_url'=> null,
                'duration_sec' => 0.0,
                'audio_source' => 'none',
                'error'        => 'Renderer server (Python + FFmpeg) belum tersedia di environment ini.',
            ];
        }

        $gemini             = new GtmGeminiContentService();
        $title              = trim((string) ($project['title'] ?? ''));
        $topic              = trim((string) ($project['topic'] ?? $title));
        $persona            = strtoupper(trim((string) ($project['target_persona'] ?? 'UMUM')));
        $jenjang            = strtoupper(trim((string) ($project['jenjang'] ?? 'SEMUA')));
        $platform           = trim((string) ($project['platform'] ?? 'Reels / TikTok / Shorts'));
        $ideaBrief          = trim((string) ($project['idea_brief'] ?? ''));
        $scriptDirection    = trim((string) ($project['script_direction'] ?? ''));
        $narrationText      = trim((string) ($project['narration_text'] ?? ''));
        $publisherChecklist = trim((string) ($project['publisher_checklist'] ?? ''));

        // 1. Jika script / narasi masih kosong, lengkapi otomatis dari Gemini AI (mode 30-45 detik)
        if ($ideaBrief === '' || $scriptDirection === '' || $narrationText === '') {
            $aiRes = $gemini->generateVideoPipeline($topic, [
                'persona'  => $persona,
                'jenjang'  => $jenjang,
                'platform' => $platform,
                'duration' => '30-45 detik',
            ]);
            if ($title === '') {
                $title = $aiRes['title'];
            }
            if ($ideaBrief === '') {
                $ideaBrief = $aiRes['idea_brief'];
            }
            if ($scriptDirection === '') {
                $scriptDirection = $aiRes['script_direction'];
            }
            if ($narrationText === '') {
                $narrationText = $aiRes['narration_text'];
            }
            if ($publisherChecklist === '') {
                $publisherChecklist = $aiRes['publisher_checklist'];
            }
        }

        // 2. Hasilkan audio narasi WAV via Gemini Neural TTS (fallback ke Windows SAPI jika tersedia)
        $stamp       = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
        $audioRel    = 'uploads/gtm_videos/audio/narasi_' . $id . '_' . $stamp . '.wav';
        $audioAbs    = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $audioRel);
        $audioSource = 'silent';
        $voiceUrl    = (string) ($project['voiceover_url'] ?? '');

        $ttsRes = $gemini->generateVoiceoverWav($narrationText, $audioAbs);
        if ($ttsRes['ok']) {
            $audioSource = 'gemini_tts';
            $voiceUrl    = $audioRel;
        } elseif (stripos(PHP_OS_FAMILY, 'Windows') !== false && self::generateWindowsSapiWav($narrationText, $audioAbs)) {
            $audioSource = 'windows_sapi';
            $voiceUrl    = $audioRel;
        } else {
            $audioAbs = '';
        }

        // 3. Render video MP4 (30-45 detik, H.264 + AAC) via Python Pillow + FFmpeg
        $videoRel = 'uploads/gtm_videos/renders/video_' . $id . '_' . $stamp . '.mp4';
        $videoAbs = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $videoRel);
        $jobDir   = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache';
        if (! is_dir($jobDir)) {
            @mkdir($jobDir, 0775, true);
        }
        $jobFile = $jobDir . DIRECTORY_SEPARATOR . 'gtm_vid_job_' . $id . '_' . bin2hex(random_bytes(4)) . '.json';

        $jobPayload = [
            'title'            => $title !== '' ? $title : $topic,
            'topic'            => $topic,
            'persona'          => $persona,
            'jenjang'          => $jenjang,
            'platform'         => $platform,
            'idea_brief'       => $ideaBrief,
            'script_direction' => $scriptDirection,
            'narration_text'   => $narrationText,
            'logo_path'        => self::resolveLogoPath(),
            'audio_path'       => $audioAbs,
            'output_mp4'       => $videoAbs,
            'ffmpeg_bin'       => $ffmpegBin,
            'target_min_sec'   => 30.0,
            'target_max_sec'   => 45.0,
        ];

        file_put_contents($jobFile, json_encode($jobPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $cmd = escapeshellarg($pythonBin) . ' ' . escapeshellarg($script) . ' --job ' . escapeshellarg($jobFile);
            [$exitCode, $stdout, $stderr] = self::runProcess($cmd);

            if ($exitCode !== 0 || ! is_file($videoAbs) || filesize($videoAbs) < 10240) {
                return [
                    'ok'            => false,
                    'video_url'     => null,
                    'voiceover_url' => $voiceUrl !== '' ? $voiceUrl : null,
                    'duration_sec'  => 0.0,
                    'audio_source'  => $audioSource,
                    'error'         => 'Render video MP4 gagal: ' . mb_substr(trim($stderr !== '' ? $stderr : $stdout), 0, 260),
                ];
            }

            $meta     = json_decode(trim($stdout), true);
            $duration = is_array($meta) ? (float) ($meta['duration_sec'] ?? 35.0) : 35.0;

            $now        = date('Y-m-d H:i:s');
            $audioNote  = match ($audioSource) {
                'gemini_tts'   => 'Suara AI Gemini TTS Indonesia',
                'windows_sapi' => 'Suara Windows SAPI TTS',
                default        => 'Audio hening (siap isi dubbing)',
            };
            $editorLog = trim((string) ($project['editor_notes'] ?? ''));
            $autoLine  = "[Auto-Render {$now}] Video MP4 {$duration} detik berhasil dibuat ({$audioNote}).";
            $newNotes  = $editorLog !== '' ? ($autoLine . "\n" . $editorLog) : $autoLine;

            $db = \Config\Database::connect();
            $db->table('gtm_video_projects')->where('id', $id)->update([
                'title'               => mb_substr($title !== '' ? $title : $topic, 0, 200),
                'duration_target'     => '30-45 detik',
                'idea_brief'          => $ideaBrief,
                'script_direction'    => $scriptDirection,
                'narration_text'      => $narrationText,
                'publisher_checklist' => $publisherChecklist,
                'voiceover_url'       => $voiceUrl !== '' ? $voiceUrl : null,
                'video_url'           => $videoRel,
                'editor_notes'        => $newNotes,
                'status'              => 'review_publisher',
                'updated_at'          => $now,
            ]);

            return [
                'ok'            => true,
                'video_url'     => $videoRel,
                'voiceover_url' => $voiceUrl !== '' ? $voiceUrl : null,
                'duration_sec'  => $duration,
                'audio_source'  => $audioSource,
                'error'         => null,
            ];
        } finally {
            @unlink($jobFile);
        }
    }

    private static function resolveLogoPath(): string
    {
        $hf   = AnjanaCms::getSection('header_footer');
        $rel  = ltrim(trim((string) ($hf['brand_logo'] ?? 'assets/anjana-logo.png')), '/');
        $full = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full)) {
            return $full;
        }
        $fallback = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'anjana-logo.png';

        return is_file($fallback) ? $fallback : '';
    }

    private static function resolvePythonBinary(): ?string
    {
        if (! self::isFunctionUsable('proc_open') && ! self::isFunctionUsable('exec')) {
            return null;
        }

        $envPy = trim((string) (getenv('PYTHON_PATH') ?: ($_ENV['PYTHON_PATH'] ?? '')));
        if ($envPy !== '' && is_file($envPy)) {
            return $envPy;
        }

        $candidates = [
            'C:\\Users\\yudha\\AppData\\Local\\Python\\pythoncore-3.14-64\\python.exe',
            'C:\\Users\\yudha\\AppData\\Local\\Microsoft\\WindowsApps\\python.exe',
            'python',
            'python3',
            '/usr/bin/python3',
        ];
        foreach ($candidates as $cand) {
            if ((str_contains($cand, '\\') || str_contains($cand, '/')) && ! is_file($cand)) {
                continue;
            }
            [$code] = self::runProcess(escapeshellarg($cand) . ' -c "import PIL"');
            if ($code === 0) {
                return $cand;
            }
        }

        return null;
    }

    private static function resolveFfmpegBinary(): ?string
    {
        if (! self::isFunctionUsable('proc_open') && ! self::isFunctionUsable('exec')) {
            return null;
        }

        $envFf = trim((string) (getenv('FFMPEG_PATH') ?: ($_ENV['FFMPEG_PATH'] ?? '')));
        if ($envFf !== '' && is_file($envFf)) {
            return $envFf;
        }

        $candidates = [
            'C:\\Program Files\\Stellar Data Recovery\\Libmp4\\ffmpeg.exe',
            'C:\\Users\\yudha\\AppData\\Local\\Programs\\DF space station\\ffmpeg.exe',
            'ffmpeg',
            '/usr/bin/ffmpeg',
            '/usr/local/bin/ffmpeg',
        ];
        foreach ($candidates as $cand) {
            if ((str_contains($cand, '\\') || str_contains($cand, '/')) && ! is_file($cand)) {
                continue;
            }
            [$code, $out] = self::runProcess(escapeshellarg($cand) . ' -version');
            if ($code === 0 && str_contains($out, 'libx264')) {
                return $cand;
            }
        }

        return null;
    }

    private static function generateWindowsSapiWav(string $text, string $targetWav): bool
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/\[[^\]]+\]/', ' ', $text) ?? $text) ?? $text);
        if ($clean === '') {
            return false;
        }
        $dir = dirname($targetWav);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $psText = str_replace("'", "''", $clean);
        $psOut  = str_replace("'", "''", $targetWav);
        $psCmd  = "Add-Type -AssemblyName System.Speech; \$s = New-Object System.Speech.Synthesis.SpeechSynthesizer; \$s.SetOutputToWaveFile('{$psOut}'); \$s.Speak('{$psText}'); \$s.Dispose()";
        [$code] = self::runProcess('powershell -NoProfile -NonInteractive -Command ' . escapeshellarg($psCmd));

        return $code === 0 && is_file($targetWav) && filesize($targetWav) > 1000;
    }

    private static function isFunctionUsable(string $func): bool
    {
        if (! function_exists($func)) {
            return false;
        }

        $rawDisabled = (string) ini_get('disable_functions');
        if ($rawDisabled === '') {
            return true;
        }

        $disabled = array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $rawDisabled)
        );

        return ! in_array(strtolower($func), $disabled, true);
    }

    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private static function runProcess(string $command): array
    {
        if (self::isFunctionUsable('proc_open')) {
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = @proc_open($command, $descriptors, $pipes);
            if (! is_resource($proc)) {
                return [1, '', 'Gagal menjalankan proses sistem.'];
            }
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit = self::isFunctionUsable('proc_close') ? proc_close($proc) : 0;

            return [$exit, $stdout, $stderr];
        }

        if (self::isFunctionUsable('exec')) {
            $lines    = [];
            $exitCode = 1;
            @exec($command . ' 2>&1', $lines, $exitCode);

            return [$exitCode, implode("\n", $lines), ''];
        }

        return [1, '', 'Fungsi eksekusi proses server (proc_open/exec) dinonaktifkan oleh konfigurasi PHP server.'];
    }
}
