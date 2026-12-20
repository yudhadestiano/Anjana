<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmAccessGuard;
use App\Libraries\GtmGeminiContentService;
use App\Libraries\GtmVideoGeneratorService;

class Video extends BaseController
{
    public const STATUS_LABELS = [
        'ide'              => '1. Content Creator Ide',
        'copywriting'      => '2. Copywriter (Arahan Video)',
        'narasi'           => '3. Narator (Teks -> Audio/Video)',
        'editing'          => '4. Video Editor',
        'review_publisher' => '5. Publisher (Cek Semua Konten)',
        'revisi'           => 'Perlu Revisi',
        'published'        => 'Published',
    ];

    public const PLATFORM_OPTIONS = [
        'Reels / TikTok / Shorts'   => 'Reels / TikTok / Shorts (9:16)',
        'YouTube Explainer (16:9)'  => 'YouTube Explainer (16:9)',
        'LinkedIn Video'            => 'LinkedIn Video (Square / 16:9)',
        'WhatsApp Status / Edukasi' => 'WhatsApp Status / Broadcast',
    ];

    public const DURATION_OPTIONS = [
        '30-45 detik'  => '30-45 detik (Hook Cepat)',
        '45-60 detik'  => '45-60 detik (Standar Short-form)',
        '90-120 detik' => '90-120 detik (Demo Ringkas)',
        '3-5 menit'    => '3-5 menit (Explainer Detail)',
    ];

    public function index()
    {
        $db           = \Config\Database::connect();
        $filterStatus = trim((string) ($this->request->getGet('status') ?? ''));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));
        $isLead       = GtmAccessGuard::isLead();
        $userId       = GtmAccessGuard::userId();

        $builder = $db->table('gtm_video_projects')->orderBy('id', 'DESC');
        if (! $isLead) {
            $builder->where('created_by', $userId);
        }
        if ($filterStatus !== '' && array_key_exists($filterStatus, self::STATUS_LABELS)) {
            $builder->where('status', $filterStatus);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('title', $search)
                ->orLike('topic', $search)
                ->groupEnd();
        }
        $projects = $builder->limit(100)->get()->getResultArray();

        $countBuilder = $db->table('gtm_video_projects')
            ->select('status, COUNT(*) AS total')
            ->groupBy('status');
        if (! $isLead) {
            $countBuilder->where('created_by', $userId);
        }
        $allCounts = $countBuilder->get()->getResultArray();

        $countsByStatus = array_fill_keys(array_keys(self::STATUS_LABELS), 0);
        $totalProjects  = 0;
        foreach ($allCounts as $row) {
            $st = (string) ($row['status'] ?? '');
            $cn = (int) ($row['total'] ?? 0);
            if (array_key_exists($st, $countsByStatus)) {
                $countsByStatus[$st] = $cn;
            }
            $totalProjects += $cn;
        }

        $gemini = new GtmGeminiContentService();

        return view('gtm/video', [
            'title'            => 'Video Marketing GTM — Pipeline 5 Role',
            'activeMenu'       => 'video',
            'projects'         => $projects,
            'totalProjects'    => $totalProjects,
            'countsByStatus'   => $countsByStatus,
            'filterStatus'     => $filterStatus,
            'search'           => $search,
            'isLead'           => $isLead,
            'statusLabels'     => self::STATUS_LABELS,
            'personaOptions'   => GtmGeminiContentService::PERSONA_OPTIONS,
            'jenjangOptions'   => GtmGeminiContentService::JENJANG_OPTIONS,
            'platformOptions'  => self::PLATFORM_OPTIONS,
            'durationOptions'  => self::DURATION_OPTIONS,
            'geminiConfigured' => $gemini->isConfigured(),
            'geminiModel'      => $gemini->getModel(),
            'canAutoRender'    => GtmVideoGeneratorService::isServerRendererAvailable(),
        ]);
    }

    public function store()
    {
        $topic    = trim((string) ($this->request->getPost('topic') ?? ''));
        $title    = trim((string) ($this->request->getPost('title') ?? ''));
        $persona  = strtoupper(trim((string) ($this->request->getPost('target_persona') ?? 'UMUM')));
        $jenjang  = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? 'SEMUA')));
        $platform = trim((string) ($this->request->getPost('platform') ?? 'Reels / TikTok / Shorts'));
        $duration = trim((string) ($this->request->getPost('duration_target') ?? '30-45 detik'));
        $notes    = trim((string) ($this->request->getPost('notes') ?? ''));
        $action   = (string) ($this->request->getPost('generate_ai') ?? '1');
        $renderMp4 = $action === 'render_video';
        $useAi     = $action === '1' || $renderMp4;

        if ($renderMp4) {
            $duration = '30-45 detik';
        }

        if ($topic === '' && $title === '') {
            return redirect()->back()->withInput()->with('error', 'Topik atau judul proyek video wajib diisi.');
        }

        if ($topic === '') {
            $topic = $title;
        }
        $persona  = array_key_exists($persona, GtmGeminiContentService::PERSONA_OPTIONS) ? $persona : 'UMUM';
        $jenjang  = array_key_exists($jenjang, GtmGeminiContentService::JENJANG_OPTIONS) ? $jenjang : 'SEMUA';
        $platform = array_key_exists($platform, self::PLATFORM_OPTIONS) ? $platform : 'Reels / TikTok / Shorts';
        $duration = array_key_exists($duration, self::DURATION_OPTIONS) ? $duration : '45-60 detik';

        $ideaBrief          = $notes !== '' ? "Catatan awal: {$notes}" : '';
        $scriptDirection    = '';
        $narrationText      = '';
        $publisherChecklist = '';
        $status             = 'ide';
        $flashMsg           = 'Proyek video baru berhasil dibuat pada tahap 1 (Content Creator Ide).';

        if ($useAi) {
            $gemini = new GtmGeminiContentService();
            $aiRes  = $gemini->generateVideoPipeline($topic, [
                'persona'  => $persona,
                'jenjang'  => $jenjang,
                'platform' => $platform,
                'duration' => $duration,
                'notes'    => $notes,
            ]);
            if ($title === '') {
                $title = $aiRes['title'];
            }
            $ideaBrief          = $aiRes['idea_brief'];
            $scriptDirection    = $aiRes['script_direction'];
            $narrationText      = $aiRes['narration_text'];
            $publisherChecklist = $aiRes['publisher_checklist'];
            $status             = 'copywriting';

            $flashMsg = $aiRes['source'] === 'gemini'
                ? 'Proyek video dibuat & draf Ide, Script Copywriter, Naskah Narator, serta Checklist Publisher berhasil disusun oleh Gemini AI (' . $aiRes['model'] . ').'
                : 'Proyek video dibuat dengan kerangka standar (' . ($aiRes['error'] ?? 'mode fallback') . ').';
        } elseif ($title === '') {
            $title = $topic;
        }

        $now = date('Y-m-d H:i:s');
        $db  = \Config\Database::connect();
        $db->table('gtm_video_projects')->insert([
            'title'               => mb_substr($title, 0, 200),
            'topic'               => mb_substr($topic, 0, 255),
            'target_persona'      => $persona,
            'jenjang'             => $jenjang,
            'platform'            => $platform,
            'duration_target'     => $duration,
            'status'              => $status,
            'idea_brief'          => $ideaBrief !== '' ? $ideaBrief : null,
            'script_direction'    => $scriptDirection !== '' ? $scriptDirection : null,
            'narration_text'      => $narrationText !== '' ? $narrationText : null,
            'publisher_checklist' => $publisherChecklist !== '' ? $publisherChecklist : null,
            'created_by'          => (int) session()->get('gtm_user_id') ?: null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        $newId = (int) $db->insertID();

        if ($renderMp4) {
            $createdRow = $db->table('gtm_video_projects')->where('id', $newId)->get()->getRowArray();
            if ($createdRow) {
                $renderRes = GtmVideoGeneratorService::generateDirectShortVideo($createdRow);
                if ($renderRes['ok']) {
                    $audioInfo = $renderRes['audio_source'] === 'gemini_tts' ? ' + Suara Narator Gemini AI' : ($renderRes['audio_source'] === 'windows_sapi' ? ' + Suara SAPI' : '');

                    return redirect()->to(site_url('gtm/video/' . $newId))->with(
                        'success',
                        "Video 30-45 detik ({$renderRes['duration_sec']} detik{$audioInfo}) berhasil dibuat dan masuk tahap 5 (QC Publisher)!"
                    );
                }

                return redirect()->to(site_url('gtm/video/' . $newId))->with(
                    'error',
                    $flashMsg . ' Namun auto-render MP4 gagal: ' . ($renderRes['error'] ?? 'Renderer tidak tersedia.')
                );
            }
        }

        return redirect()->to(site_url('gtm/video/' . $newId))->with('success', $flashMsg);
    }

    public function show(int $id)
    {
        $db      = \Config\Database::connect();
        $project = $db->table('gtm_video_projects')->where('id', $id)->get()->getRowArray();
        if (! $project) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Proyek video tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($project['created_by'] ?? 0))) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Anda tidak memiliki akses ke proyek video milik sales lain.');
        }

        $gemini = new GtmGeminiContentService();

        return view('gtm/video_detail', [
            'title'            => 'Workspace Video: ' . (string) $project['title'],
            'activeMenu'       => 'video',
            'project'          => $project,
            'statusLabels'     => self::STATUS_LABELS,
            'personaOptions'   => GtmGeminiContentService::PERSONA_OPTIONS,
            'jenjangOptions'   => GtmGeminiContentService::JENJANG_OPTIONS,
            'platformOptions'  => self::PLATFORM_OPTIONS,
            'durationOptions'  => self::DURATION_OPTIONS,
            'geminiConfigured' => $gemini->isConfigured(),
            'geminiModel'      => $gemini->getModel(),
            'canAutoRender'    => GtmVideoGeneratorService::isServerRendererAvailable(),
        ]);
    }

    public function update(int $id)
    {
        $db      = \Config\Database::connect();
        $project = $db->table('gtm_video_projects')->where('id', $id)->get()->getRowArray();
        if (! $project) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Proyek video tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($project['created_by'] ?? 0))) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Anda tidak memiliki hak mengubah proyek video milik sales lain.');
        }

        $title              = trim((string) ($this->request->getPost('title') ?? $project['title']));
        $topic              = trim((string) ($this->request->getPost('topic') ?? $project['topic']));
        $persona            = strtoupper(trim((string) ($this->request->getPost('target_persona') ?? $project['target_persona'])));
        $jenjang            = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? $project['jenjang'])));
        $platform           = trim((string) ($this->request->getPost('platform') ?? $project['platform']));
        $duration           = trim((string) ($this->request->getPost('duration_target') ?? $project['duration_target']));
        $ideaBrief          = trim((string) ($this->request->getPost('idea_brief') ?? ''));
        $scriptDirection    = trim((string) ($this->request->getPost('script_direction') ?? ''));
        $narrationText      = trim((string) ($this->request->getPost('narration_text') ?? ''));
        $editorNotes        = trim((string) ($this->request->getPost('editor_notes') ?? ''));
        $publisherChecklist = trim((string) ($this->request->getPost('publisher_checklist') ?? ''));
        $publisherNotes     = trim((string) ($this->request->getPost('publisher_notes') ?? ''));

        $quickAction = trim((string) ($this->request->getPost('quick_action') ?? ''));
        $status      = trim((string) ($this->request->getPost('status') ?? $project['status']));
        if ($quickAction !== '' && array_key_exists($quickAction, self::STATUS_LABELS)) {
            $status = $quickAction;
        } elseif (! array_key_exists($status, self::STATUS_LABELS)) {
            $status = (string) $project['status'];
        }

        $voiceoverUrl = $this->sanitizeMediaUrl((string) ($this->request->getPost('voiceover_url') ?? ''));
        $videoUrl     = $this->sanitizeMediaUrl((string) ($this->request->getPost('video_url') ?? ''));
        $publishUrl   = $this->sanitizeMediaUrl((string) ($this->request->getPost('publish_url') ?? ''));

        // Tangani upload opsional file narasi (.mp3/.wav/.m4a/.ogg/.mp4) & file video final (.mp4/.webm/.mov)
        $voiceUpload = $this->handleMediaUpload('voiceover_file', ['mp3', 'wav', 'm4a', 'ogg', 'mp4', 'webm'], 30, 'audio');
        if ($voiceUpload['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $voiceUpload['error']);
        }
        if ($voiceUpload['path'] !== null) {
            $voiceoverUrl = $voiceUpload['path'];
        }

        $videoUpload = $this->handleMediaUpload('video_file', ['mp4', 'webm', 'mov', 'm4v'], 80, 'renders');
        if ($videoUpload['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $videoUpload['error']);
        }
        if ($videoUpload['path'] !== null) {
            $videoUrl = $videoUpload['path'];
        }

        // Validasi minimum saat Publisher meloloskan video ke Published
        if ($status === 'published' && $videoUrl === '' && $publishUrl === '') {
            return redirect()->back()->withInput()->with(
                'error',
                'Sebelum menandai Published, isi Link / File Video Editor atau Link Postingan Live terlebih dahulu.'
            );
        }

        $now         = date('Y-m-d H:i:s');
        $publishedAt = $project['published_at'];
        if ($status === 'published' && empty($publishedAt)) {
            $publishedAt = $now;
        } elseif ($status !== 'published') {
            $publishedAt = null;
        }

        $db->table('gtm_video_projects')->where('id', $id)->update([
            'title'               => mb_substr($title !== '' ? $title : (string) $project['title'], 0, 200),
            'topic'               => mb_substr($topic !== '' ? $topic : (string) $project['topic'], 0, 255),
            'target_persona'      => array_key_exists($persona, GtmGeminiContentService::PERSONA_OPTIONS) ? $persona : 'UMUM',
            'jenjang'             => array_key_exists($jenjang, GtmGeminiContentService::JENJANG_OPTIONS) ? $jenjang : 'SEMUA',
            'platform'            => array_key_exists($platform, self::PLATFORM_OPTIONS) ? $platform : (string) $project['platform'],
            'duration_target'     => array_key_exists($duration, self::DURATION_OPTIONS) ? $duration : (string) $project['duration_target'],
            'status'              => $status,
            'idea_brief'          => $ideaBrief !== '' ? $ideaBrief : null,
            'script_direction'    => $scriptDirection !== '' ? $scriptDirection : null,
            'narration_text'      => $narrationText !== '' ? $narrationText : null,
            'voiceover_url'       => $voiceoverUrl !== '' ? $voiceoverUrl : null,
            'video_url'           => $videoUrl !== '' ? $videoUrl : null,
            'editor_notes'        => $editorNotes !== '' ? $editorNotes : null,
            'publisher_checklist' => $publisherChecklist !== '' ? $publisherChecklist : null,
            'publish_url'         => $publishUrl !== '' ? $publishUrl : null,
            'publisher_notes'     => $publisherNotes !== '' ? $publisherNotes : null,
            'published_at'        => $publishedAt,
            'updated_at'          => $now,
        ]);

        return redirect()->to(site_url('gtm/video/' . $id))->with(
            'success',
            'Workspace video diperbarui (Status: ' . (self::STATUS_LABELS[$status] ?? $status) . ').'
        );
    }

    public function regenerateAi(int $id)
    {
        $db      = \Config\Database::connect();
        $project = $db->table('gtm_video_projects')->where('id', $id)->get()->getRowArray();
        if (! $project) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Proyek video tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($project['created_by'] ?? 0))) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Anda tidak memiliki hak memperbarui proyek video milik sales lain.');
        }

        $gemini = new GtmGeminiContentService();
        $aiRes  = $gemini->generateVideoPipeline((string) $project['topic'], [
            'persona'  => (string) $project['target_persona'],
            'jenjang'  => (string) $project['jenjang'],
            'platform' => (string) $project['platform'],
            'duration' => (string) $project['duration_target'],
        ]);

        $db->table('gtm_video_projects')->where('id', $id)->update([
            'idea_brief'          => $aiRes['idea_brief'],
            'script_direction'    => $aiRes['script_direction'],
            'narration_text'      => $aiRes['narration_text'],
            'publisher_checklist' => $aiRes['publisher_checklist'],
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        $msg = $aiRes['source'] === 'gemini'
            ? 'Ide, Script Copywriter, Naskah Narator, & Checklist Publisher berhasil disusun ulang dengan Gemini AI.'
            : 'Draf diperbarui memakai kerangka standar (' . ($aiRes['error'] ?? 'fallback') . ').';

        return redirect()->to(site_url('gtm/video/' . $id))->with('success', $msg);
    }

    public function renderVideo(int $id)
    {
        $db      = \Config\Database::connect();
        $project = $db->table('gtm_video_projects')->where('id', $id)->get()->getRowArray();
        if (! $project) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Proyek video tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($project['created_by'] ?? 0))) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Anda tidak memiliki hak merender proyek video milik sales lain.');
        }

        $renderRes = GtmVideoGeneratorService::generateDirectShortVideo($project);
        if (! $renderRes['ok']) {
            return redirect()->to(site_url('gtm/video/' . $id))->with('error', $renderRes['error'] ?? 'Gagal merender video.');
        }

        $audioInfo = $renderRes['audio_source'] === 'gemini_tts' ? ' + Suara Narator Gemini AI' : ($renderRes['audio_source'] === 'windows_sapi' ? ' + Suara SAPI' : '');

        return redirect()->to(site_url('gtm/video/' . $id))->with(
            'success',
            "Video MP4 durasi {$renderRes['duration_sec']} detik{$audioInfo} selesai dirender dan siap dicek Publisher!"
        );
    }

    public function delete(int $id)
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to(site_url('gtm/video'))->with('error', 'Hanya GTM Lead yang dapat menghapus proyek video.');
        }

        $db      = \Config\Database::connect();
        $project = $db->table('gtm_video_projects')->where('id', $id)->get()->getRowArray();
        if ($project) {
            $this->removeLocalVideoAsset((string) ($project['voiceover_url'] ?? ''));
            $this->removeLocalVideoAsset((string) ($project['video_url'] ?? ''));
            $db->table('gtm_video_projects')->where('id', $id)->delete();
        }

        return redirect()->to(site_url('gtm/video'))->with('success', 'Proyek video dan berkas medianya dihapus.');
    }

    private function removeLocalVideoAsset(string $relPath): void
    {
        $relPath = ltrim(str_replace('\\', '/', trim($relPath)), '/');
        if ($relPath === '' || str_contains($relPath, '..') || str_contains($relPath, "\0") || ! str_starts_with($relPath, 'uploads/gtm_videos/')) {
            return;
        }

        $baseDir = realpath(rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'gtm_videos');
        $full    = realpath(rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath));
        if ($baseDir !== false && $full !== false && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }

    private function sanitizeMediaUrl(string $raw): string
    {
        $url = trim($raw);
        if ($url === '' || str_contains($url, '..') || str_contains($url, "\0") || str_contains($url, '\\')) {
            return '';
        }
        if (str_starts_with($url, 'uploads/gtm_videos/')) {
            return mb_substr($url, 0, 500);
        }
        if (preg_match('#^https?://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false) {
            return mb_substr($url, 0, 500);
        }

        return '';
    }

    /**
     * @param list<string> $allowedExts
     *
     * @return array{path: string|null, error: string|null}
     */
    private function handleMediaUpload(string $fieldName, array $allowedExts, int $maxMb, string $subDir): array
    {
        $file = $this->request->getFile($fieldName);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }
        if (! $file->isValid()) {
            return ['path' => null, 'error' => 'Upload media gagal (' . $file->getErrorString() . ').'];
        }
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            return ['path' => null, 'error' => "Ukuran file melebihi batas maksimal {$maxMb} MB."];
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, $allowedExts, true)) {
            return ['path' => null, 'error' => 'Format file tidak diizinkan. Gunakan: ' . implode(', ', $allowedExts) . '.'];
        }

        $tempPath = $file->getTempName();
        $finfo    = ($tempPath !== '' && is_file($tempPath)) ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $realMime = $finfo ? strtolower((string) finfo_file($finfo, $tempPath)) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = [
            'audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/wave', 'audio/mp4', 'audio/x-m4a', 'audio/ogg',
            'video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v', 'application/ogg', 'application/octet-stream',
        ];
        if ($realMime !== '' && ! in_array($realMime, $allowedMimes, true) && ! str_starts_with($realMime, 'audio/') && ! str_starts_with($realMime, 'video/')) {
            return ['path' => null, 'error' => 'Tipe MIME file (' . $realMime . ') bukan audio atau video yang valid.'];
        }

        $targetDir = FCPATH . 'uploads/gtm_videos/' . $subDir;
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return ['path' => 'uploads/gtm_videos/' . $subDir . '/' . $newName, 'error' => null];
    }
}
