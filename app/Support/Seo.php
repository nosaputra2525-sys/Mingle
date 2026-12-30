<?php

namespace App\Support;

use App\Models\Media;
use App\Models\SiteSetting;

class Seo
{
    /** Tag JSON-LD yang aman disisipkan mentah: karakter <, >, &, ' dan " di-escape oleh json_encode. */
    public static function jsonLd(array $data): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PARTIAL_OUTPUT_ON_ERROR;

        return '<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org'] + $data, $flags).'</script>';
    }

    /** Gambar bawaan untuk pratinjau tautan (logo situs) bila halaman tidak punya gambar sendiri. */
    public static function defaultImage(): ?string
    {
        foreach (['logo_media_id', 'logo_dark_media_id'] as $key) {
            $id = SiteSetting::get($key);
            if ($id && ($media = Media::find($id))) {
                return $media->url;
            }
        }

        return null;
    }

    public static function organization(): array
    {
        $logo = self::defaultImage();

        return array_filter([
            '@type' => 'Organization',
            'name' => SiteSetting::get('site_name', 'HMSI UKRI'),
            'alternateName' => SiteSetting::get('site_tagline'),
            'url' => url('/'),
            'logo' => $logo,
            'sameAs' => array_values(Socials::links()) ?: null,
        ]);
    }
}
