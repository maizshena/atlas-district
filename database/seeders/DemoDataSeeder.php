<?php

namespace Database\Seeders;

use App\Models\Artist;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Event::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $venues = $this->createVenues();
            $artists = $this->createArtists();

            foreach ($this->events() as $payload) {
                $venueKey = $payload['venue'];
                $artistKeys = $payload['artists'];
                $categories = $payload['categories'];
                unset($payload['venue'], $payload['artists'], $payload['categories']);

                $event = Event::query()->create([...$payload, 'venue_id' => $venues[$venueKey]->id]);
                $event->artists()->sync(collect($artistKeys)->map(fn (string $key) => $artists[$key]->id)->all());

                foreach ($categories as [$name, $price, $quota, $sold]) {
                    TicketCategory::query()->create([
                        'event_id' => $event->id,
                        'category_name' => $name,
                        'price' => $price,
                        'quota' => $quota,
                        'sold' => $sold,
                    ]);
                }
            }
        });
    }

    private function createVenues(): Collection
    {
        return collect([
            'jis' => ['name' => 'Jakarta International Stadium', 'location' => 'Jl. Raya Bekasi Barat, Jakarta Utara', 'capacity' => 82000, 'rental_price_per_day' => 175000000],
            'gbk' => ['name' => 'Stadion Utama Gelora Bung Karno', 'location' => 'Jl. Pintu Satu Senayan, Jakarta', 'capacity' => 77000, 'rental_price_per_day' => 150000000],
            'arena' => ['name' => 'Indonesia Arena', 'location' => 'Kawasan Gelora Bung Karno, Senayan, Jakarta Pusat', 'capacity' => 16000, 'rental_price_per_day' => 90000000],
            'bcis' => ['name' => 'Beach City International Stadium', 'location' => 'Ancol, Jakarta Utara', 'capacity' => 20000, 'rental_price_per_day' => 80000000],
        ])->map(fn (array $data) => Venue::query()->create($data));
    }

    private function createArtists(): Collection
    {
        return collect([
            'enhypen' => ['name' => 'ENHYPEN', 'bio' => 'Boy group asal Korea Selatan yang membawa tur dunia Blood Saga ke Jakarta.'],
            'bigbang' => ['name' => 'BIGBANG', 'bio' => 'Grup K-pop asal Korea Selatan yang merayakan 20 tahun lewat tur dunia XX : COSMOS.'],
            'westlife' => ['name' => 'Westlife', 'bio' => 'Grup vokal asal Irlandia yang merayakan 25 tahun berkarya.'],
            'maroon5' => ['name' => 'Maroon 5', 'bio' => 'Band pop rock asal Amerika Serikat dengan tur Asia Love Is Like.'],
            'toto' => ['name' => 'TOTO', 'bio' => 'Band rock asal Amerika Serikat yang merayakan 50 tahun sejak terbentuk.'],
            'thescript' => ['name' => 'The Script', 'bio' => 'Band pop rock asal Irlandia dengan tur Man in the Arena.'],
            'thecalling' => ['name' => 'The Calling', 'bio' => 'Band rock asal Amerika Serikat, pembuka konser The Script.'],
            'fforever' => ['name' => 'F✦FOREVER', 'bio' => 'Proyek yang menyatukan Jerry Yan, Van Ness Wu, dan Vic Chou dari F4 dengan Ashin, vokalis Mayday.'],
            'a7x' => ['name' => 'Avenged Sevenfold', 'bio' => 'Band heavy metal asal California, Amerika Serikat.'],
            'isyana' => ['name' => 'Isyana Sarasvati', 'bio' => 'Penyanyi dan musisi asal Indonesia.'],
            'stloco' => ['name' => 'St. Loco', 'bio' => 'Band asal Indonesia.'],
            'iu' => ['name' => 'IU', 'bio' => 'Penyanyi dan aktris asal Korea Selatan.'],
        ])->map(fn (array $data) => Artist::query()->create($data));
    }

    private function at(int $year, int $month, int $day, int $hour = 19, int $minute = 0): Carbon
    {
        return Carbon::create($year, $month, $day, $hour, $minute, 0, 'Asia/Jakarta');
    }

    private function events(): array
    {
        return [
            [
                'venue' => 'arena',
                'artists' => ['fforever'],
                'title' => 'F✦FOREVER 1st World Tour in Jakarta',
                'slug' => 'f-forever-1st-world-tour-jakarta-2026',
                'description' => 'Konser reuni tiga anggota F4 bersama Ashin di Indonesia Arena. Jadwal ditambah menjadi tiga malam berturut-turut setelah tiket dua malam pertama habis. Promotor Color Asia Live.',
                'start_date' => $this->at(2026, 5, 28),
                'end_date' => $this->at(2026, 5, 30, 23),
                'categories' => [
                    ['Super VVIP', 4500000, 300, 300],
                    ['Diamond VIP', 3950000, 600, 600],
                    ['Gold', 2100000, 2500, 2500],
                    ['Silver', 1450000, 4000, 4000],
                    ['Bronze', 1250000, 5000, 5000],
                ],
            ],
            [
                'venue' => 'jis',
                'artists' => ['a7x', 'isyana', 'stloco'],
                'title' => 'Avenged Sevenfold Live in Indonesia',
                'slug' => 'avenged-sevenfold-live-in-indonesia-2026',
                'description' => 'Konser stadion tunggal Avenged Sevenfold di JIS dengan pembuka Isyana Sarasvati dan St. Loco. Promotor Ravel Entertainment.',
                'start_date' => $this->at(2026, 10, 10),
                'end_date' => $this->at(2026, 10, 10, 23),
                'categories' => [
                    ['Festival A', 2550000, 3000, 3000],
                    ['Festival B', 1855000, 6000, 6000],
                    ['CAT 1 Center', 2175000, 2000, 2000],
                    ['CAT 1 Right', 1850000, 2500, 2500],
                    ['CAT 1 Left', 1850000, 2500, 2500],
                    ['CAT 2 Center', 1550000, 3000, 3000],
                    ['CAT 2 Right', 1100000, 3500, 3400],
                    ['CAT 2 Left', 1100000, 3500, 3400],
                    ['CAT 3 Center', 785000, 4000, 3800],
                ],
            ],
            [
                'venue' => 'jis',
                'artists' => ['bigbang'],
                'title' => 'BIGBANG 2026-2027 World Tour XX : COSMOS in Jakarta',
                'slug' => 'bigbang-xx-cosmos-jakarta-2027',
                'description' => 'Konser dua malam BIGBANG di JIS sebagai bagian dari perayaan 20 tahun grup. Promotor PK Entertainment.',
                'start_date' => $this->at(2027, 1, 16),
                'end_date' => $this->at(2027, 1, 17, 22, 30),
                'categories' => [
                    ['Ultimate VIP', 6500000, 500, 500],
                    ['Diamond VIP', 6000000, 800, 800],
                    ['Gold VIP', 5500000, 1500, 1500],
                    ['CAT 1 A & B', 4750000, 3000, 2900],
                ],
            ],
            [
                'venue' => 'gbk',
                'artists' => ['westlife'],
                'title' => 'Westlife 25: The Anniversary World Tour in Jakarta',
                'slug' => 'westlife-25-anniversary-jakarta-2027',
                'description' => 'Konser stadion pertama Westlife di Stadion Utama GBK dengan seluruh tiket kursi bernomor. Tiket habis terjual dalam hitungan jam setelah penjualan dibuka.',
                'start_date' => $this->at(2027, 1, 23),
                'end_date' => $this->at(2027, 1, 23, 22, 30),
                'categories' => [
                    ['VIP Package', 2750000, 600, 600],
                    ['CAT 1 A & B', 2500000, 3000, 3000],
                    ['CAT 2 A & B', 2250000, 4000, 4000],
                    ['CAT 3 A & B', 1850000, 5000, 5000],
                    ['CAT 4 A & B', 1450000, 6000, 6000],
                    ['CAT 5', 1050000, 6000, 6000],
                    ['CAT 6 A & B', 850000, 7000, 7000],
                ],
            ],
            [
                'venue' => 'jis',
                'artists' => ['enhypen'],
                'title' => 'ENHYPEN World Tour Blood Saga in Jakarta',
                'slug' => 'enhypen-blood-saga-jakarta-2027',
                'description' => 'Konser ENHYPEN di JIS, konser perdana mereka setelah perubahan formasi. Tiket duduk bernomor, kecuali VIP berdiri. Promotor PK Entertainment.',
                'start_date' => $this->at(2027, 1, 23),
                'end_date' => $this->at(2027, 1, 23, 22, 30),
                'categories' => [
                    ['VIP A & B (Standing)', 3650000, 1200, 1200],
                    ['CAT 1', 3450000, 2500, 2400],
                    ['CAT 2 A, B & C', 3250000, 4000, 3900],
                    ['CAT 3', 2950000, 5000, 4600],
                    ['CAT 4', 2750000, 5000, 4100],
                    ['CAT 5', 2250000, 6000, 4300],
                    ['CAT 6 A & B', 1850000, 8000, 5200],
                    ['CAT 7 A & B', 1450000, 9000, 5800],
                ],
            ],
            [
                'venue' => 'jis',
                'artists' => ['maroon5'],
                'title' => 'Maroon 5 Asia Tour 2027 in Jakarta',
                'slug' => 'maroon-5-love-is-like-jakarta-2027',
                'description' => 'Maroon 5 kembali ke JIS lewat tur Asia Love Is Like, dipromotori TEM Presents dan Live Nation.',
                'start_date' => $this->at(2027, 2, 5, 19, 30),
                'end_date' => $this->at(2027, 2, 5, 23),
                'categories' => [
                    ['CAT 7 A & B', 1250000, 8000, 5200],
                    ['CAT 6 A & B', 1450000, 8000, 4800],
                    ['CAT 5', 1850000, 6000, 3500],
                    ['CAT 4 A & B', 2050000, 5000, 2900],
                    ['CAT 3', 2250000, 4000, 2300],
                    ['CAT 2', 2550000, 3500, 1900],
                    ['Festival (Standing)', 2750000, 4000, 2600],
                    ['CAT 1', 3500000, 2500, 1700],
                ],
            ],
            [
                'venue' => 'bcis',
                'artists' => ['toto'],
                'title' => 'TOTO 50th Anniversary Tour 2027 Live in Jakarta',
                'slug' => 'toto-50th-anniversary-jakarta-2027',
                'description' => 'Konser perayaan 50 tahun TOTO di Beach City International Stadium, Ancol. Tujuh kategori tiket dari Festival sampai Super VVIP. Promotor Color Asia Live.',
                'start_date' => $this->at(2027, 4, 2, 19, 30),
                'end_date' => $this->at(2027, 4, 2, 23),
                'categories' => [
                    ['Festival', 950000, 3000, 1100],
                    ['Bronze', 1250000, 3000, 900],
                    ['Silver', 1450000, 3000, 800],
                    ['Gold', 2100000, 2000, 500],
                    ['Platinum', 2450000, 1500, 300],
                    ['Diamond VIP', 2950000, 600, 150],
                    ['Super VVIP', 4500000, 200, 60],
                ],
            ],
            [
                'venue' => 'arena',
                'artists' => ['thescript', 'thecalling'],
                'title' => 'The Script Man in the Arena Tour 2027 in Jakarta',
                'slug' => 'the-script-man-in-the-arena-jakarta-2027',
                'description' => 'The Script tampil di Indonesia Arena dengan The Calling sebagai pembuka. Kategori berdiri dan kursi bernomor. Promotor Color Asia Live.',
                'start_date' => $this->at(2027, 4, 3, 19, 30),
                'end_date' => $this->at(2027, 4, 3, 23),
                'categories' => [
                    ['Festival', 950000, 1500, 700],
                    ['Golden Festival', 1300000, 800, 350],
                    ['Golden Festival Priority', 1850000, 400, 180],
                    ['Red (Restricted View)', 750000, 800, 300],
                    ['Bronze', 1050000, 1500, 500],
                    ['Silver', 1250000, 1500, 450],
                    ['Gold', 1650000, 1200, 320],
                    ['Platinum', 2100000, 800, 200],
                    ['Diamond VIP', 2950000, 300, 90],
                ],
            ],
            [
                'venue' => 'jis',
                'artists' => ['iu'],
                'title' => '2027 IU World Tour Concert in Jakarta',
                'slug' => 'iu-world-tour-concert-jakarta-2027',
                'description' => 'Konser dua malam IU di JIS, stadion pertamanya di Indonesia. Promotor iMe Indonesia. Harga dan jadwal penjualan tiket belum diumumkan.',
                'start_date' => $this->at(2027, 5, 8),
                'end_date' => $this->at(2027, 5, 9, 22),
                'categories' => [],
            ],
        ];
    }
}