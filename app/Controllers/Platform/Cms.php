<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\AnjanaCms;
use App\Libraries\PlatformAuditLogger;
use CodeIgniter\Exceptions\PageNotFoundException;

class Cms extends BaseController
{
    private const UPLOAD_SUBDIR = 'assets/anjana_uploads';
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function edit(string $sectionKey)
    {
        $schema = AnjanaCms::getSchema($sectionKey);
        if (! $schema) {
            throw PageNotFoundException::forPageNotFound('Section CMS tidak ditemukan.');
        }

        $sectionData = AnjanaCms::getSection($sectionKey, true);
        $itemGroups  = [];
        foreach ($schema['item_groups'] as $groupKey => $groupMeta) {
            $itemGroups[$groupKey] = [
                'meta'  => $groupMeta,
                'items' => AnjanaCms::getAllItemsForGroup($groupKey),
            ];
        }

        return view('platform/cms/section', [
            'title'       => $schema['page_title'],
            'activeMenu'  => 'cms_' . $sectionKey,
            'sectionKey'  => $sectionKey,
            'schema'      => $schema,
            'sectionData' => $sectionData,
            'itemGroups'  => $itemGroups,
        ]);
    }

    public function updateSection(string $sectionKey)
    {
        $schema = AnjanaCms::getSchema($sectionKey);
        if (! $schema) {
            throw PageNotFoundException::forPageNotFound('Section CMS tidak ditemukan.');
        }

        $current    = AnjanaCms::getSection($sectionKey, true);
        $resetField = trim((string) ($this->request->getPost('reset_image_field') ?? ''));
        $content    = [];

        foreach ($schema['fields'] as $fieldKey => $meta) {
            if ($meta['type'] === 'image' || $meta['type'] === 'image_png') {
                $pngOnly = ($meta['type'] === 'image_png');
                if ($resetField === $fieldKey) {
                    $this->removeCustomUpload($current[$fieldKey] ?? null);
                    $content[$fieldKey] = (string) $meta['default'];
                    continue;
                }

                $upload = $this->handleImageUpload('upload_' . $fieldKey, $pngOnly);
                if (! $upload['ok']) {
                    return redirect()->back()->withInput()->with('error', $upload['message']);
                }
                if ($upload['path'] !== null) {
                    $this->removeCustomUpload($current[$fieldKey] ?? null);
                    $content[$fieldKey] = $upload['path'];
                } else {
                    $textPath = trim((string) ($this->request->getPost($fieldKey) ?? ''));
                    if ($textPath !== '' && (str_contains($textPath, '..') || str_contains($textPath, '\\') || (preg_match('/^[a-z0-9]+:\/\//i', $textPath) === 1 && ! preg_match('/^https?:\/\//i', $textPath)))) {
                        return redirect()->back()->withInput()->with('error', 'Path "' . $meta['label'] . '" mengandung pola tidak aman.');
                    }
                    if ($pngOnly && $textPath !== '') {
                        $cleanPath = (string) strtok($textPath, '?');
                        if (! str_ends_with(strtolower($cleanPath), '.png')) {
                            return redirect()->back()->withInput()->with('error', 'Path "' . $meta['label'] . '" wajib berekstensi .png.');
                        }
                    }
                    $content[$fieldKey] = $textPath !== '' ? $textPath : (string) ($current[$fieldKey] ?? $meta['default']);
                }
            } elseif ($meta['type'] === 'color') {
                $val = strtolower(trim((string) ($this->request->getPost($fieldKey) ?? '')));
                if ($val === '') {
                    $val = (string) $meta['default'];
                }
                if (! preg_match('/^#[0-9a-f]{6}$/', $val)) {
                    return redirect()->back()->withInput()->with('error', 'Format warna hex pada "' . $meta['label'] . '" harus #RRGGBB (contoh: #fe551f).');
                }
                $content[$fieldKey] = $val;
            } else {
                $val = trim((string) ($this->request->getPost($fieldKey) ?? ''));
                if ($meta['type'] === 'email' && $val !== '' && ! filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    return redirect()->back()->withInput()->with('error', 'Format email pada "' . $meta['label'] . '" tidak valid.');
                }
                if ($fieldKey === 'ga_measurement_id') {
                    $normalizedTag = AnjanaCms::normalizeGoogleTagId($val);
                    if ($val !== '' && $normalizedTag === '') {
                        return redirect()->back()->withInput()->with('error', 'Format Google Analytics / Tag ID tidak valid (contoh: GTM-M5WPM9JV atau G-ABC123XYZ9).');
                    }
                    $val = $normalizedTag;
                }
                $content[$fieldKey] = $val;
            }
        }

        $isVisible = ! empty($schema['can_hide'])
            ? ($this->request->getPost('is_visible') === '1' ? 1 : 0)
            : 1;

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $row = $db->table('cms_sections')->where('section_key', $sectionKey)->get()->getRowArray();

        $payload = [
            'section_title' => $schema['menu_label'],
            'content_json'  => json_encode($content, JSON_UNESCAPED_UNICODE),
            'is_visible'    => $isVisible,
            'updated_by'    => (int) session()->get('platform_user_id'),
            'updated_at'    => $now,
        ];

        if ($row) {
            $db->table('cms_sections')->where('id', (int) $row['id'])->update($payload);
        } else {
            $payload['section_key'] = $sectionKey;
            $db->table('cms_sections')->insert($payload);
        }

        AnjanaCms::clearCache();

        PlatformAuditLogger::record(
            'cms_section_updated',
            'cms_section',
            $row ? (int) $row['id'] : null,
            'Memperbarui section CMS "' . $schema['menu_label'] . '" (' . $sectionKey . ').',
            ['section_key' => $sectionKey, 'is_visible' => $isVisible],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/cms/' . $sectionKey))
            ->with('success', 'Konten section "' . $schema['menu_label'] . '" berhasil disimpan & langsung tayang di homepage.');
    }

    public function storeItem(string $sectionKey)
    {
        $schema = AnjanaCms::getSchema($sectionKey);
        if (! $schema) {
            throw PageNotFoundException::forPageNotFound();
        }

        $groupKey = trim((string) $this->request->getPost('group_key'));
        if (! isset($schema['item_groups'][$groupKey])) {
            return redirect()->back()->with('error', 'Grup item tidak valid untuk section ini.');
        }

        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Judul/teks item wajib diisi.');
        }

        $now = date('Y-m-d H:i:s');
        $dbInsert = \Config\Database::connect();
        $dbInsert->table('cms_items')->insert([
            'section_key' => $groupKey,
            'title'       => mb_substr($title, 0, 150),
            'subtitle'    => $this->nullableTrim('subtitle', 120),
            'description' => $this->nullableTrim('description', 2000),
            'icon_class'  => $this->nullableTrim('icon_class', 80),
            'link_label'  => $this->nullableTrim('link_label', 80),
            'link_url'    => $this->nullableTrim('link_url', 200),
            'sort_order'  => max(0, (int) ($this->request->getPost('sort_order') ?? 1)),
            'is_active'   => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        AnjanaCms::clearCache();

        PlatformAuditLogger::record(
            'cms_item_created',
            'cms_item',
            (int) $dbInsert->insertID(),
            'Menambahkan item CMS "' . mb_substr($title, 0, 100) . '" pada grup ' . $groupKey . '.',
            ['section_key' => $sectionKey, 'group_key' => $groupKey],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/cms/' . $sectionKey))
            ->with('success', 'Item baru pada "' . $schema['item_groups'][$groupKey]['label'] . '" berhasil ditambahkan.');
    }

    public function updateItem(string $sectionKey, int $itemId)
    {
        $schema = AnjanaCms::getSchema($sectionKey);
        if (! $schema) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db   = \Config\Database::connect();
        $item = $db->table('cms_items')->where('id', $itemId)->get()->getRowArray();
        if (! $item || ! isset($schema['item_groups'][$item['section_key']])) {
            return redirect()->back()->with('error', 'Item CMS tidak ditemukan pada section ini.');
        }

        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Judul/teks item wajib diisi.');
        }

        $db->table('cms_items')->where('id', $itemId)->update([
            'title'       => mb_substr($title, 0, 150),
            'subtitle'    => $this->nullableTrim('subtitle', 120),
            'description' => $this->nullableTrim('description', 2000),
            'icon_class'  => $this->nullableTrim('icon_class', 80),
            'link_label'  => $this->nullableTrim('link_label', 80),
            'link_url'    => $this->nullableTrim('link_url', 200),
            'sort_order'  => max(0, (int) ($this->request->getPost('sort_order') ?? 1)),
            'is_active'   => $this->request->getPost('is_active') === '1' ? 1 : 0,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        AnjanaCms::clearCache();

        PlatformAuditLogger::record(
            'cms_item_updated',
            'cms_item',
            $itemId,
            'Memperbarui item CMS "' . mb_substr($title, 0, 100) . '".',
            ['section_key' => $sectionKey],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/cms/' . $sectionKey))
            ->with('success', 'Item berhasil diperbarui.');
    }

    public function deleteItem(string $sectionKey, int $itemId)
    {
        $schema = AnjanaCms::getSchema($sectionKey);
        if (! $schema) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db   = \Config\Database::connect();
        $item = $db->table('cms_items')->where('id', $itemId)->get()->getRowArray();
        if (! $item || ! isset($schema['item_groups'][$item['section_key']])) {
            return redirect()->back()->with('error', 'Item CMS tidak ditemukan.');
        }

        $db->table('cms_items')->where('id', $itemId)->delete();
        AnjanaCms::clearCache();

        PlatformAuditLogger::record(
            'cms_item_deleted',
            'cms_item',
            $itemId,
            'Menghapus item CMS "' . mb_substr((string) ($item['title'] ?? ''), 0, 100) . '".',
            ['section_key' => $sectionKey, 'group_key' => $item['section_key']],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/cms/' . $sectionKey))
            ->with('success', 'Item berhasil dihapus.');
    }

    private function nullableTrim(string $field, int $maxLen): ?string
    {
        $val = trim((string) ($this->request->getPost($field) ?? ''));

        return $val !== '' ? mb_substr($val, 0, $maxLen) : null;
    }

    /**
     * @return array{ok: bool, path: ?string, message: string}
     */
    private function handleImageUpload(string $inputName, bool $pngOnly = false): array
    {
        $file = $this->request->getFile($inputName);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'message' => ''];
        }

        if (! $file->isValid()) {
            return ['ok' => false, 'path' => null, 'message' => 'Gagal mengunggah gambar: ' . $file->getErrorString()];
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            return ['ok' => false, 'path' => null, 'message' => 'Ukuran gambar maksimal 2 MB.'];
        }

        $ext      = strtolower((string) $file->getClientExtension());
        $mime     = strtolower((string) $file->getMimeType());
        $tempPath = $file->getTempName();
        $finfo    = $tempPath !== '' && is_file($tempPath) ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $realMime = $finfo ? strtolower((string) finfo_file($finfo, $tempPath)) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if ($pngOnly) {
            if ($ext !== 'png' || $mime !== 'image/png') {
                return ['ok' => false, 'path' => null, 'message' => 'Logo Anjana wajib berformat PNG (.png) asli.'];
            }

            $header = ($tempPath !== '' && is_file($tempPath)) ? @file_get_contents($tempPath, false, null, 0, 8) : false;
            if ($realMime !== 'image/png' || $header !== "\x89PNG\r\n\x1a\n") {
                return ['ok' => false, 'path' => null, 'message' => 'Konten file yang diunggah bukan gambar PNG yang valid.'];
            }
        } else {
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
                || ! in_array($mime, self::ALLOWED_MIMES, true)
                || ! in_array($realMime, self::ALLOWED_MIMES, true)
                || ($tempPath !== '' && @getimagesize($tempPath) === false)
            ) {
                return ['ok' => false, 'path' => null, 'message' => 'Format gambar wajib JPG, PNG, atau WEBP asli yang valid.'];
            }
        }

        $targetDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::UPLOAD_SUBDIR);
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = ($pngOnly ? 'logo_' : '') . $file->getRandomName();
        $file->move($targetDir, $newName);

        return ['ok' => true, 'path' => self::UPLOAD_SUBDIR . '/' . $newName, 'message' => ''];
    }

    private function removeCustomUpload(?string $path): void
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0") || ! str_starts_with($path, self::UPLOAD_SUBDIR . '/')) {
            return;
        }

        $baseDir = realpath(rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::UPLOAD_SUBDIR));
        $full    = realpath(rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));

        if ($baseDir !== false && $full !== false && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }
}
