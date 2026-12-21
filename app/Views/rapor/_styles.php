    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 11.5px;
            line-height: 1.38;
        }
        .rapor-toolbar {
            max-width: 794px;
            margin: 16px auto 0;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .rapor-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .rapor-btn-primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }
        .rapor-status-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .pill-final { background: #dcfce7; color: #166534; }
        .pill-draft { background: #fef3c7; color: #92400e; }
        .rapor-date-input {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
        }

        /* Halaman A4 Proporsional (210mm x 297mm) */
        .rapor-page {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto 24px;
            padding: 9mm 12mm 9mm;
            background: #ffffff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
            display: flex;
            flex-direction: column;
            overflow: visible;
        }
        .rapor-page-inner {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .logo-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 310px;
            height: 310px;
            object-fit: contain;
            opacity: 0.08;
            filter: grayscale(15%);
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }
        .draft-corner-tag {
            position: absolute;
            top: 10mm;
            right: 13mm;
            padding: 2px 8px;
            border: 1px solid #d97706;
            border-radius: 4px;
            color: #b45309;
            background: rgba(254, 243, 199, 0.75);
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.6px;
            z-index: 3;
        }

        /* Kop Ringkas */
        .kop-compact {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 9px;
        }
        .kop-logo { width: 46px; height: 46px; object-fit: contain; flex-shrink: 0; }
        .kop-info { flex: 1; }
        .kop-info h1 {
            margin: 0 0 2px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #0f172a;
        }
        .kop-info p { margin: 0; font-size: 10.5px; color: #334155; }

        /* Identitas 2 Kolom */
        .identitas-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 16px;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 11px;
        }
        .identitas-table { width: 100%; border-collapse: collapse; }
        .identitas-table td { padding: 1.5px 4px 1.5px 0; vertical-align: top; }
        .identitas-table td.lbl { width: 92px; color: #334155; }
        .identitas-table td.sep { width: 10px; text-align: center; }
        .identitas-table td.val { font-weight: 700; color: #0f172a; }

        .rapor-main-heading {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 2px 0 8px;
            color: #0f172a;
        }

        /* Tabel border-collapse: separate agar garis vertikal & horizontal selalu tajam di Chrome Print PDF */
        .km-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-top: 1px solid #1e293b;
            border-left: 1px solid #1e293b;
            margin-bottom: 8px;
        }
        .km-table th,
        .km-table td {
            border-right: 1px solid #1e293b;
            border-bottom: 1px solid #1e293b;
            padding: 3.5px 6px;
            vertical-align: top;
        }
        .km-table th {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            font-size: 11px;
        }
        .km-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .km-subhead td {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 11px;
            color: #0f172a;
            padding: 4px 7px;
        }
        .text-center { text-align: center; }
        .nilai-angka {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }
        .nilai-meta-pill {
            display: inline-block;
            margin-top: 2px;
            padding: 1px 5px;
            border-radius: 999px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 8.5px;
            font-weight: 600;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            white-space: nowrap;
        }
        .incomplete-note {
            font-size: 9px;
            color: #b45309;
            margin-top: 1px;
        }
        .capaian-p { margin: 0; font-size: 10.1px; text-align: left; line-height: 1.3; }
        .capaian-up { margin-top: 2px; color: #1e293b; }

        /* Kotak Kokurikuler, Ketidakhadiran, Catatan Wali, Tanggapan Ortu */
        .km-box {
            border: 1px solid #1e293b;
            margin-bottom: 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .km-box-header {
            background: #e2e8f0;
            border-bottom: 1px solid #1e293b;
            padding: 3.5px 8px;
            text-align: center;
            font-weight: 700;
            font-size: 11px;
            color: #0f172a;
        }
        .km-box-body {
            padding: 5px 8px;
            font-size: 10.5px;
            min-height: 36px;
            line-height: 1.32;
        }
        .km-two-col {
            display: grid;
            grid-template-columns: 0.9fr 1.6fr;
            gap: 12px;
            align-items: stretch;
            margin-bottom: 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .absen-table { width: 100%; border-collapse: collapse; }
        .absen-table td {
            padding: 3.5px 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 10.5px;
        }
        .absen-table tr:first-child td { border-top: none; }

        /* Tanda Tangan */
        .sign-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 18px;
            margin-top: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sign-parent { width: 210px; text-align: left; font-size: 11px; }
        .sign-parent-space { height: 62px; }
        .rapor-sign-block { width: 275px; text-align: left; font-size: 11px; }
        .rapor-sign-area { position: relative; height: 70px; margin: 3px 0; display: flex; align-items: center; }
        .rapor-cap-img, .rapor-cap-svg {
            position: absolute;
            left: -24px;
            top: 2px;
            width: 70px;
            height: 70px;
            object-fit: contain;
            opacity: 0.86;
            pointer-events: none;
            transform: rotate(-8deg);
        }
        .rapor-ttd-img {
            position: relative;
            z-index: 2;
            max-width: 175px;
            max-height: 70px;
            margin-left: 22px;
            object-fit: contain;
        }
        .rapor-ttd-digital-box {
            position: relative;
            z-index: 2;
            margin-left: 38px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 9px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: rgba(248, 250, 252, 0.94);
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .rapor-ttd-digital-meta { font-size: 9px; line-height: 1.28; color: #334155; }
        .rapor-ttd-digital-meta strong { display: block; color: #0f172a; font-size: 9.5px; }

        .rapor-page-footer {
            margin-top: auto;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #475569;
        }

        #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader {
            display: none !important;
            visibility: hidden !important;
        }
        @media print {
            @page { size: A4 portrait; margin: 0; }
            html, body {
                width: 210mm;
                background: #ffffff;
                margin: 0;
                padding: 0;
            }
            .no-print, #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader {
                display: none !important;
                visibility: hidden !important;
            }
            .rapor-page {
                width: 210mm;
                min-height: 295mm;
                height: auto;
                overflow: visible;
                margin: 0;
                padding: 9mm 12mm 9mm;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            .rapor-page:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
            .logo-watermark,
            .km-table th,
            .km-subhead td,
            .km-box-header,
            .nilai-meta-pill,
            .rapor-ttd-digital-box,
            .draft-corner-tag {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
