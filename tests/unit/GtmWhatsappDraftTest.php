<?php

use App\Libraries\GtmLeadService;
use App\Libraries\GtmProspectService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class GtmWhatsappDraftTest extends CIUnitTestCase
{
    public function testDefaultWhatsappOpeningUsesDynamicSchoolNameFromDb(): void
    {
        $expected = 'Pagi Bu/Pak, menjelang rekap SPP & persiapan PPDB di SMAS Al Azhar, tim TU biasanya paling banyak habis waktu di mana—pengecekan bukti bayar atau sinkronisasi data siswa? Kami di Anjana bantu menyatukan PPDB, tagihan, dan laporan yayasan dalam satu portal (aktif 15 menit). Boleh saya kirimkan ringkasan 1 halaman alurnya dulu?';

        $this->assertSame($expected, GtmLeadService::buildDefaultWhatsappOpening('SMAS Al Azhar'));

        $leadDrafts = GtmLeadService::buildOutreachDrafts([
            'nama_sekolah' => 'SMAS Al Azhar',
            'nama_kontak'  => 'Ibu Sari',
            'persona'      => 'KEUANGAN_ADMIN',
        ]);
        $this->assertSame($expected, $leadDrafts['opening']);

        $prospectDrafts = GtmProspectService::buildOutreachDrafts([
            'nama_sekolah' => 'SMAS Al Azhar',
            'no_wa'        => '081234567890',
            'sudut_pesan'  => 'PPDB',
        ]);
        $this->assertSame($expected, $prospectDrafts['whatsapp']);
        $this->assertNotNull($prospectDrafts['wa_link']);
        $this->assertStringContainsString('https://wa.me/6281234567890?text=', (string) $prospectDrafts['wa_link']);
        $this->assertStringContainsString(rawurlencode('SMAS Al Azhar'), (string) $prospectDrafts['wa_link']);
    }
}
