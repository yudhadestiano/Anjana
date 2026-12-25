<?php

namespace App\Controllers\Webhook;

use App\Controllers\BaseController;
use App\Controllers\Gtm\Chat as GtmChatController;
use App\Libraries\GtmWhatsappService;

/**
 * Webhook publik resmi Meta WhatsApp Business Cloud API:
 * - GET  /webhook/whatsapp : Verifikasi challenge Meta Developer Console
 * - POST /webhook/whatsapp : Menerima pesan masuk dari sekolah & memicu AI Auto-Reply 24/7
 */
class Whatsapp extends BaseController
{
    public function verify()
    {
        $waService = new GtmWhatsappService();
        $cfg       = $waService->getConfig();

        $mode      = (string) ($this->request->getGet('hub_mode') ?? $this->request->getGet('hub.mode') ?? '');
        $token     = (string) ($this->request->getGet('hub_verify_token') ?? $this->request->getGet('hub.verify_token') ?? '');
        $challenge = (string) ($this->request->getGet('hub_challenge') ?? $this->request->getGet('hub.challenge') ?? '');

        if (
            $mode === 'subscribe'
            && $token !== ''
            && hash_equals((string) $cfg['verify_token'], $token)
        ) {
            return $this->response
                ->setStatusCode(200)
                ->setContentType('text/plain')
                ->setBody($challenge);
        }

        return $this->response
            ->setStatusCode(403)
            ->setContentType('text/plain')
            ->setBody('Forbidden: verify token tidak cocok.');
    }

    public function receive()
    {
        $db        = \Config\Database::connect();
        $waService = new GtmWhatsappService($db);
        $cfg       = $waService->getConfig();

        $rawBody   = (string) $this->request->getBody();
        $signature = $this->request->getHeaderLine('X-Hub-Signature-256');

        if (! GtmWhatsappService::verifyMetaSignature($rawBody, $signature, (string) $cfg['app_secret'])) {
            log_message('warning', '[Webhook\Whatsapp] Signature X-Hub-Signature-256 tidak valid.');

            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'Invalid signature.',
            ]);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'    => false,
                'error' => 'Invalid JSON payload.',
            ]);
        }

        $incomingItems = GtmWhatsappService::extractIncomingMessages($payload);
        $processed     = 0;

        foreach ($incomingItems as $item) {
            $waMsgId = (string) $item['wa_message_id'];
            if ($waMsgId !== '' && $db->tableExists('gtm_wa_messages')) {
                $dup = $db->table('gtm_wa_messages')
                    ->where('wa_message_id', $waMsgId)
                    ->countAllResults();
                if ($dup > 0) {
                    continue;
                }
            }

            $lead = $waService->findOrCreateLeadByPhone($item['from'], $item['name']);
            if (! $lead) {
                continue;
            }

            GtmChatController::handleInboundPipeline($db, $lead, $item['text'], $waMsgId, false);
            $processed++;
        }

        return $this->response->setStatusCode(200)->setJSON([
            'ok'        => true,
            'processed' => $processed,
        ]);
    }
}
