<?php

namespace Database\Seeders;

class AssetGenerator
{
    public static function ensureCategorySvg(string $slug, string $title, string $bg1, string $bg2, string $emoji): string
    {
        $rel = "/images/categories/{$slug}.svg";
        $full = public_path(ltrim($rel, '/'));
        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0755, true);
        }

        $safeTitle = htmlspecialchars(mb_strimwidth($title, 0, 22, '...'), ENT_XML1);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="320" height="320" viewBox="0 0 320 320">
  <defs>
    <linearGradient id="g_{$slug}" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$bg1}"/>
      <stop offset="100%" stop-color="{$bg2}"/>
    </linearGradient>
  </defs>
  <rect width="320" height="320" rx="24" fill="url(#g_{$slug})"/>
  <circle cx="160" cy="138" r="78" fill="#ffffff" opacity="0.88"/>
  <circle cx="160" cy="138" r="66" fill="{$bg1}" opacity="0.18"/>
  <rect x="118" y="96" width="84" height="84" rx="20" fill="#ffffff" stroke="{$bg2}" stroke-width="3"/>
  <text x="160" y="150" text-anchor="middle" font-family="Segoe UI Emoji, Apple Color Emoji, Arial, sans-serif" font-size="48">{$emoji}</text>
  <rect x="26" y="236" width="268" height="46" rx="23" fill="#ffffff" opacity="0.94"/>
  <text x="160" y="265" text-anchor="middle" font-family="Red Hat Display, Arial, sans-serif" font-size="18" font-weight="700" fill="#1d2b24">{$safeTitle}</text>
</svg>
SVG;
        file_put_contents($full, $svg);

        return $rel;
    }

    public static function ensureBrandSvg(string $slug, string $name, string $bg, string $fg = '#ffffff'): string
    {
        $rel = "/images/brands/{$slug}.svg";
        $full = public_path(ltrim($rel, '/'));
        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0755, true);
        }

        $safeName = htmlspecialchars($name, ENT_XML1);
        $fontSize = strlen($name) > 10 ? 22 : (strlen($name) > 7 ? 26 : 30);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">
  <defs>
    <radialGradient id="b_{$slug}" cx="50%" cy="40%" r="65%">
      <stop offset="0%" stop-color="{$bg}" stop-opacity="0.88"/>
      <stop offset="100%" stop-color="{$bg}"/>
    </radialGradient>
  </defs>
  <circle cx="120" cy="120" r="116" fill="url(#b_{$slug})"/>
  <circle cx="120" cy="120" r="102" fill="none" stroke="{$fg}" stroke-width="3" stroke-opacity="0.28"/>
  <text x="120" y="130" text-anchor="middle" font-family="Red Hat Display, Arial, sans-serif" font-size="{$fontSize}" font-weight="800" fill="{$fg}">{$safeName}</text>
</svg>
SVG;
        file_put_contents($full, $svg);

        return $rel;
    }

    public static function ensureProductSvg(
        string $slug,
        string $brand,
        string $title,
        string $weight,
        string $accent,
        string $packShape = 'box',
        string $emoji = '🛒'
    ): string {
        $rel = "/images/products/{$slug}.svg";
        $full = public_path(ltrim($rel, '/'));
        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0755, true);
        }

        $safeBrand = htmlspecialchars(strtoupper(mb_strimwidth($brand, 0, 16, '')), ENT_XML1);
        $safeTitle = htmlspecialchars(mb_strimwidth($title, 0, 20, '...'), ENT_XML1);
        $safeWeight = htmlspecialchars($weight, ENT_XML1);

        $shapeMarkup = match ($packShape) {
            'bottle' => <<<XML
  <rect x="132" y="34" width="56" height="26" rx="6" fill="#2d3748"/>
  <path d="M118 66 C118 58 202 58 202 66 L216 96 L216 266 C216 276 208 284 198 284 L122 284 C112 284 104 276 104 266 L104 96 Z" fill="{$accent}" stroke="#1a202c" stroke-opacity="0.15" stroke-width="2"/>
  <rect x="114" y="108" width="92" height="128" rx="10" fill="#ffffff" opacity="0.95"/>
XML,
            'pouch' => <<<XML
  <path d="M96 46 L224 46 L236 272 C236 280 228 286 218 286 L102 286 C92 286 84 280 84 272 Z" fill="{$accent}"/>
  <rect x="96" y="46" width="128" height="16" fill="#000000" opacity="0.12"/>
  <rect x="104" y="96" width="112" height="140" rx="12" fill="#ffffff" opacity="0.94"/>
XML,
            'jar' => <<<XML
  <rect x="108" y="46" width="104" height="26" rx="8" fill="#3b2f2f"/>
  <rect x="94" y="70" width="132" height="210" rx="22" fill="{$accent}"/>
  <rect x="104" y="104" width="112" height="124" rx="10" fill="#ffffff" opacity="0.95"/>
XML,
            default => <<<XML
  <rect x="88" y="44" width="144" height="238" rx="14" fill="{$accent}"/>
  <rect x="88" y="44" width="144" height="24" rx="8" fill="#000000" opacity="0.12"/>
  <rect x="100" y="92" width="120" height="144" rx="10" fill="#ffffff" opacity="0.95"/>
XML,
        };

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="320" height="320" viewBox="0 0 320 320">
  <rect width="320" height="320" fill="#ffffff"/>
  <ellipse cx="160" cy="288" rx="76" ry="11" fill="#000000" opacity="0.08"/>
  {$shapeMarkup}
  <rect x="114" y="114" width="92" height="22" rx="6" fill="{$accent}"/>
  <text x="160" y="129" text-anchor="middle" font-family="Red Hat Display, Arial, sans-serif" font-size="11" font-weight="800" fill="#ffffff">{$safeBrand}</text>
  <text x="160" y="176" text-anchor="middle" font-family="Segoe UI Emoji, Apple Color Emoji, Arial, sans-serif" font-size="38">{$emoji}</text>
  <text x="160" y="206" text-anchor="middle" font-family="Red Hat Display, Arial, sans-serif" font-size="11" font-weight="700" fill="#1a202c">{$safeTitle}</text>
  <rect x="128" y="216" width="64" height="18" rx="9" fill="#eaf4df"/>
  <text x="160" y="229" text-anchor="middle" font-family="Red Hat Display, Arial, sans-serif" font-size="10" font-weight="700" fill="#019147">{$safeWeight}</text>
</svg>
SVG;
        file_put_contents($full, $svg);

        return $rel;
    }
}
