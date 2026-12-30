<?php

namespace App\Services;

/**
 * Penyaring kata kunci kebijakan (SRS 2.5.2). Hanya MEMBERI PERINGATAN ke Admin;
 * keputusan akhir tetap pada Admin (SRS 2.5.3).
 */
final class PolicyScreen
{
    private const PATTERNS = [
        'joki (tugas, ujian, absensi)' => '/\bjoki\b/iu',
        'mengerjakan tugas atau skripsi pelanggan' => '/\b(kerjakan|mengerjakan|buatkan|bikinkan)\s+(tugas|skripsi|tesis|ujian)/iu',
        'absensi (kemungkinan pemalsuan kehadiran)' => '/\babsen(si)?\b/iu',
        'peretasan' => '/\b(hack|hacking|retas|bobol)\b/iu',
        'pemalsuan dokumen' => '/\b(palsu|pemalsuan)\b/iu',
    ];

    /** @return list<string> */
    public static function flags(string ...$texts): array
    {
        $haystack = implode(' ', $texts);

        return array_values(array_keys(array_filter(self::PATTERNS, fn (string $re) => preg_match($re, $haystack) === 1)));
    }
}
