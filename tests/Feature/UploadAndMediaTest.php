<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\Media;
use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

/** SRS 14.4 dan 17.3: unggahan berbahaya harus ditolak atau dinetralkan. */
class UploadAndMediaTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->me = $this->makeProvider();
    }

    private function jpeg(int $w = 200, int $h = 120): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 109, 40, 217));
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    private function png(int $w = 50, int $h = 50): string
    {
        $im = imagecreatetruecolor($w, $h);
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }

    private function upload(string $name, string $content, array $extra = [])
    {
        return $this->actingAs($this->me)->post('/provider/portofolio', array_merge([
            'title' => 'Poster Seminar', 'caption' => 'Tipografi besar', 'image' => UploadedFile::fake()->createWithContent($name, $content),
        ], $extra));
    }

    /** Ditolak oleh validasi (kunci image) ATAU oleh pemeriksaan isi file di service (kunci business). Dua lapis pertahanan. */
    private function assertRejected($response): void
    {
        $response->assertSessionHasErrors();
    }

    private function allStored(): string
    {
        return collect(Storage::disk('local')->allFiles())->map(fn ($f) => Storage::disk('local')->get($f))->implode('');
    }

    /* ---------- unggahan sah ---------- */

    public function test_gambar_sah_tersimpan_di_disk_privat_dengan_nama_acak_dan_tercatat(): void
    {
        $this->upload('poster saya (final).jpg', $this->jpeg())->assertRedirect()->assertSessionHasNoErrors();

        $media = Media::firstOrFail();
        $this->assertSame('local', $media->disk);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertMatchesRegularExpression('#^media/\d{4}/\d{2}/[A-Za-z0-9]{40}\.jpg$#', $media->path);
        $this->assertStringNotContainsString('poster', $media->path);
        Storage::disk('local')->assertExists($media->path);
        $this->assertSame($this->me->id, $media->uploaded_by);
        $this->assertSame(1, PortfolioItem::where('media_id', $media->id)->count());
    }

    public function test_gambar_besar_diperkecil_ke_1600_piksel(): void
    {
        $this->upload('besar.jpg', $this->jpeg(3000, 1000))->assertSessionHasNoErrors();

        [$w, $h] = getimagesizefromstring(Storage::disk('local')->get(Media::firstOrFail()->path));
        $this->assertSame(1600, $w);
        $this->assertLessThanOrEqual(540, $h);
    }

    /* ---------- unggahan berbahaya ---------- */

    public function test_skrip_php_yang_menyamar_sebagai_gambar_ditolak(): void
    {
        foreach (['shell.jpg', 'shell.php', 'shell.php.jpg'] as $name) {
            $this->assertRejected($this->upload($name, '<?php system($_GET["c"]); ?>'));
        }
        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_svg_html_dan_pdf_ditolak(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $this->assertRejected($this->upload('x.svg', $svg));
        $this->assertRejected($this->upload('x.jpg', $svg));
        $this->assertRejected($this->upload('x.png', '<html><script>alert(1)</script></html>'));
        $this->assertRejected($this->upload('x.png', "%PDF-1.4\n1 0 obj<<>>endobj"));
        $this->assertSame(0, Media::count());
    }

    public function test_kode_yang_ditempel_di_belakang_gambar_hilang_setelah_di_encode_ulang(): void
    {
        $evil = $this->jpeg().'<?php system($_GET["c"]); ?>';
        $this->assertStringContainsString('<?php', $evil);

        $this->upload('polyglot.jpg', $evil)->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('<?php', $this->allStored());
        $this->assertNotFalse(getimagesizefromstring(Storage::disk('local')->get(Media::firstOrFail()->path)));
    }

    public function test_komentar_dan_metadata_dibuang(): void
    {
        $png = $this->png();
        // sisipkan chunk teks PNG berisi payload sebelum IEND
        $payload = 'Comment'."\0".'<?php evil(); ?>';
        $chunk = pack('N', strlen($payload)).'tEXt'.$payload.pack('N', crc32('tEXt'.$payload));
        $png = substr($png, 0, -12).$chunk.substr($png, -12);

        $this->upload('meta.png', $png)->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('evil()', $this->allStored());
    }

    public function test_gambar_rusak_terlalu_besar_dan_resolusi_bom_ditolak(): void
    {
        $this->assertRejected($this->upload('rusak.jpg', substr($this->jpeg(), 0, 120)));
        $this->actingAs($this->me)->post('/provider/portofolio', ['title' => 'Besar', 'image' => UploadedFile::fake()->create('besar.jpg', 3000, 'image/jpeg')])->assertSessionHasErrors('image');
        $this->assertSame(0, Media::count());

        // Header PNG yang mengaku 30000x30000 piksel (bom dekompresi) harus ditolak sebelum didecode.
        $bomb = substr($this->png(), 0, 16).pack('N', 30000).pack('N', 30000).substr($this->png(), 24);
        $this->assertRejected($this->upload('bom.png', $bomb));
        $this->assertSame(0, Media::count());
    }

    public function test_nama_file_aneh_tidak_menjadi_nama_di_disk_dan_dibersihkan(): void
    {
        $this->upload("../../../etc/passwd\0<script>.jpg", $this->jpeg())->assertSessionHasNoErrors();

        $media = Media::firstOrFail();
        $this->assertStringNotContainsString('..', $media->path);
        $this->assertStringNotContainsString('<', $media->original_name);
        $this->assertStringNotContainsString('/', $media->original_name);
    }

    public function test_foto_profil_diganti_dan_file_lama_dihapus(): void
    {
        $put = fn (string $bytes) => $this->actingAs($this->me)->put('/provider/profil', ['display_name' => 'Aditya P.', 'photo' => UploadedFile::fake()->createWithContent('foto.jpg', $bytes)])->assertSessionHasNoErrors();

        $put($this->jpeg());
        $first = Media::firstOrFail();
        $put($this->jpeg(300, 300));

        $this->assertSame(1, Media::count());
        $this->assertNotSame($first->id, $this->me->providerProfile->fresh()->photo_media_id);
        Storage::disk('local')->assertMissing($first->path);
    }

    public function test_batas_jumlah_portofolio_aktif(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $item = new PortfolioItem(['title' => "Item {$i}"]);
            $item->forceFill(['provider_id' => $this->me->providerProfile->id, 'display_order' => $i])->save();
        }

        $this->upload('lagi.jpg', $this->jpeg())->assertSessionHasErrors('business');
        $this->assertSame(20, PortfolioItem::count());
    }

    public function test_jasa_terkait_harus_milik_sendiri(): void
    {
        $theirs = $this->makeService($this->makeProvider()->providerProfile);

        $this->upload('a.jpg', $this->jpeg(), ['service_id' => $theirs->id])->assertSessionHasErrors('business');
        $this->assertSame(0, PortfolioItem::count());
    }

    public function test_urutan_portofolio_bisa_digeser_dan_item_diarsipkan(): void
    {
        foreach (['A', 'B', 'C'] as $i => $t) {
            $item = new PortfolioItem(['title' => $t]);
            $item->forceFill(['provider_id' => $this->me->providerProfile->id, 'display_order' => $i + 1])->save();
        }
        $b = PortfolioItem::where('title', 'B')->first();

        $this->actingAs($this->me)->post("/provider/portofolio/{$b->id}/urutan", ['arah' => 'up'])->assertRedirect();
        $this->assertSame(['B', 'A', 'C'], PortfolioItem::orderBy('display_order')->pluck('title')->all());

        $this->actingAs($this->me)->post("/provider/portofolio/{$b->id}/arsip");
        $this->assertNotNull($b->fresh()->archived_at);
        $this->actingAs($this->me)->get('/provider/portofolio')->assertDontSee('>B<', false)->assertSee('Arsipkan');
    }

    /* ---------- penyajian gambar ---------- */

    private function portfolioMedia(User $owner, bool $archived = false): Media
    {
        $service = app(\App\Services\ImageUploadService::class);
        $file = UploadedFile::fake()->createWithContent('x.jpg', $this->jpeg());
        $media = $service->store($file, $owner);
        $item = new PortfolioItem(['title' => 'Karya']);
        $item->forceFill(['provider_id' => $owner->providerProfile->id, 'media_id' => $media->id, 'archived_at' => $archived ? now() : null])->save();

        return $media;
    }

    public function test_gambar_portofolio_publik_bisa_dilihat_tamu_dengan_header_aman(): void
    {
        $media = $this->portfolioMedia($this->me);

        $res = $this->get("/media/{$media->id}")->assertOk();
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('image/jpeg', $res->headers->get('Content-Type'));
        $this->assertStringContainsString("default-src 'none'", $res->headers->get('Content-Security-Policy'));
    }

    public function test_gambar_diarsipkan_atau_milik_provider_nonaktif_atau_belum_diverifikasi_tidak_publik(): void
    {
        $archived = $this->portfolioMedia($this->me, archived: true);
        $inactive = $this->makeProvider(['is_active' => false]);
        $inactiveMedia = $this->portfolioMedia($inactive);
        $pending = $this->makeProvider(status: VerificationStatus::Pending);
        $pendingMedia = $this->portfolioMedia($pending);

        foreach ([$archived, $inactiveMedia, $pendingMedia] as $m) {
            $this->get("/media/{$m->id}")->assertNotFound();
        }

        $this->actingAs($this->me)->get("/media/{$archived->id}")->assertOk();
        $this->actingAs($this->makeProvider())->get("/media/{$archived->id}")->assertNotFound();
        $this->actingAs($this->makeUser(Role::Admin))->get("/media/{$archived->id}")->assertOk();
    }

    public function test_media_tidak_ada_atau_file_hilang_404(): void
    {
        $this->get('/media/99999')->assertNotFound();
        $this->get('/media/abc')->assertNotFound();

        $media = $this->portfolioMedia($this->me);
        Storage::disk('local')->delete($media->path);
        $this->get("/media/{$media->id}")->assertNotFound();
    }

    public function test_gambar_tampil_di_halaman_jasa_publik(): void
    {
        $media = $this->portfolioMedia($this->me);
        $service = $this->makeService($this->me->providerProfile);

        $this->get("/jasa/{$service->slug}")->assertOk()->assertSee("/media/{$media->id}", false);
    }
}
