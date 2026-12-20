<?php

namespace App\Controllers;

class Legal extends BaseController
{
    public function privacy()
    {
        return view('legal/privasi', [
            'title' => 'Kebijakan Privasi & Perlindungan Data Pribadi (UU PDP) — Anjana',
        ]);
    }

    public function terms()
    {
        return view('legal/syarat_ketentuan', [
            'title' => 'Syarat & Ketentuan Layanan SaaS — Anjana',
        ]);
    }
}
