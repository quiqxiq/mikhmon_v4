<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use RouterosAPI;

/**
 * Hotspot pages (hotspot=log).
 */
final class HotspotController extends Controller
{
    public function log(RouterosAPI $api): string
    {
        $raw = $api->comm('/log/print', ['?topics' => 'hotspot,info,debug']);
        $rows = [];
        foreach (array_reverse((array)$raw) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $message = (string)($entry['message'] ?? '');
            if (substr($message, 0, 2) !== '->') {
                continue;
            }
            $parts = explode(':', $message);
            $user = count($parts) > 6
                ? implode(':', array_slice($parts, 1, 6))
                : (string)($parts[1] ?? '');
            $text = count($parts) > 6
                ? implode(' ', array_slice($parts, 7, 4))
                : implode(' ', array_slice($parts, 2, 4));
            $rows[] = [
                'time' => (string)($entry['time'] ?? ''),
                'user' => $user,
                'message' => str_replace('trying to', '', $text),
            ];
        }

        return $this->render('pages.hotspot.log', ['rows' => $rows]);
    }
}
