<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan bisnis (SRS bagian 5). Pesannya aman ditampilkan ke pengguna. */
class BusinessRuleException extends RuntimeException
{
    public ?int $retryAfter = null;

    /** Default untuk request web: kembali ke halaman asal dengan pesan. Controller boleh menangkap sendiri. */
    public function render(\Illuminate\Http\Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->withInput()->withErrors(['business' => $this->getMessage()]);
    }

    public function retryAfter(int $seconds): static
    {
        $this->retryAfter = $seconds;

        return $this;
    }
}
