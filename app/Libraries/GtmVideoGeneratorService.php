<?php

namespace App\Libraries;

/**
 * Orkestrator pembuatan video marketing 30-45 detik MP4 lengkap dengan suara narasi Indonesia.
 */
class GtmVideoGeneratorService
{
    private static ?string $cachedPython = null;
    private static bool $pythonChecked   = false;
    private static ?string $cachedFfmpeg = null;
    private static bool $ffmpegChecked   = false;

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
                'ok'            => false,
                'video_url'     => null,
                'voiceover_url' => null,
                'duration_sec'  => 0.0,
                'audio_source'  => 'none',
                'error'         => 'Renderer server (Python + FFmpeg) belum tersedia di environment ini.',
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
        $stamp        = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
        $audioRel     = 'uploads/gtm_videos/audio/narasi_' . $id . '_' . $stamp . '.wav';
        $audioAbs     = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $audioRel);
        $audioCreated = false;
        $audioSource  = 'silent';
        $voiceUrl     = (string) ($project['voiceover_url'] ?? '');

        $ttsRes = $gemini->generateVoiceoverWav($narrationText, $audioAbs);
        if ($ttsRes['ok']) {
            $audioSource  = 'gemini_tts';
            $voiceUrl     = $audioRel;
            $audioCreated = true;
        } elseif (stripos(PHP_OS_FAMILY, 'Windows') !== false && self::generateWindowsSapiWav($narrationText, $audioAbs)) {
            $audioSource  = 'windows_sapi';
            $voiceUrl     = $audioRel;
            $audioCreated = true;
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
            [$exitCode, $stdout, $stderr] = self::runProcess($cmd, 90);

            if ($exitCode !== 0 || ! is_file($videoAbs) || filesize($videoAbs) < 10240) {
                // Bersihkan file parsial agar tidak menumpuk di disk saat render gagal
                if (is_file($videoAbs)) {
                    @unlink($videoAbs);
                }
                if ($audioCreated && $audioAbs !== '' && is_file($audioAbs)) {
                    @unlink($audioAbs);
                }

                return [
                    'ok'            => false,
                    'video_url'     => null,
                    'voiceover_url' => (string) ($project['voiceover_url'] ?? '') ?: null,
                    'duration_sec'  => 0.0,
                    'audio_source'  => $audioSource,
                    'error'         => 'Render video MP4 gagal: ' . mb_substr(trim($stderr !== '' ? $stderr : $stdout), 0, 260),
                ];
            }

            $meta     = json_decode(trim($stdout), true);
            $duration = is_array($meta) ? (float) ($meta['duration_sec'] ?? 35.0) : 35.0;

            $now       = date('Y-m-d H:i:s');
            $audioNote = match ($audioSource) {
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
        if (self::$pythonChecked) {
            return self::$cachedPython;
        }
        self::$pythonChecked = true;

        if (! self::isFunctionUsable('proc_open') && ! self::isFunctionUsable('exec')) {
            return null;
        }

        $envPy = trim((string) (getenv('PYTHON_PATH') ?: ($_ENV['PYTHON_PATH'] ?? '')));
        if ($envPy !== '' && is_file($envPy)) {
            self::$cachedPython = $envPy;

            return $envPy;
        }

        $cache     = \Config\Services::cache();
        $cachedVal = $cache->get('gtm_video_python_bin');
        if ($cachedVal === 'NONE') {
            return null;
        }
        if (is_string($cachedVal) && $cachedVal !== '') {
            self::$cachedPython = $cachedVal;

            return $cachedVal;
        }

        $candidates = [
            'python3',
            'python',
            '/usr/bin/python3',
            '/usr/local/bin/python3',
        ];
        foreach ($candidates as $cand) {
            if ((str_contains($cand, '\\') || str_contains($cand, '/')) && ! is_file($cand)) {
                continue;
            }
            [$code] = self::runProcess(escapeshellarg($cand) . ' -c "import PIL"', 10);
            if ($code === 0) {
                self::$cachedPython = $cand;
                $cache->save('gtm_video_python_bin', $cand, 300);

                return $cand;
            }
        }

        $cache->save('gtm_video_python_bin', 'NONE', 300);

        return null;
    }

    private static function resolveFfmpegBinary(): ?string
    {
        if (self::$ffmpegChecked) {
            return self::$cachedFfmpeg;
        }
        self::$ffmpegChecked = true;

        if (! self::isFunctionUsable('proc_open') && ! self::isFunctionUsable('exec')) {
            return null;
        }

        $envFf = trim((string) (getenv('FFMPEG_PATH') ?: ($_ENV['FFMPEG_PATH'] ?? '')));
        if ($envFf !== '' && is_file($envFf)) {
            self::$cachedFfmpeg = $envFf;

            return $envFf;
        }

        $cache     = \Config\Services::cache();
        $cachedVal = $cache->get('gtm_video_ffmpeg_bin');
        if ($cachedVal === 'NONE') {
            return null;
        }
        if (is_string($cachedVal) && $cachedVal !== '') {
            self::$cachedFfmpeg = $cachedVal;

            return $cachedVal;
        }

        $candidates = [
            'ffmpeg',
            '/usr/bin/ffmpeg',
            '/usr/local/bin/ffmpeg',
        ];
        foreach ($candidates as $cand) {
            if ((str_contains($cand, '\\') || str_contains($cand, '/')) && ! is_file($cand)) {
                continue;
            }
            [$code, $out] = self::runProcess(escapeshellarg($cand) . ' -version', 10);
            if ($code === 0 && str_contains($out, 'libx264')) {
                self::$cachedFfmpeg = $cand;
                $cache->save('gtm_video_ffmpeg_bin', $cand, 300);

                return $cand;
            }
        }

        $cache->save('gtm_video_ffmpeg_bin', 'NONE', 300);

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

        // Gunakan -EncodedCommand (UTF-16LE base64) untuk mencegah broken quotes / command injection.
        $utf16   = function_exists('mb_convert_encoding')
            ? mb_convert_encoding($psCmd, 'UTF-16LE', 'UTF-8')
            : iconv('UTF-8', 'UTF-16LE//IGNORE', $psCmd);
        $encoded = base64_encode((string) $utf16);
        [$code]  = self::runProcess('powershell -NoProfile -NonInteractive -EncodedCommand ' . $encoded, 45);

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
     * Eksekusi proses dengan membaca stdout + stderr secara non-blocking dan batas timeout
     * agar output progress FFmpeg tidak menyebabkan pipe deadlock atau proses zombie.
     *
     * @return array{0: int, 1: string, 2: string}
     */
    private static function runProcess(string $command, int $timeoutSeconds = 60): array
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
            @fclose($pipes[0]);
            @stream_set_blocking($pipes[1], false);
            @stream_set_blocking($pipes[2], false);

            $stdout   = '';
            $stderr   = '';
            $deadline = microtime(true) + max(5, $timeoutSeconds);
            $timedOut = false;

            while (true) {
                $read = [];
                if (is_resource($pipes[1]) && ! feof($pipes[1])) {
                    $read[] = $pipes[1];
                }
                if (is_resource($pipes[2]) && ! feof($pipes[2])) {
                    $read[] = $pipes[2];
                }
                if ($read === []) {
                    break;
                }

                $remaining = $deadline - microtime(true);
                if ($remaining <= 0) {
                    $timedOut = true;
                    break;
                }

                $write  = null;
                $except = null;
                $sec    = (int) floor(min(1.0, $remaining));
                $usec   = (int) (($remaining - floor($remaining)) * 1_000_000);
                if ($sec >= 1) {
                    $usec = 0;
                }
                $ready = @stream_select($read, $write, $except, $sec, $usec);
                if ($ready === false) {
                    break;
                }
                foreach ($read as $pipe) {
                    $chunk = (string) @fread($pipe, 8192);
                    if ($pipe === $pipes[1]) {
                        $stdout .= $chunk;
                    } else {
                        $stderr .= $chunk;
                    }
                }

                $status = @proc_get_status($proc);
                if (is_array($status) && empty($status['running']) && feof($pipes[1]) && feof($pipes[2])) {
                    break;
                }
            }

            if ($timedOut) {
                if (self::isFunctionUsable('proc_terminate')) {
                    @proc_terminate($proc);
                }
                @fclose($pipes[1]);
                @fclose($pipes[2]);
                if (self::isFunctionUsable('proc_close')) {
                    @proc_close($proc);
                }

                return [124, $stdout, trim($stderr . "\nProses dibatalkan karena melebihi batas waktu ({$timeoutSeconds} detik).")];
            }

            @fclose($pipes[1]);
            @fclose($pipes[2]);
            $exit = self::isFunctionUsable('proc_close') ? (int) @proc_close($proc) : 0;

            return [$exit, $stdout, $stderr];
        }

        if (self::isFunctionUsable('exec')) {
            $lines    = [];
            $exitCode = 1;
            @exec($command . ' 2>&1', $lines, $exitCode);

            return [$exitCode, implode("\n", $lines), ''];
        }

        return [1, '', 'Fungsi eksekusi proses dinonaktifkan pada PHP.'];
    }
}
