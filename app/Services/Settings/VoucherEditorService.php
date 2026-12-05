<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Support\Config;

/**
 * Voucher template editor (settings/vouchereditor.php).
 */
final class VoucherEditorService
{
    /**
     * template key => [save name, file that supplies the editor contents]
     *
     * @var array<string,array{name:string,read:string}>
     */
    private const TEMPLATES = [
        'default' => ['name' => 'template', 'read' => 'template.php'],
        'thermal' => ['name' => 'template-thermal', 'read' => 'template-thermal.php'],
        'small' => ['name' => 'template-small', 'read' => 'template-small.php'],
        'rdefault' => ['name' => 'template', 'read' => 'default.php'],
        'rthermal' => ['name' => 'template-thermal', 'read' => 'default-thermal.php'],
        'rsmall' => ['name' => 'template-small', 'read' => 'default-small.php'],
    ];

    /**
     * Persist the posted editor contents. Returns false when the write failed.
     *
     * @param array<string,mixed> $ctx
     */
    public function save(array $ctx): bool
    {
        $post = isset($ctx['post']) && is_array($ctx['post']) ? $ctx['post'] : [];
        $content = (string)($post['editor'] ?? '');
        $key = $this->templateKey($ctx);
        $path = $this->baseDir() . '/resources/voucher/' . self::TEMPLATES[$key]['name'] . '.php';

        return @file_put_contents($path, $content) !== false;
    }

    /**
     * Data for pages/settings/vouchereditor.blade.php.
     *
     * @param array<string,mixed> $ctx
     * @param bool $saveFailed
     * @return array<string,mixed>
     */
    public function pageData(array $ctx, bool $saveFailed = false): array
    {
        $key = $this->templateKey($ctx);
        $readFile = $this->baseDir() . '/resources/voucher/' . self::TEMPLATES[$key]['read'];
        $variablesFile = $this->baseDir() . '/resources/voucher/variable.php';
        $session = isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '';

        return [
            'session' => $session,
            'session_json' => (string)json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            'template_key' => $key,
            'template_label' => ucfirst($key),
            'editor_content' => is_file($readFile) ? (string)@file_get_contents($readFile) : '',
            'variables_content' => is_file($variablesFile) ? (string)@file_get_contents($variablesFile) : '',
            'preview_url' => $this->previewUrl($key, $session, false),
            'preview_qr_url' => $this->previewUrl($key, $session, true),
            'template_options' => $this->options(['default', 'thermal', 'small']),
            'reset_options' => $this->options(['rdefault', 'rthermal', 'rsmall']),
            'save_error' => $saveFailed ? 'Gagal menyimpan template. Periksa izin tulis folder resources/voucher/.' : '',
        ];
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function templateKey(array $ctx): string
    {
        $query = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : [];
        $template = isset($query['template']) && is_scalar($query['template'])
            ? (string)$query['template']
            : (isset($_GET['template']) && is_scalar($_GET['template']) ? (string)$_GET['template'] : 'default');

        return array_key_exists($template, self::TEMPLATES) ? $template : 'default';
    }

    /**
     * @param array<int,string> $keys
     * @return array<int,array{value:string,label:string}>
     */
    private function options(array $keys): array
    {
        $options = [];
        foreach ($keys as $key) {
            $label = $key !== '' && $key[0] === 'r' ? substr($key, 1) : $key;
            $options[] = [
                'value' => './admin.php?id=editor&template=' . $key,
                'label' => ucfirst($label),
            ];
        }

        return $options;
    }

    private function previewUrl(string $key, string $session, bool $qr): string
    {
        $query = 'usermode=up&qr=' . ($qr ? 'yes' : 'no') . '&session=' . rawurlencode($session);
        if ($key === 'thermal' || $key === 'rthermal') {
            $query .= '&user=m';
        } elseif ($key === 'small' || $key === 'rsmall') {
            $query .= '&small=yes';
        }

        return "javascript:window.open('./voucher/vpreview.php?" . $query . "','_blank','width=310,height=310')";
    }

    private function baseDir(): string
    {
        return Config::baseDir();
    }
}
