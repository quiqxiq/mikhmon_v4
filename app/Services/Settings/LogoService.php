<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Support\Config;

/**
 * Logo upload/list/remove behind settings/uplogo.php.
 */
final class LogoService
{
    private const MAX_SIZE = 2000000;

    /**
     * Data for pages/settings/uplogo.blade.php.
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function pageData(array $ctx): array
    {
        return $this->baseData($ctx);
    }

    /**
     * Handle the logo upload POST (legacy re-renders the page with an alert).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function upload(array $ctx): array
    {
        $data = $this->baseData($ctx);
        $session = (string)$data['session'];
        $indo = (string)$data['currency'] !== '';
        $file = isset($_FILES['UploadLogo']) && is_array($_FILES['UploadLogo']) ? $_FILES['UploadLogo'] : null;

        if ($file === null || !isset($file['tmp_name'], $file['name'])) {
            $data['notice'] = $this->notice('danger', $indo, $session, '');

            return $data;
        }

        $name = (string)$file['name'];
        $tmpName = (string)$file['tmp_name'];
        $size = (int)($file['size'] ?? 0);
        $isImage = $tmpName !== '' && @getimagesize($tmpName) !== false;
        $validName = basename($name) === 'logo-' . $session . '.png';

        if (!$isImage || $size > self::MAX_SIZE || !$validName) {
            $data['notice'] = $this->notice('danger', $indo, $session, '');

            return $data;
        }

        $target = Config::baseDir() . '/public/img/' . basename($name);
        if (@move_uploaded_file($tmpName, $target)) {
            $data['notice'] = [
                'type' => 'success',
                'text' => $indo
                    ? 'Success! File ' . basename($name) . ' telah diupload.'
                    : 'Success! The File ' . basename($name) . ' has been uploaded.',
            ];
        } else {
            $data['notice'] = $this->notice('danger', $indo, $session, 'move');
        }
        $data['logos'] = $this->logos();

        return $data;
    }

    /**
     * Handle the remove-logo request (registered in routes/admin.php today).
     *
     * @param array<string,mixed> $ctx
     */
    public function remove(array $ctx): string
    {
        $session = isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '';
        $logo = isset($ctx['logo']) && is_scalar($ctx['logo']) ? basename((string)$ctx['logo']) : '';
        if ($logo !== '' && strpos($logo, 'logo-') === 0) {
            $path = Config::baseDir() . '/public/img/' . $logo;
            if (is_file($path)) {
                @unlink($path);
            }
        }

        return "<script>window.location='./admin.php?id=uplogo&session=" . rawurlencode($session) . "'</script>";
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function baseData(array $ctx): array
    {
        return [
            'session' => isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '',
            'currency' => isset($ctx['currency']) && is_scalar($ctx['currency']) ? (string)$ctx['currency'] : '',
            'notice' => null,
            'logos' => $this->logos(),
        ];
    }

    /**
     * @return array<int,string>
     */
    private function logos(): array
    {
        $dir = Config::baseDir() . '/public/img';
        if (!is_dir($dir)) {
            return [];
        }
        $entries = @scandir($dir);
        if (!is_array($entries)) {
            return [];
        }
        $logos = [];
        foreach ($entries as $file) {
            $file = (string)$file;
            if ($file === '.' || $file === '..' || strpos($file, 'logo-') !== 0) {
                continue;
            }
            $extension = strtolower((string)pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($extension, ['html', 'php', 'jpg', 'bak'], true)) {
                continue;
            }
            if (!is_file($dir . '/' . $file)) {
                continue;
            }
            $logos[] = $file;
        }

        return $logos;
    }

    /**
     * @return array{type:string,text:string}
     */
    private function notice(string $type, bool $indo, string $session, string $kind): array
    {
        if ($kind === 'move') {
            $text = $indo
                ? 'Terjadi masalah ketika upload file. Nama file harus logo-' . $session . '.png'
                : 'There was an error uploading your file. File name must be  logo-' . $session . '.png';
        } else {
            $text = $indo
                ? 'File tidak diupload. Nama file harus logo-' . $session . '.png'
                : 'File was not uploaded. File name must be  logo-' . $session . '.png';
        }

        return ['type' => $type, 'text' => $text];
    }
}
