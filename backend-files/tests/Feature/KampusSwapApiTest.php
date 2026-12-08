<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CodPoint;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use App\Rules\CampusEmail;
use Database\Seeders\ChatbotRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Jalankan: php artisan test
 * Catatan: pengujian unggah foto memakai UploadedFile::fake()->image() yang membutuhkan ekstensi PHP GD.
 */
class KampusSwapApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $cat;
    private CodPoint $cod;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cat = Category::create(['name' => 'Buku & Modul', 'slug' => 'buku-modul']);
        $this->cod = CodPoint::create(['name' => 'Perpustakaan Pusat']);
    }

    // ------------------------------------------------------------- helpers

    private function makeUser(string $email = 'rina.sari.ft24@mail.umy.ac.id', array $o = []): User
    {
        return User::create(array_merge([
            'name' => 'Rina Sari', 'email' => $email, 'password' => 'password123',
            'prodi' => 'Teknik Informatika', 'whatsapp' => '6281234567890',
            'angkatan' => 2024, 'fakultas' => 'ft',
        ], $o));
    }

    private function makeItem(User $seller, array $o = []): Item
    {
        return Item::create(array_merge([
            'user_id' => $seller->id, 'category_id' => $this->cat->id, 'cod_point_id' => $this->cod->id,
            'title' => 'Buku Kalkulus', 'description' => 'Masih bagus, sedikit coretan.',
            'price' => 150000, 'negotiable' => true, 'condition' => 'bekas_layak',
            'completeness' => 'Lengkap', 'prodi' => 'Teknik Informatika', 'status' => 'available',
            'listed_at' => now(), 'expires_at' => now()->addDays(30),
        ], $o));
    }

    private function report(Item $item, User $reporter, $createdAt = null): void
    {
        $r = new Report([
            'item_id' => $item->id, 'reporter_id' => $reporter->id,
            'seller_id' => $item->user_id, 'type' => 'penipuan',
        ]);
        if ($createdAt) {
            $r->created_at = $createdAt;
        }
        $r->save();
    }

    // ------------------------------------------------------------- email kampus

    #[DataProvider('emailProvider')]
    public function test_campus_email_format(string $email, bool $valid): void
    {
        $this->assertSame($valid, CampusEmail::parse($email) !== null, $email);
    }

    public static function emailProvider(): array
    {
        return [
            'teknik dua kata'        => ['muh.husen.ft24@mail.umy.ac.id', true],
            'fisipol satu kata'      => ['budi.fisipol23@mail.umy.ac.id', true],
            'ekonomi tiga kata'      => ['siti.nur.aisyah.feb22@mail.umy.ac.id', true],
            'huruf besar diterima'   => ['Muh.Husen.FT24@mail.umy.ac.id', true],
            'domain salah'           => ['muh.husen.ft24@gmail.com', false],
            'kode fakultas tak dikenal' => ['muh.husen.xx24@mail.umy.ac.id', false],
            'tanpa angkatan'         => ['muh.husen.ft@mail.umy.ac.id', false],
            'tanpa nama'             => ['ft24@mail.umy.ac.id', false],
            'angkatan 3 digit'       => ['muh.husen.ft124@mail.umy.ac.id', false],
            'bukan email'            => ['bukanemail', false],
        ];
    }

    public function test_parse_reads_faculty_and_year(): void
    {
        $info = CampusEmail::parse('muh.husen.ft24@mail.umy.ac.id');
        $this->assertSame('ft', $info['faculty_code']);
        $this->assertSame(2024, $info['angkatan']);
    }

    // ------------------------------------------------------------- auth

    public function test_register_success_sets_faculty_and_year_from_email(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Muh Husen', 'email' => 'muh.husen.ft24@mail.umy.ac.id', 'password' => 'password123',
            'prodi' => 'Teknik Informatika', 'whatsapp' => '081234567890',
        ])->assertCreated()
          ->assertJsonPath('user.fakultas', 'ft')
          ->assertJsonPath('user.angkatan', 2024)
          ->assertJsonPath('user.whatsapp', '6281234567890')
          ->assertJsonStructure(['token']);
    }

    public function test_register_rejects_non_campus_email(): void
    {
        $this->postJson('/api/register', [
            'name' => 'X', 'email' => 'someone@gmail.com', 'password' => 'password123',
            'prodi' => 'TI', 'whatsapp' => '081234567890',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_login_and_wrong_password(): void
    {
        $this->makeUser();
        $this->postJson('/api/login', ['email' => 'rina.sari.ft24@mail.umy.ac.id', 'password' => 'password123'])
            ->assertOk()->assertJsonStructure(['token', 'user']);
        $this->postJson('/api/login', ['email' => 'rina.sari.ft24@mail.umy.ac.id', 'password' => 'salah'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }

    // ------------------------------------------------------------- katalog

    public function test_guest_listing_hides_price_and_seller(): void
    {
        $this->makeItem($this->makeUser());

        $row = $this->getJson('/api/items')->assertOk()->json('data.0');

        $this->assertArrayHasKey('short_description', $row);
        $this->assertArrayNotHasKey('price', $row);
        $this->assertArrayNotHasKey('seller', $row);
        $this->assertArrayNotHasKey('status', $row);
    }

    public function test_logged_in_listing_shows_price_status_and_seller(): void
    {
        $this->makeItem($this->makeUser());
        Sanctum::actingAs($this->makeUser('budi.fisipol23@mail.umy.ac.id', ['name' => 'Budi', 'fakultas' => 'fisipol']));

        $row = $this->getJson('/api/items')->assertOk()->json('data.0');

        $this->assertSame(150000, $row['price']);
        $this->assertSame('available', $row['status']);
        $this->assertSame('Rina Sari', $row['seller']['name']);
        $this->assertArrayNotHasKey('whatsapp', $row['seller']);
    }

    public function test_detail_requires_login(): void
    {
        $item = $this->makeItem($this->makeUser());
        $this->getJson("/api/items/{$item->id}")->assertUnauthorized();
    }

    public function test_expired_items_are_hidden_from_catalog(): void
    {
        $this->makeItem($this->makeUser(), ['expires_at' => now()->subDay()]);
        $this->getJson('/api/items')->assertOk()->assertJsonCount(0, 'data');
    }

    // ------------------------------------------------------------- posting

    public function test_store_item_with_image(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->makeUser());

        $this->post('/api/items', [
            'title' => 'Buku Fisika', 'category_id' => $this->cat->id, 'description' => 'Bagus',
            'price' => 50000, 'negotiable' => 1, 'condition' => 'bekas_layak', 'completeness' => 'Lengkap',
            'cod_point_id' => $this->cod->id, 'images' => [UploadedFile::fake()->image('a.jpg')],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'available');

        $this->assertDatabaseCount('items', 1);
        $this->assertDatabaseCount('item_images', 1);
    }

    public function test_store_rejects_forbidden_words(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->makeUser());

        $this->post('/api/items', [
            'title' => 'Jasa joki skripsi', 'category_id' => $this->cat->id, 'description' => 'Cepat',
            'price' => 50000, 'negotiable' => 1, 'condition' => 'baru', 'completeness' => '-',
            'cod_point_id' => $this->cod->id, 'images' => [UploadedFile::fake()->image('a.jpg')],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('title');
    }

    public function test_only_owner_can_change_status_and_status_is_limited(): void
    {
        $owner = $this->makeUser();
        $item = $this->makeItem($owner);

        Sanctum::actingAs($this->makeUser('budi.fisipol23@mail.umy.ac.id', ['fakultas' => 'fisipol']));
        $this->patchJson("/api/items/{$item->id}/status", ['status' => 'reserved'])->assertForbidden();

        Sanctum::actingAs($owner);
        $this->patchJson("/api/items/{$item->id}/status", ['status' => 'reserved'])
            ->assertOk()->assertJsonPath('data.status', 'reserved');
        $this->patchJson("/api/items/{$item->id}/status", ['status' => 'sold'])
            ->assertStatus(422);
    }

    // ------------------------------------------------------------- pelaporan & siklus

    public function test_warning_appears_after_threshold_of_distinct_reporters(): void
    {
        config(['campus.report_threshold' => 3]);
        $seller = $this->makeUser();
        $item = $this->makeItem($seller);

        foreach (['a', 'b'] as $n) {
            Sanctum::actingAs($this->makeUser("{$n}.mhs.ft24@mail.umy.ac.id"));
            $this->postJson("/api/items/{$item->id}/reports", ['type' => 'penipuan'])->assertCreated();
        }
        Sanctum::actingAs($this->makeUser('viewer.ft24@mail.umy.ac.id'));
        $this->getJson("/api/items/{$item->id}")->assertJsonPath('data.warning', false);

        Sanctum::actingAs($this->makeUser('c.mhs.ft24@mail.umy.ac.id'));
        $this->postJson("/api/items/{$item->id}/reports", ['type' => 'penipuan'])
            ->assertCreated()->assertJsonPath('warning', true);

        // pengunjung (belum login) juga melihat tanda bahaya
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/items')->assertJsonPath('data.0.warning', true);
    }

    public function test_cannot_report_twice_or_report_own_item(): void
    {
        $seller = $this->makeUser();
        $item = $this->makeItem($seller);

        Sanctum::actingAs($seller);
        $this->postJson("/api/items/{$item->id}/reports", ['type' => 'penipuan'])->assertStatus(422);

        Sanctum::actingAs($this->makeUser('budi.fisipol23@mail.umy.ac.id', ['fakultas' => 'fisipol']));
        $this->postJson("/api/items/{$item->id}/reports", ['type' => 'penipuan'])->assertCreated();
        $this->postJson("/api/items/{$item->id}/reports", ['type' => 'penipuan'])->assertStatus(422);
    }

    public function test_extend_after_expiry_resets_post_warning_but_not_profile_count(): void
    {
        config(['campus.report_threshold' => 2]);
        $seller = $this->makeUser();
        $item = $this->makeItem($seller, [
            'listed_at' => now()->subDays(40), 'expires_at' => now()->subDays(10),
        ]);
        $this->report($item, $this->makeUser('a.mhs.ft24@mail.umy.ac.id'), now()->subDays(20));
        $this->report($item, $this->makeUser('b.mhs.ft24@mail.umy.ac.id'), now()->subDays(19));

        Sanctum::actingAs($seller);
        $this->postJson("/api/items/{$item->id}/extend")
            ->assertOk()
            ->assertJsonPath('data.warning', false)           // siklus baru
            ->assertJsonPath('data.is_expired', false);

        $this->getJson('/api/me')->assertJsonPath('user.reports_received', 2); // profil tidak reset
    }

    public function test_extend_while_active_keeps_warning(): void
    {
        config(['campus.report_threshold' => 2]);
        $seller = $this->makeUser();
        $item = $this->makeItem($seller, ['listed_at' => now()->subDays(10), 'expires_at' => now()->addDays(20)]);
        $this->report($item, $this->makeUser('a.mhs.ft24@mail.umy.ac.id'), now()->subDays(5));
        $this->report($item, $this->makeUser('b.mhs.ft24@mail.umy.ac.id'), now()->subDays(4));

        Sanctum::actingAs($seller);
        $this->postJson("/api/items/{$item->id}/extend")->assertOk()->assertJsonPath('data.warning', true);
    }

    // ------------------------------------------------------------- chatbot, WA, wishlist

    public function test_chatbot_answers_from_item_data_and_falls_back(): void
    {
        $this->seed(ChatbotRuleSeeder::class);
        $item = $this->makeItem($this->makeUser());
        Sanctum::actingAs($this->makeUser('budi.fisipol23@mail.umy.ac.id', ['fakultas' => 'fisipol']));

        $this->postJson("/api/items/{$item->id}/chatbot", ['message' => 'Harganya berapa kak?'])
            ->assertOk()->assertJsonPath('matched', true)
            ->assertJsonFragment(['answer' => 'Harga kasar barang ini Rp 150.000 (bisa nego). Harga final disepakati langsung dengan penjual.']);

        $this->postJson("/api/items/{$item->id}/chatbot", ['message' => 'ada garansi resmi?'])
            ->assertOk()->assertJsonPath('fallback', true);
    }

    public function test_whatsapp_link_requires_login_and_hides_number_elsewhere(): void
    {
        $item = $this->makeItem($this->makeUser());

        $this->getJson("/api/items/{$item->id}/whatsapp")->assertUnauthorized();

        Sanctum::actingAs($this->makeUser('budi.fisipol23@mail.umy.ac.id', ['fakultas' => 'fisipol']));
        $this->getJson("/api/items/{$item->id}/whatsapp")
            ->assertOk()
            ->assertJsonPath('url', fn ($url) => str_starts_with($url, 'https://wa.me/6281234567890?text='));

        $this->assertStringNotContainsString('6281234567890', $this->getJson("/api/items/{$item->id}")->getContent());
    }

    public function test_wishlist_marks_deleted_item_unavailable(): void
    {
        $seller = $this->makeUser();
        $item = $this->makeItem($seller);
        $buyer = $this->makeUser('budi.fisipol23@mail.umy.ac.id', ['fakultas' => 'fisipol']);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/wishlist', ['item_id' => $item->id])->assertCreated();
        $this->getJson('/api/wishlist')->assertJsonPath('data.0.available', true);

        Sanctum::actingAs($seller);
        $this->deleteJson("/api/items/{$item->id}")->assertOk();

        Sanctum::actingAs($buyer);
        $this->getJson('/api/wishlist')
            ->assertOk()
            ->assertJsonPath('data.0.available', false);
    }
}
