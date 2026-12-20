<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Layanan bersama untuk unggah bukti transfer/QRIS SPP dari Portal Siswa/Wali
 * serta pembentuk tautan tagihan WhatsApp nol-biaya (`wa.me/`).
 */
class FinanceSppProofService
{
    /**
     * Simpan bukti transfer/QRIS dari siswa/wali dan catat sebagai kuitansi berstatus `pending_verification`.
     *
     * @return array{ok:bool, message:string, penerimaan_id?:int}
     */
    public static function submitTransferProof(
        int $schoolId,
        int $siswaId,
        int $tagihanId,
        float $nominal,
        string $metode,
        ?string $referensi,
        ?string $catatan,
        ?UploadedFile $file,
        int $actorUserId,
        string $actorRole
    ): array {
        $nominal = round($nominal, 2);
        if ($nominal <= 0) {
            return ['ok' => false, 'message' => 'Nominal transfer wajib lebih besar dari Rp 0.'];
        }
        if ($tagihanId <= 0) {
            return ['ok' => false, 'message' => 'Pilih tagihan yang akan dibayar.'];
        }
        if (! in_array($metode, ['transfer', 'qris'], true)) {
            $metode = 'transfer';
        }
        if (! $file || ! $file->isValid()) {
            return ['ok' => false, 'message' => 'Pilih file bukti transfer / screenshot QRIS (JPG, PNG, WEBP, atau PDF maks. 1,5 MB).'];
        }
        if ($file->getSize() > 1536 * 1024) {
            return ['ok' => false, 'message' => 'Ukuran file bukti bayar maksimal 1,5 MB.'];
        }

        $ext      = strtolower((string) $file->getClientExtension());
        $tempPath = $file->getTempName();
        $finfo    = ($tempPath !== '' && is_file($tempPath)) ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $realMime = $finfo ? strtolower((string) finfo_file($finfo, $tempPath)) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedExts  = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($ext, $allowedExts, true) || ! in_array($realMime, $allowedMimes, true)) {
            return ['ok' => false, 'message' => 'Format bukti bayar wajib JPG, PNG, WEBP, atau PDF asli.'];
        }

        $dir = WRITEPATH . 'uploads/' . $schoolId . '/spp_bukti';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return ['ok' => false, 'message' => 'Direktori penyimpanan bukti transfer gagal dibuat.'];
        }

        $newName = 'spp_' . $siswaId . '_' . $file->getRandomName();
        if (! $file->move($dir, $newName)) {
            return ['ok' => false, 'message' => 'Gagal menyimpan berkas bukti transfer.'];
        }

        $billing = new FinanceBillingService();
        $res     = $billing->recordPayment(
            $schoolId,
            $siswaId,
            [$tagihanId],
            $nominal,
            $metode,
            date('Y-m-d'),
            'pending',
            $referensi,
            $catatan ?: ('Bukti diunggah oleh ' . $actorRole),
            null,
            false,
            $actorUserId
        );

        if (empty($res['ok']) || empty($res['penerimaan_id'])) {
            @unlink($dir . '/' . $newName);

            return ['ok' => false, 'message' => (string) ($res['message'] ?? 'Gagal mencatat pengajuan pembayaran.')];
        }

        $db = \Config\Database::connect();
        $db->table('pembayaran_penerimaan')
            ->where('id', (int) $res['penerimaan_id'])
            ->where('school_id', $schoolId)
            ->update([
                'bukti_bayar_path'   => $newName,
                'diunggah_oleh_role' => mb_substr($actorRole, 0, 30),
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

        return [
            'ok'            => true,
            'message'       => 'Bukti pembayaran berhasil diunggah (' . ($res['kode_kuitansi'] ?? '') . '). Menunggu verifikasi Bendahara sekolah.',
            'penerimaan_id' => (int) $res['penerimaan_id'],
        ];
    }

    /**
     * Hasilkan tautan `https://wa.me/...` siap kirim untuk menagih tunggakan SPP tanpa biaya WA API.
     *
     * @param array<string, mixed> $tagihanRow
     * @param array<string, mixed> $profil
     */
    public static function buildWhatsAppTagihanUrl(?string $rawPhone, array $tagihanRow, array $profil): ?string
    {
        $norm = GtmLeadService::normalizePhone($rawPhone);
        if (! GtmLeadService::isMobileWhatsApp($norm)) {
            return null;
        }

        $namaSekolah = trim((string) ($profil['nama_sekolah'] ?? 'Sekolah')) ?: 'Sekolah';
        $namaOrtu    = trim((string) ($tagihanRow['nama_ortu'] ?? ''));
        $sapaan      = $namaOrtu !== '' ? ('Bapak/Ibu ' . $namaOrtu) : 'Bapak/Ibu Wali Murid';
        $namaSiswa   = trim((string) ($tagihanRow['nama_siswa'] ?? 'Siswa'));
        $ket         = trim((string) ($tagihanRow['keterangan'] ?? 'Tagihan Sekolah'));
        $sisa        = max(0.0, (float) ($tagihanRow['nominal_tagihan'] ?? 0) - (float) ($tagihanRow['total_terbayar'] ?? 0));
        $nominalStr  = 'Rp ' . number_format($sisa, 0, ',', '.');
        $jatuhTempo  = ! empty($tagihanRow['jatuh_tempo']) ? (string) $tagihanRow['jatuh_tempo'] : '-';

        $bankLines = '';
        if (! empty($profil['bank_nama']) && ! empty($profil['bank_rekening'])) {
            $bankLines .= "\nTransfer ke: *{$profil['bank_nama']}* No. Rek *{$profil['bank_rekening']}*"
                . (! empty($profil['bank_atas_nama']) ? " a.n. {$profil['bank_atas_nama']}" : '') . '.';
        }
        $slug      = trim((string) ($profil['slug'] ?? 'default'));
        $portalUrl = site_url($slug !== '' && $slug !== 'default' ? ('s/' . $slug . '/login') : 'login');

        $text = "Assalamu'alaikum / Salam Sejahtera {$sapaan},\n"
            . "Informasi dari Keuangan *{$namaSekolah}* terkait tagihan pendidikan Ananda *{$namaSiswa}*:\n\n"
            . "- Tagihan: {$ket}\n"
            . "- Sisa Tagihan: *{$nominalStr}*\n"
            . "- Jatuh Tempo: {$jatuhTempo}{$bankLines}\n\n"
            . "Silakan unggah bukti transfer melalui Portal Sekolah: {$portalUrl}\n"
            . "Terima kasih atas perhatiannya.";

        return 'https://wa.me/' . rawurlencode($norm) . '?text=' . rawurlencode($text);
    }
}
