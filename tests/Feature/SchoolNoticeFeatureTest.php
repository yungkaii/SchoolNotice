<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\Event;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolNoticeFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_homepage_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('School');
        $response->assertSee('Notice');
        $response->assertSee('SMKN 1 CIOMAS');
        $response->assertDontSee('LOGIN PETUGAS');
    }

    public function test_news_ticker_running_text_renders_on_public_pages(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('KABAR TERBARU');
        $response->assertSee('ticker-track');

        $latestNews = News::published()->first();
        if ($latestNews) {
            $response->assertSee($latestNews->title);
        }
    }

    public function test_public_announcements_index_and_detail_render(): void
    {
        $response = $this->get('/pengumuman');
        $response->assertStatus(200);
        $response->assertSee('Pengumuman');

        $announcement = Announcement::first();
        if ($announcement) {
            $showResponse = $this->get('/pengumuman/'.$announcement->slug);
            $showResponse->assertStatus(200);
            $showResponse->assertSee($announcement->title);
        }
    }

    public function test_public_events_index_and_detail_render(): void
    {
        $response = $this->get('/event');
        $response->assertStatus(200);
        $response->assertSee('Event');

        $event = Event::first();
        if ($event) {
            $showResponse = $this->get('/event/'.$event->slug);
            $showResponse->assertStatus(200);
            $showResponse->assertSee($event->title);
        }
    }

    public function test_public_news_index_and_detail_render(): void
    {
        $response = $this->get('/berita');
        $response->assertStatus(200);
        $response->assertSee('Berita');

        $news = News::first();
        if ($news) {
            $showResponse = $this->get('/berita/'.$news->slug);
            $showResponse->assertStatus(200);
            $showResponse->assertSee($news->title);
        }
    }

    public function test_public_achievements_page_renders(): void
    {
        $response = $this->get('/prestasi');
        $response->assertStatus(200);
        $response->assertSee('Prestasi');
    }

    public function test_login_page_renders_without_navbar_and_footer(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Akun Admin');
        $response->assertSee('KEMBALI KE BERANDA');
        $response->assertDontSee('SISTEM INFORMASI AKTIF');
        $response->assertDontSee('Kanal Utama');
        $response->assertDontSee('KONSENTRASI KEAHLIAN');
    }

    public function test_admin_login_url_renders_login_page(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Akun Admin');
        $response->assertSee('KEMBALI KE BERANDA');
        $response->assertDontSee('SISTEM INFORMASI AKTIF');
    }

    public function test_guest_is_redirected_from_admin_dashboard_to_login(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_login_and_access_dashboard(): void
    {
        $loginResponse = $this->post('/login', [
            'email' => 'admin@schoolnotice.test',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect('/admin/dashboard');

        $user = User::where('email', 'admin@schoolnotice.test')->first();
        $dashboardResponse = $this->actingAs($user)->get('/admin/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Ringkasan');
    }

    public function test_admin_can_view_crud_index_pages(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();

        $this->actingAs($user)->get('/admin/pengumuman')->assertStatus(200)->assertSee('Kelola Pengumuman');
        $this->actingAs($user)->get('/admin/event')->assertStatus(200)->assertSee('Kelola Acara');
        $this->actingAs($user)->get('/admin/berita')->assertStatus(200)->assertSee('Kelola Berita Sekolah');
        $this->actingAs($user)->get('/admin/prestasi')->assertStatus(200)->assertSee('Kelola Prestasi Siswa');
        $this->actingAs($user)->get('/admin/kategori')->assertStatus(200)->assertSee('Kelola Kategori');
        $this->actingAs($user)->get('/admin/users')->assertStatus(200)->assertSee('Kelola Pengguna');
    }

    public function test_admin_can_create_new_category(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();

        $categoryName = 'Kategori Uji '.rand(1000, 9999);
        $response = $this->actingAs($user)->post('/admin/kategori', [
            'name' => $categoryName,
            'description' => 'Deskripsi kategori untuk automated test',
        ]);

        $response->assertRedirect(route('admin.kategori.index'));
        $this->assertDatabaseHas('categories', ['name' => $categoryName]);
    }

    public function test_announcement_automatically_archives_when_expired(): void
    {
        $category = Category::first();

        $expiredAnnouncement = Announcement::create([
            'title' => 'Pengumuman Telah Kedaluwarsa Uji',
            'category_id' => $category->id,
            'content' => 'Konten pengumuman kedaluwarsa',
            'published_at' => now()->subDays(5)->toDateString(),
            'expired_at' => now()->subDay()->toDateString(),
            'status' => 'published',
        ]);

        $activeAnnouncement = Announcement::create([
            'title' => 'Pengumuman Masih Aktif Uji',
            'category_id' => $category->id,
            'content' => 'Konten pengumuman aktif',
            'published_at' => now()->subDay()->toDateString(),
            'expired_at' => now()->addDay()->toDateString(),
            'status' => 'published',
        ]);

        $this->assertTrue($expiredAnnouncement->is_expired);
        $this->assertFalse($activeAnnouncement->is_expired);

        $activeTitles = Announcement::active()->pluck('title')->all();
        $this->assertContains('Pengumuman Masih Aktif Uji', $activeTitles);
        $this->assertNotContains('Pengumuman Telah Kedaluwarsa Uji', $activeTitles);

        $archivedTitles = Announcement::archived()->pluck('title')->all();
        $this->assertContains('Pengumuman Telah Kedaluwarsa Uji', $archivedTitles);
        $this->assertNotContains('Pengumuman Masih Aktif Uji', $archivedTitles);

        // Pengunjung umum hanya melihat pengumuman aktif dan tidak melihat arsip/berakhir
        $indexResponse = $this->get('/pengumuman');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Pengumuman Masih Aktif Uji');
        $indexResponse->assertDontSee('Pengumuman Telah Kedaluwarsa Uji');
        $indexResponse->assertDontSee('Arsip / Berakhir');

        // Pengunjung umum diblokir 404 jika membuka URL pengumuman kedaluwarsa
        $this->get('/pengumuman/'.$expiredAnnouncement->slug)->assertStatus(404);
        $this->get('/pengumuman/'.$activeAnnouncement->slug)->assertStatus(200);
    }

    public function test_admin_can_republish_expired_announcement(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();
        $category = Category::first();

        // Buat pengumuman kedaluwarsa
        $expiredAnnouncement = Announcement::create([
            'title' => 'Pengumuman Kedaluwarsa Mau Ditayangkan Lagi',
            'category_id' => $category->id,
            'content' => 'Konten pengumuman kedaluwarsa',
            'published_at' => now()->subDays(10)->toDateString(),
            'expired_at' => now()->subDay()->toDateString(),
            'status' => 'expired',
        ]);

        $this->assertTrue($expiredAnnouncement->is_expired);

        // Admin mengubah status ke 'published' tanpa mengisi expired_at baru (atau membiarkan tanggal lama)
        $response = $this->actingAs($user)->put(route('admin.pengumuman.update', $expiredAnnouncement), [
            'title' => 'Pengumuman Kedaluwarsa Mau Ditayangkan Lagi',
            'category_id' => $category->id,
            'content' => 'Konten pengumuman kedaluwarsa',
            'published_at' => now()->subDays(10)->toDateString(),
            'expired_at' => now()->subDay()->toDateString(),
            'status' => 'published',
        ]);

        $response->assertRedirect(route('admin.pengumuman.index'));

        $expiredAnnouncement->refresh();
        // Tanggal kedaluwarsa lama otomatis dikosongkan sehingga status aktif
        $this->assertNull($expiredAnnouncement->expired_at);
        $this->assertSame('published', $expiredAnnouncement->status);
        $this->assertFalse($expiredAnnouncement->is_expired);

        // Dan pengumuman langsung dapat dilihat oleh publik
        $this->get('/pengumuman/'.$expiredAnnouncement->slug)->assertStatus(200);
        $this->get('/pengumuman')->assertSee('Pengumuman Kedaluwarsa Mau Ditayangkan Lagi');
    }

    public function test_announcement_slug_is_preserved_when_title_is_updated(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();
        $category = Category::first();

        $announcement = Announcement::create([
            'title' => 'Judul Pengumuman Awal Yang Unik',
            'category_id' => $category->id,
            'content' => 'Konten pengumuman untuk tes slug tetap',
            'published_at' => now()->toDateString(),
            'status' => 'published',
        ]);

        $originalSlug = $announcement->slug;
        $this->assertSame('judul-pengumuman-awal-yang-unik', $originalSlug);
        $this->get('/pengumuman/'.$originalSlug)->assertStatus(200);

        // Update judul
        $response = $this->actingAs($user)->put(route('admin.pengumuman.update', $announcement), [
            'title' => 'Judul Pengumuman Telah Diubah Admin',
            'category_id' => $category->id,
            'content' => 'Konten pengumuman untuk tes slug tetap',
            'published_at' => now()->toDateString(),
            'status' => 'published',
        ]);

        $response->assertRedirect(route('admin.pengumuman.index'));

        $announcement->refresh();
        $this->assertSame('Judul Pengumuman Telah Diubah Admin', $announcement->title);
        $this->assertSame($originalSlug, $announcement->slug, 'Slug pengumuman tidak boleh berubah saat judul diubah agar tautan yang dibagikan tidak rusak');

        // Tautan lama tetap bisa dibuka
        $showResponse = $this->get('/pengumuman/'.$originalSlug);
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Judul Pengumuman Telah Diubah Admin');
    }

    public function test_duplicate_announcement_title_fails_validation_with_friendly_message(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();
        $category = Category::first();

        $existing = Announcement::first();

        // Mencoba membuat pengumuman baru dengan judul yang sama persis
        $response = $this->actingAs($user)->from(route('admin.pengumuman.create'))->post(route('admin.pengumuman.store'), [
            'title' => $existing->title,
            'category_id' => $category->id,
            'content' => 'Konten pengumuman duplikat',
            'published_at' => now()->toDateString(),
            'status' => 'published',
        ]);

        $response->assertRedirect(route('admin.pengumuman.create'));
        $response->assertSessionHasErrors(['title']);
        $this->assertSame(
            'Judul pengumuman sudah digunakan, silakan gunakan judul lain.',
            session('errors')->first('title')
        );
    }

    public function test_event_slug_is_preserved_on_update_and_duplicate_title_fails_validation(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();

        $event = Event::create([
            'title' => 'Acara Awal Yang Unik 2026',
            'description' => 'Deskripsi event uji',
            'event_date' => now()->addDays(5)->toDateString(),
            'start_time' => '08:00',
            'location' => 'Aula Utama',
            'person_in_charge' => 'Bpk. Guru',
            'status' => 'upcoming',
        ]);

        $originalSlug = $event->slug;
        $this->assertSame('acara-awal-yang-unik-2026', $originalSlug);

        // Edit judul event
        $response = $this->actingAs($user)->put(route('admin.event.update', $event), [
            'title' => 'Acara Telah Berganti Nama Baru',
            'description' => 'Deskripsi event uji',
            'event_date' => now()->addDays(5)->toDateString(),
            'start_time' => '08:00',
            'location' => 'Aula Utama',
            'person_in_charge' => 'Bpk. Guru',
            'status' => 'upcoming',
        ]);

        $response->assertRedirect(route('admin.event.index'));
        $event->refresh();
        $this->assertSame('Acara Telah Berganti Nama Baru', $event->title);
        $this->assertSame($originalSlug, $event->slug, 'Slug event harus tetap sama agar tautan lama tidak rusak');
        $this->get('/event/'.$originalSlug)->assertStatus(200);

        // Validasi judul duplikat
        $dupResponse = $this->actingAs($user)->from(route('admin.event.create'))->post(route('admin.event.store'), [
            'title' => $event->title,
            'description' => 'Deskripsi event duplikat',
            'event_date' => now()->addDays(5)->toDateString(),
            'start_time' => '08:00',
            'location' => 'Aula Utama',
            'person_in_charge' => 'Bpk. Guru',
            'status' => 'upcoming',
        ]);

        $dupResponse->assertRedirect(route('admin.event.create'));
        $dupResponse->assertSessionHasErrors(['title']);
        $this->assertSame(
            'Judul event sudah digunakan, silakan gunakan judul lain.',
            session('errors')->first('title')
        );
    }

    public function test_news_slug_is_preserved_on_update_and_duplicate_title_fails_validation(): void
    {
        $user = User::where('email', 'admin@schoolnotice.test')->first();
        $category = Category::first();

        $news = News::create([
            'title' => 'Warta Berita Sekolah Pertama Unik',
            'category_id' => $category->id,
            'author_id' => $user->id,
            'content' => 'Isi berita pengujian',
            'published_at' => now()->toDateString(),
        ]);

        $originalSlug = $news->slug;
        $this->assertSame('warta-berita-sekolah-pertama-unik', $originalSlug);

        // Edit judul berita
        $response = $this->actingAs($user)->put(route('admin.berita.update', $news), [
            'title' => 'Warta Berita Sekolah Telah Diperbarui Judulnya',
            'category_id' => $category->id,
            'content' => 'Isi berita pengujian',
            'published_at' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('admin.berita.index'));
        $news->refresh();
        $this->assertSame('Warta Berita Sekolah Telah Diperbarui Judulnya', $news->title);
        $this->assertSame($originalSlug, $news->slug, 'Slug berita harus tetap sama agar tautan lama tidak rusak');
        $this->get('/berita/'.$originalSlug)->assertStatus(200);

        // Validasi judul duplikat
        $dupResponse = $this->actingAs($user)->from(route('admin.berita.create'))->post(route('admin.berita.store'), [
            'title' => $news->title,
            'category_id' => $category->id,
            'content' => 'Isi berita duplikat',
            'published_at' => now()->toDateString(),
        ]);

        $dupResponse->assertRedirect(route('admin.berita.create'));
        $dupResponse->assertSessionHasErrors(['title']);
        $this->assertSame(
            'Judul berita sudah digunakan, silakan gunakan judul lain.',
            session('errors')->first('title')
        );
    }
}
