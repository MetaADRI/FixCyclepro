<?php

namespace App\Services\Provider;

class ProviderAvatarService
{
    private const PALETTE = [
        '#0f766e', '#1d4ed8', '#7c3aed', '#be123c', '#b45309',
        '#15803d', '#0369a1', '#9333ea', '#c2410c', '#047857',
        '#4338ca', '#a21caf', '#0e7490', '#9a3412', '#4d7c0f',
        '#1e40af', '#9d174d', '#6d28d9', '#065f46', '#b91c1c',
    ];

    public function colorFor(int $id): string
    {
        return self::PALETTE[abs($id * 7 + 3) % count(self::PALETTE)];
    }

    public function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
        return mb_strtoupper($first . $last) ?: '?';
    }

    public function avatarDataUri(int $id, string $name): string
    {
        $bg = $this->colorFor($id);
        $initials = $this->initials($name);
        [$r, $g, $b] = $this->hexToRgb($bg);
        $ring = sprintf('#%02x%02x%02x', (int) ($r + (255 - $r) * 0.45), (int) ($g + (255 - $g) * 0.45), (int) ($b + (255 - $b) * 0.45));
        $shape = $id % 3;
        $pattern = $shape === 0
            ? '<circle cx="88" cy="18" r="26" fill="#ffffff" fill-opacity="0.14"/>'
            : ($shape === 1
                ? '<rect x="70" y="0" width="34" height="34" rx="8" fill="#ffffff" fill-opacity="0.14" transform="rotate(18 87 17)"/>'
                : '<polygon points="64,0 100,0 100,32" fill="#ffffff" fill-opacity="0.14"/>');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">'
            . '<rect width="100" height="100" rx="50" fill="' . $bg . '"/>'
            . $pattern
            . '<circle cx="50" cy="50" r="44" fill="none" stroke="' . $ring . '" stroke-width="3" stroke-opacity="0.45"/>'
            . '<text x="50" y="50" dy="0.35em" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif" font-size="36" font-weight="700" fill="#ffffff">'
            . htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</text></svg>';
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
