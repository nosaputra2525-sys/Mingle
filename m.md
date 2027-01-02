PS C:\laragon\www\mingIeo> php artisan test tests/Feature/CustomerSiteTest.php --no-ansi

   FAIL  Tests\Feature\CustomerSiteTest
  ✓ beranda hanya menampilkan jasa terbit                                                         2.60s  
  ✓ katalog mencari memfilter dan mengurutkan                                                     0.33s  
  ✓ filter rating memakai ulasan nyata                                                            0.51s  
  ✓ katalog dipaginasi sembilan per halaman                                                       0.29s  
  ✓ katalog menyembunyikan jasa provider nonaktif                                                 0.47s  
  ✓ input pencarian berbahaya tidak merusak dan judul di escape                                   0.28s  
  ✓ detail jasa terbit tampil dan yang belum terbit 404                                           0.28s  
  ⨯ tamu memesan tanpa login dan mendapat kode                                                    0.26s  
  ⨯ pesanan ditolak bila data salah honeypot terisi atau jasa tidak tersedia                      0.25s  
  ⨯ customer login melihat formulir terisi dan pesanan terhubung ke akun                          0.46s  
  ⨯ pembuatan pesanan dibatasi per ip                                                             0.39s  
  ⨯ lacak dengan kode benar menampilkan pesanan tanpa data kontak                                 0.27s  
  ⨯ tebakan kode lewat form maupun url langsung dibatasi                                          0.26s  
  ⨯ kode berisi karakter aneh tidak menimbulkan error server                                      0.25s  
  ⨯ customer mengonfirmasi transfer                                                               0.25s  
  ⨯ konfirmasi transfer pada pesanan lunas ditolak dengan pesan                                   0.47s  
  ⨯ ulasan hanya setelah selesai dan sekali saja                                                  0.26s  
  ⨯ laporan layanan dari halaman detail                                                           0.25s  
  ✓ halaman akun hanya menampilkan pesanan milik sendiri                                          0.90s  
  ✓ seeder demo menghasilkan katalog pesanan dan ulasan yang konsisten                            1.91s  
  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > tamu memesan tanpa login dan mend…  ModelNotFoundException   
  No query results for model [App\Models\Order].

  at vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
    825▕         if (! is_null($model = $this->first($columns))) {
    826▕             return $model;
    827▕         }
    828▕ 
  ➜ 829▕         throw (new ModelNotFoundException)->setModel(get_class($this->model));
    830▕     }
    831▕ 
    832▕     /**
    833▕      * Execute the query and get the first result or call a callback.

  1   vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
  2   vendor\laravel\framework\src\Illuminate\Support\Traits\ForwardsCalls.php:23

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > pesanan ditolak bila data salah honeypot terisi atau jasa…   
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:165
    161▕     {
    162▕         $service = $this->svc('Desain Poster Kreatif');
    163▕         $pending = $this->svc('Belum Terbit', status: ServiceStatus::Pending);
    164▕ 
  ➜ 165▕         $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['customer_email' => 'salah', 'job_details' => 'pendek']))->assertSessionHasErrors(['customer_email', 'job_details']);
    166▕         $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
    167▕         $this->post("/jasa/{$pending->slug}/pesan", $this->orderData())->assertNotFound();
    168▕         $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['price' => 1, 'status' => 'selesai']))->assertRedirect();
    169▕

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > customer login melihat formulir t…  ModelNotFoundException   
  No query results for model [App\Models\Order].

  at vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
    825▕         if (! is_null($model = $this->first($columns))) {
    826▕             return $model;
    827▕         }
    828▕ 
  ➜ 829▕         throw (new ModelNotFoundException)->setModel(get_class($this->model));
    830▕     }
    831▕ 
    832▕     /**
    833▕      * Execute the query and get the first result or call a callback.

  1   vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
  2   vendor\laravel\framework\src\Illuminate\Support\Traits\ForwardsCalls.php:23

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > pembuatan pesanan dibatasi per ip                            
  Expected response status code [429] but received 419.
Failed asserting that 419 is identical to 429.

  at tests\Feature\CustomerSiteTest.php:194
    190▕         foreach (range(1, 8) as $i) {
    191▕             $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['customer_email' => 'bukan-email']));
    192▕         }
    193▕ 
  ➜ 194▕         $this->post("/jasa/{$service->slug}/pesan", $this->orderData())->assertStatus(429);
    195▕         $this->assertSame(0, Order::count());
    196▕     }
    197▕ 
    198▕     /* ---------- pelacakan ---------- */

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > lacak dengan kode benar menampilkan pesanan tanpa data ko…   
  Expected response status code [201, 301, 302, 303, 307, 308] but received 419.
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:205
    201▕     {
    202▕         $order = $this->place($this->svc('Desain Poster Kreatif'));
    203▕ 
    204▕         $this->get('/lacak')->assertOk();
  ➜ 205▕         $this->post('/lacak', ['code' => strtolower($order->order_code)])->assertRedirect(route('orders.show', $order->order_code));
    206▕         $this->get("/pesanan/{$order->order_code}")->assertOk()->assertSee($order->order_code)->assertSee('Dinda Aulia')->assertSee('Belum dibayar')
    207▕             ->assertDontSee('alya.putri@mingle.test')->assertDontSee('0812-5550-2231');
    208▕     }
    209▕

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > tebakan kode lewat form maupun url langsung dibatasi         
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:215
    211▕     {
    212▕         $order = $this->place($this->svc('Desain Poster Kreatif'));
    213▕ 
    214▕         foreach (range(1, 4) as $i) {
  ➜ 215▕             $this->post('/lacak', ['code' => 'MNG-AAAAA'.$i])->assertSessionHasErrors('code');
    216▕         }
    217▕         // Percobaan kelima lewat URL langsung ikut dihitung dan memicu kunci.
    218▕         $this->get('/pesanan/MNG-ZZZZZZ')->assertRedirect(route('track'));
    219▕         $this->get("/pesanan/{$order->order_code}")->assertRedirect(route('track'));

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > kode berisi karakter aneh tidak menimbulkan error server     
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:228
    224▕ 
    225▕     public function test_kode_berisi_karakter_aneh_tidak_menimbulkan_error_server(): void
    226▕     {
    227▕         $this->get('/pesanan/'.urlencode("MNG-1' OR '1'='1"))->assertNotFound();
  ➜ 228▕         $this->post('/lacak', ['code' => "MNG-AAAAAA'; DROP TABLE orders;--"])->assertSessionHasErrors('code');
    229▕         $this->assertSame(0, Order::count());
    230▕     }
    231▕ 
    232▕     public function test_customer_mengonfirmasi_transfer(): void

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > customer mengonfirmasi transfer                              
  Expected response status code [201, 301, 302, 303, 307, 308] but received 419.
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:236
    232▕     public function test_customer_mengonfirmasi_transfer(): void
    233▕     {
    234▕         $order = $this->place($this->svc('Desain Poster Kreatif'));
    235▕ 
  ➜ 236▕         $this->post("/pesanan/{$order->order_code}/transfer")->assertRedirect(route('orders.show', $order->order_code));
    237▕ 
    238▕         $this->assertNotNull($order->payment->fresh()->claimed_at);
    239▕         $this->get("/pesanan/{$order->order_code}")->assertSee('Menunggu verifikasi Admin');
    240▕     }

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > konfirmasi transfer pada pesanan lunas ditolak dengan pes…   
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:247
    243▕     {
    244▕         $order = $this->place($this->svc('Desain Poster Kreatif'));
    245▕         app(PaymentService::class)->verify($order, $this->makeUser(Role::Admin), 'Transfer Bank', 'X-1');
    246▕ 
  ➜ 247▕         $this->from('/lacak')->post("/pesanan/{$order->order_code}/transfer")->assertSessionHasErrors('business');
    248▕         $this->get("/pesanan/{$order->order_code}")->assertDontSee('Instruksi pembayaran')->assertSee('Lunas');
    249▕     }
    250▕ 
    251▕     public function test_ulasan_hanya_setelah_selesai_dan_sekali_saja(): void

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > ulasan hanya setelah selesai dan sekali saja                 
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:256
    252▕     {
    253▕         $order = $this->place($this->svc('Desain Poster Kreatif'));
    254▕ 
    255▕         $this->get("/pesanan/{$order->order_code}")->assertDontSee('Beri ulasan');
  ➜ 256▕         $this->post("/pesanan/{$order->order_code}/ulasan", ['rating' => 5])->assertSessionHasErrors('business');
    257▕ 
    258▕         $order->forceFill(['status' => OrderStatus::Selesai])->save();
    259▕         $this->get("/pesanan/{$order->order_code}")->assertSee('Beri ulasan');
    260▕         $this->post("/pesanan/{$order->order_code}/ulasan", ['rating' => 9])->assertSessionHasErrors('rating');

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerSiteTest > laporan layanan dari halaman detail                          
  Expected response status code [201, 301, 302, 303, 307, 308] but received 419.
Failed asserting that false is true.

  at tests\Feature\CustomerSiteTest.php:275
    271▕     {
    272▕         $service = $this->svc('Desain Poster Kreatif');
    273▕         $payload = ['reason' => 'Dugaan penipuan', 'description' => 'Deskripsi tidak sesuai kenyataan.', 'reporter_name' => ''];
    274▕ 
  ➜ 275▕         $this->post("/jasa/{$service->slug}/lapor", $payload)->assertRedirect(route('services.show', $service->slug))->assertSessionHas('status');
    276▕         $this->assertSame(1, ServiceReport::count());
    277▕ 
    278▕         $this->post("/jasa/{$service->slug}/lapor", $payload)->assertSessionHasErrors('business');
    279▕         $this->post("/jasa/{$service->slug}/lapor", ['reason' => 'ngawur', 'description' => 'x'])->assertSessionHasErrors(['reason', 'description']);


  Tests:    11 failed, 9 passed (79 assertions)
  Duration: 11.25s
PS C:\laragon\www\mingIeo> php artisan test tests/Feature/SystemAreaTest.php --no-ansi

   FAIL  Tests\Feature\SystemAreaTest
  ✓ ikhtisar menampilkan kesehatan sistem tanpa membocorkan rahasia                               5.56s  
  ⨯ superadmin mengubah role customer dan admin dan tercatat                                      0.47s  
  ⨯ role provider tidak bisa diberikan atau dicabut lewat perubahan role                          0.68s  
  ⨯ tidak bisa mengubah role sendiri atau menurunkan superadmin terakhir                          0.26s  
  ⨯ satu satunya admin aktif tidak bisa dinonaktifkan atau diturunkan                             0.53s  
  ⨯ superadmin tidak bisa menonaktifkan dirinya sendiri                                           0.26s  
  ✓ daftar pengguna bisa dicari dan wildcard di escape                                            0.73s  
  ⨯ mode pemeliharaan memblokir pesanan baru dan tampil di situs                                  0.59s  
  ✓ pemeliharaan juga dijaga di service walau antarmuka dilewati                                  1.93s  
  ⨯ hanya superadmin aktif yang boleh mengubah konfigurasi                                        0.98s  
  ⨯ audit log terlihat oleh superadmin                                                            0.27s  
  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > superadmin mengubah role customer dan admin dan tercatat       
  Failed asserting that two variables reference the same object.
--- Expected
+++ Actual
@@ @@
-App\Enums\Role Enum #2933 (Admin, 'admin')
+App\Enums\Role Enum #2931 (Customer, 'customer')

  at tests\Feature\SystemAreaTest.php:46
     42▕         $customer = $this->makeUser(Role::Customer);
     43▕ 
     44▕         $this->as()->post("/sistem/pengguna/{$customer->id}/role", ['role' => 'admin'])->assertSessionHasNoErrors();
     45▕ 
  ➜  46▕         $this->assertSame(Role::Admin, $customer->fresh()->role);
     47▕         $this->assertDatabaseHas('audit_logs', ['action' => 'Ubah role', 'user_id' => $this->dev->id, 'entity_id' => (string) $customer->id]);
     48▕         $this->as()->post("/sistem/pengguna/{$customer->id}/role", ['role' => 'dewa'])->assertSessionHasErrors('role');
     49▕     }
     50▕

  1   tests\Feature\SystemAreaTest.php:46

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > role provider tidak bisa diberikan atau dicabut lewat perub…   
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\SystemAreaTest.php:56
     52▕     {
     53▕         $customer = $this->makeUser(Role::Customer);
     54▕         $provider = $this->makeProvider();
     55▕ 
  ➜  56▕         $this->as()->post("/sistem/pengguna/{$customer->id}/role", ['role' => 'provider'])->assertSessionHasErrors('role');
     57▕         $this->as()->post("/sistem/pengguna/{$provider->id}/role", ['role' => 'admin'])->assertSessionHasErrors('business');
     58▕         $this->assertSame(Role::Provider, $provider->fresh()->role);
     59▕         $this->assertSame(Role::Customer, $customer->fresh()->role);
     60▕     }

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > tidak bisa mengubah role sendiri atau menurunkan superadmin…   
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\SystemAreaTest.php:64
     60▕     }
     61▕ 
     62▕     public function test_tidak_bisa_mengubah_role_sendiri_atau_menurunkan_superadmin_terakhir(): void
     63▕     {
  ➜  64▕         $this->as()->post("/sistem/pengguna/{$this->dev->id}/role", ['role' => 'customer'])->assertSessionHasErrors('business');
     65▕         $this->assertSame(Role::Superadmin, $this->dev->fresh()->role);
     66▕ 
     67▕         $second = $this->makeUser(Role::Superadmin);
     68▕         $this->as()->post("/sistem/pengguna/{$second->id}/role", ['role' => 'customer'])->assertSessionHasNoErrors();

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > satu satunya admin aktif tidak bisa dinonaktifkan atau ditu…   
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\SystemAreaTest.php:79
     75▕     public function test_satu_satunya_admin_aktif_tidak_bisa_dinonaktifkan_atau_diturunkan(): void
     76▕     {
     77▕         $admin = $this->makeUser(Role::Admin);
     78▕ 
  ➜  79▕         $this->as()->post("/sistem/pengguna/{$admin->id}/aktif")->assertSessionHasErrors('business');
     80▕         $this->as()->post("/sistem/pengguna/{$admin->id}/role", ['role' => 'customer'])->assertSessionHasErrors('business');
     81▕         $this->assertTrue($admin->fresh()->is_active);
     82▕         $this->assertSame(Role::Admin, $admin->fresh()->role);
     83▕

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > superadmin tidak bisa menonaktifkan dirinya sendiri            
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\SystemAreaTest.php:92
     88▕     }
     89▕ 
     90▕     public function test_superadmin_tidak_bisa_menonaktifkan_dirinya_sendiri(): void
     91▕     {
  ➜  92▕         $this->as()->post("/sistem/pengguna/{$this->dev->id}/aktif")->assertSessionHasErrors('business');
     93▕         $this->assertTrue($this->dev->fresh()->is_active);
     94▕     }
     95▕ 
     96▕     public function test_daftar_pengguna_bisa_dicari_dan_wildcard_di_escape(): void

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > mode pemeliharaan memblokir pesanan baru dan tampil di situ…   
  Failed asserting that false is true.

  at tests\Feature\SystemAreaTest.php:112
    108▕     {
    109▕         $service = $this->makeService($this->makeProvider()->providerProfile);
    110▕ 
    111▕         $this->as()->put('/sistem/konfigurasi', ['maintenance' => 1])->assertSessionHasNoErrors();
  ➜ 112▕         $this->assertTrue(SystemService::maintenance());
    113▕         $this->assertDatabaseHas('audit_logs', ['action' => 'Ubah konfigurasi', 'user_id' => $this->dev->id]);
    114▕ 
    115▕         $this->post('/keluar');
    116▕         $this->get('/')->assertSee('Pemeliharaan sistem');

  1   tests\Feature\SystemAreaTest.php:112

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > hanya superadmin aktif yang boleh mengubah konfigurasi         
  Expected response status code [403] but received 419.
Failed asserting that 419 is identical to 403.

  at tests\Feature\SystemAreaTest.php:140
    136▕ 
    137▕     public function test_hanya_superadmin_aktif_yang_boleh_mengubah_konfigurasi(): void
    138▕     {
    139▕         foreach ([$this->makeUser(Role::Admin), $this->makeProvider(), $this->makeUser(Role::Customer)] as $who) {
  ➜ 140▕             $this->actingAs($who)->put('/sistem/konfigurasi', ['maintenance' => 1])->assertForbidden();
    141▕         }
    142▕         $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
    143▕         app(SystemService::class)->setMaintenance($this->makeUser(Role::Admin), true);
    144▕     }

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\SystemAreaTest > audit log terlihat oleh superadmin                             
  Expected: <!DOCTYPE html>\n
<html lang="id">\n
<head>\n
    <meta charset="utf-8">\n
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">\n
    <meta name="robots" content="noindex,nofollow">\n
    <title>Audit Log · MINGLE Sistem</title>\n
    </head>\n
<body class="min-h-screen">\n
<div class="ambient-glows" aria-hidden="true">\n
    <span class="ambient-glow ambient-glow--one"></span>\n
    <span class="ambient-glow ambient-glow--two"></span>\n
    <span class="ambient-glow ambient-glow--three"></span>\n
</div>\n
<header class="glass site-header sticky top-3 z-20 mx-auto mt-3 max-w-6xl px-5 py-2.5">\n
    <div class="flex items-center gap-3">\n
        <a href="http://192.168.1.8:8000/sistem" class="text-xl font-extrabold tracking-tight">MINGLE</a>\n
        <span class="badge badge-brand">Superadmin</span>\n
        <div class="ml-auto flex items-center gap-2">\n
            <span class="hidden text-sm text-ink-2 md:inline">Reza Dev</span>\n
            <form method="POST" action="http://192.168.1.8:8000/keluar"><input type="hidden" name="_token" value="cQW5XfDJR3Mo7T43zlnM3eIMi4pBMJhZoAfFx2sv" autocomplete="off"><button type="submit" class="btn btn-ghost">Keluar</button>\n
</form>\n
        </div>\n
    </div>\n
</header>\n
<nav class="mx-auto mt-3 flex max-w-6xl gap-2 overflow-x-auto px-4 pb-1" aria-label="Menu sistem" data-liquid-nav>\n
            <a class="chip whitespace-nowrap" href="http://192.168.1.8:8000/sistem" >Ikhtisar</a>\n
            <a class="chip whitespace-nowrap" href="http://192.168.1.8:8000/sistem/pengguna" >Pengguna &amp; Role</a>\n
            <a class="chip whitespace-nowrap" href="http://192.168.1.8:8000/sistem/konfigurasi" >Konfigurasi</a>\n
            <a class="chip whitespace-nowrap" href="http://192.168.1.8:8000/audit-log"  aria-current="true" >Audit Log</a>\n
            <a class="chip whitespace-nowrap" href="http://192.168.1.8:8000/pengaturan-akun" >Akun Saya</a>\n
    </nav>\n
<main class="mx-auto max-w-6xl px-4 py-6">\n
        <h1 class="text-3xl font-extrabold tracking-tight">Audit Log</h1>\n
    <p class="mt-1 text-muted">Catatan aktivitas penting. Hanya-baca: tidak ada yang bisa mengubah atau menghapusnya. Password dan token tidak pernah dicatat.</p>\n
\n
    <form method="GET" action="http://192.168.1.8:8000/audit-log" class="glass mt-5 grid items-end gap-3 p-4 sm:grid-cols-[1.4fr_1fr_1fr_auto]">\n
        <label class="text-sm font-semibold">Cari aktor atau keterangan<input class="field mt-1 font-normal" name="q" value="" maxlength="100"></label>\n
        <label class="text-sm font-semibold">Aksi<select class="field mt-1 font-normal" name="aksi"><option value="">Semua</option></select></label>\n
        <label class="text-sm font-semibold">Entitas<select class="field mt-1 font-normal" name="entitas"><option value="">Semua</option></select></label>\n
        <button type="submit" class="btn btn-primary">Filter</button>\n
    </form>\n
\n
    <div data-reveal="" class="panel overflow-x-auto mt-5">\n
    <table class="data-table"><thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Entitas</th><th>Keterangan</th></tr></thead>\n
        <tbody>\n
                            <tr><td colspan="5" class="text-center text-muted">Tidak ada catatan.</td></tr>\n
                    </tbody></table>\n
</div>\n
    <div class="mt-4"></div>\n
</main>\n
</body>\n
</html>\n


  To contain: Login

  at tests\Feature\SystemAreaTest.php:150
    146▕     public function test_audit_log_terlihat_oleh_superadmin(): void
    147▕     {
    148▕         $this->post('/admin/masuk', ['email' => $this->dev->email, 'password' => $this->password]);
    149▕ 
  ➜ 150▕         $this->as()->get('/audit-log')->assertOk()->assertSee('Login')->assertSee('Reza Dev');
    151▕     }
    152▕ }
    153▕


  Tests:    8 failed, 3 passed (26 assertions)
  Duration: 12.60s

PS C:\laragon\www\mingIeo> php artisan test tests/Feature/UploadAndMediaTest.php --no-ansi

   FAIL  Tests\Feature\UploadAndMediaTest
  ⨯ gambar sah tersimpan di disk privat dengan nama acak dan tercatat                             2.58s  
  ⨯ gambar besar diperkecil ke 1600 piksel                                                        0.29s  
  ⨯ skrip php yang menyamar sebagai gambar ditolak                                                0.25s  
  ⨯ svg html dan pdf ditolak                                                                      0.24s  
  ⨯ kode yang ditempel di belakang gambar hilang setelah di encode ulang                          0.26s  
  ✓ komentar dan metadata dibuang                                                                 0.26s  
  ⨯ gambar rusak terlalu besar dan resolusi bom ditolak                                           0.24s  
  ⨯ nama file aneh tidak menjadi nama di disk dan dibersihkan                                     0.24s  
  ⨯ foto profil diganti dan file lama dihapus                                                     0.23s  
  ⨯ batas jumlah portofolio aktif                                                                 0.27s  
  ⨯ jasa terkait harus milik sendiri                                                              0.46s  
  ⨯ urutan portofolio bisa digeser dan item diarsipkan                                            0.24s  
  ✓ gambar portofolio publik bisa dilihat tamu dengan header aman                                 0.26s  
  ✓ gambar diarsipkan atau milik provider nonaktif atau belum diverifikasi tidak publik           1.11s  
  ✓ media tidak ada atau file hilang 404                                                          0.27s  
  ✓ gambar tampil di halaman jasa publik                                                          0.30s  
  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > gambar sah tersimpan di disk privat dengan nama acak da…   
  Expected response status code [201, 301, 302, 303, 307, 308] but received 419.
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:72
     68▕     /* ---------- unggahan sah ---------- */
     69▕ 
     70▕     public function test_gambar_sah_tersimpan_di_disk_privat_dengan_nama_acak_dan_tercatat(): void
     71▕     {
  ➜  72▕         $this->upload('poster saya (final).jpg', $this->jpeg())->assertRedirect()->assertSessionHasNoErrors();
     73▕ 
     74▕         $media = Media::firstOrFail();
     75▕         $this->assertSame('local', $media->disk);
     76▕         $this->assertSame('image/jpeg', $media->mime_type);

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > gambar besar diperkecil ke 1600…  ModelNotFoundException   
  No query results for model [App\Models\Media].

  at vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
    825▕         if (! is_null($model = $this->first($columns))) {
    826▕             return $model;
    827▕         }
    828▕ 
  ➜ 829▕         throw (new ModelNotFoundException)->setModel(get_class($this->model));
    830▕     }
    831▕ 
    832▕     /**
    833▕      * Execute the query and get the first result or call a callback.

  1   vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
  2   vendor\laravel\framework\src\Illuminate\Support\Traits\ForwardsCalls.php:23

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > skrip php yang menyamar sebagai gambar ditolak             
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:60
     56▕ 
     57▕     /** Ditolak oleh validasi (kunci image) ATAU oleh pemeriksaan isi file di service (kunci business). Dua lapis pertahanan. */
     58▕     private function assertRejected($response): void
     59▕     {
  ➜  60▕         $response->assertSessionHasErrors();
     61▕     }
     62▕ 
     63▕     private function allStored(): string
     64▕     {

  1   tests\Feature\UploadAndMediaTest.php:98

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > svg html dan pdf ditolak                                   
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:60
     56▕ 
     57▕     /** Ditolak oleh validasi (kunci image) ATAU oleh pemeriksaan isi file di service (kunci business). Dua lapis pertahanan. */
     58▕     private function assertRejected($response): void
     59▕     {
  ➜  60▕         $response->assertSessionHasErrors();
     61▕     }
     62▕ 
     63▕     private function allStored(): string
     64▕     {

  1   tests\Feature\UploadAndMediaTest.php:107

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > kode yang ditempel di belakang…   ModelNotFoundException   
  No query results for model [App\Models\Media].

  at vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
    825▕         if (! is_null($model = $this->first($columns))) {
    826▕             return $model;
    827▕         }
    828▕ 
  ➜ 829▕         throw (new ModelNotFoundException)->setModel(get_class($this->model));
    830▕     }
    831▕ 
    832▕     /**
    833▕      * Execute the query and get the first result or call a callback.

  1   vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
  2   vendor\laravel\framework\src\Illuminate\Support\Traits\ForwardsCalls.php:23

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > gambar rusak terlalu besar dan resolusi bom ditolak        
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:60
     56▕ 
     57▕     /** Ditolak oleh validasi (kunci image) ATAU oleh pemeriksaan isi file di service (kunci business). Dua lapis pertahanan. */
     58▕     private function assertRejected($response): void
     59▕     {
  ➜  60▕         $response->assertSessionHasErrors();
     61▕     }
     62▕ 
     63▕     private function allStored(): string
     64▕     {

  1   tests\Feature\UploadAndMediaTest.php:140

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > nama file aneh tidak menjadi na…  ModelNotFoundException   
  No query results for model [App\Models\Media].

  at vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
    825▕         if (! is_null($model = $this->first($columns))) {
    826▕             return $model;
    827▕         }
    828▕ 
  ➜ 829▕         throw (new ModelNotFoundException)->setModel(get_class($this->model));
    830▕     }
    831▕ 
    832▕     /**
    833▕      * Execute the query and get the first result or call a callback.

  1   vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
  2   vendor\laravel\framework\src\Illuminate\Support\Traits\ForwardsCalls.php:23

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > foto profil diganti dan file la…  ModelNotFoundException   
  No query results for model [App\Models\Media].

  at vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
    825▕         if (! is_null($model = $this->first($columns))) {
    826▕             return $model;
    827▕         }
    828▕ 
  ➜ 829▕         throw (new ModelNotFoundException)->setModel(get_class($this->model));
    830▕     }
    831▕ 
    832▕     /**
    833▕      * Execute the query and get the first result or call a callback.

  1   vendor\laravel\framework\src\Illuminate\Database\Eloquent\Builder.php:829
  2   vendor\laravel\framework\src\Illuminate\Support\Traits\ForwardsCalls.php:23

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > batas jumlah portofolio aktif                              
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:180
    176▕             $item = new PortfolioItem(['title' => "Item {$i}"]);
    177▕             $item->forceFill(['provider_id' => $this->me->providerProfile->id, 'display_order' => $i])->save();
    178▕         }
    179▕ 
  ➜ 180▕         $this->upload('lagi.jpg', $this->jpeg())->assertSessionHasErrors('business');
    181▕         $this->assertSame(20, PortfolioItem::count());
    182▕     }
    183▕ 
    184▕     public function test_jasa_terkait_harus_milik_sendiri(): void

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > jasa terkait harus milik sendiri                           
  Session is missing expected key [errors].
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:188
    184▕     public function test_jasa_terkait_harus_milik_sendiri(): void
    185▕     {
    186▕         $theirs = $this->makeService($this->makeProvider()->providerProfile);
    187▕ 
  ➜ 188▕         $this->upload('a.jpg', $this->jpeg(), ['service_id' => $theirs->id])->assertSessionHasErrors('business');
    189▕         $this->assertSame(0, PortfolioItem::count());
    190▕     }
    191▕ 
    192▕     public function test_urutan_portofolio_bisa_digeser_dan_item_diarsipkan(): void

  ─────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\UploadAndMediaTest > urutan portofolio bisa digeser dan item diarsipkan         
  Expected response status code [201, 301, 302, 303, 307, 308] but received 419.
Failed asserting that false is true.

  at tests\Feature\UploadAndMediaTest.php:200
    196▕             $item->forceFill(['provider_id' => $this->me->providerProfile->id, 'display_order' => $i + 1])->save();
    197▕         }
    198▕         $b = PortfolioItem::where('title', 'B')->first();
    199▕ 
  ➜ 200▕         $this->actingAs($this->me)->post("/provider/portofolio/{$b->id}/urutan", ['arah' => 'up'])->assertRedirect();
    201▕         $this->assertSame(['B', 'A', 'C'], PortfolioItem::orderBy('display_order')->pluck('title')->all());
    202▕ 
    203▕         $this->actingAs($this->me)->post("/provider/portofolio/{$b->id}/arsip");
    204▕         $this->assertNotNull($b->fresh()->archived_at);


  Tests:    11 failed, 5 passed (31 assertions)
  Duration: 7.81s
 
