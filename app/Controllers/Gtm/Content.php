<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmGeminiContentService;
use App\Libraries\GtmLeadService;

class Content extends BaseController
{
    public function index()
    {
        $topic   = trim((string) ($this->request->getGet('topic') ?? 'Kesiapan Operasional & Penagihan Sekolah'));
        $persona = strtoupper(trim((string) ($this->request->getGet('persona') ?? 'UMUM')));
        $jenjang = strtoupper(trim((string) ($this->request->getGet('jenjang') ?? 'SEMUA')));
        $tone    = strtoupper(trim((string) ($this->request->getGet('tone') ?? 'EDUKATIF')));
        $notes   = trim((string) ($this->request->getGet('notes') ?? ''));

        $gemini = new GtmGeminiContentService();
        $base   = GtmLeadService::buildContentPack($topic);
        $pack   = [
            'linkedin'   => $base['linkedin'],
            'newsletter' => $base['newsletter'],
            'checklist'  => $base['checklist'],
            'source'     => 'template',
            'model'      => $gemini->getModel(),
            'error'      => null,
        ];

        return $this->renderContentView($topic, $persona, $jenjang, $tone, $notes, $pack, $gemini);
    }

    public function generate()
    {
        $topic   = trim((string) ($this->request->getPost('topic') ?? 'Kesiapan Operasional & Penagihan Sekolah'));
        $persona = strtoupper(trim((string) ($this->request->getPost('persona') ?? 'UMUM')));
        $jenjang = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? 'SEMUA')));
        $tone    = strtoupper(trim((string) ($this->request->getPost('tone') ?? 'EDUKATIF')));
        $notes   = trim((string) ($this->request->getPost('notes') ?? ''));

        $gemini = new GtmGeminiContentService();
        $pack   = $gemini->generate($topic, [
            'persona' => $persona,
            'jenjang' => $jenjang,
            'tone'    => $tone,
            'notes'   => $notes,
        ]);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => $pack['source'] === 'gemini',
                'pack'  => $pack,
                'csrf'  => csrf_hash(),
            ]);
        }

        return $this->renderContentView($topic, $persona, $jenjang, $tone, $notes, $pack, $gemini);
    }

    /**
     * @param array<string, mixed> $pack
     */
    private function renderContentView(
        string $topic,
        string $persona,
        string $jenjang,
        string $tone,
        string $notes,
        array $pack,
        GtmGeminiContentService $gemini
    ): string {
        return view('gtm/content', [
            'title'            => 'Generator Paket Konten GTM (Gemini AI)',
            'activeMenu'       => 'content',
            'topic'            => $topic !== '' ? $topic : 'Kesiapan Operasional & Penagihan Sekolah',
            'persona'          => array_key_exists($persona, GtmGeminiContentService::PERSONA_OPTIONS) ? $persona : 'UMUM',
            'jenjang'          => array_key_exists($jenjang, GtmGeminiContentService::JENJANG_OPTIONS) ? $jenjang : 'SEMUA',
            'tone'             => array_key_exists($tone, GtmGeminiContentService::TONE_OPTIONS) ? $tone : 'EDUKATIF',
            'notes'            => $notes,
            'pack'             => $pack,
            'geminiConfigured' => $gemini->isConfigured(),
            'geminiModel'      => $gemini->getModel(),
            'personaOptions'   => GtmGeminiContentService::PERSONA_OPTIONS,
            'jenjangOptions'   => GtmGeminiContentService::JENJANG_OPTIONS,
            'toneOptions'      => GtmGeminiContentService::TONE_OPTIONS,
        ]);
    }
}
