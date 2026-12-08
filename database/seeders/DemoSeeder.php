<?php

namespace Database\Seeders;

use App\Models\Advert;
use App\Models\Attribute;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Dialog;
use App\Models\Page;
use App\Models\Region;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo data for screenshots and local exploration.
 *
 *   php artisan migrate:fresh --seed --seeder=DemoSeeder
 *   php artisan search:reindex --clear
 *
 * Every demo account uses the password "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->user('Admin', 'admin@demo.test', User::ROLE_ADMIN);
        $this->user('Moderator', 'moderator@demo.test', User::ROLE_MODERATOR);
        $seller = $this->user('Aziz Karimov', 'seller@demo.test');
        $buyer = $this->user('Dilnoza Rahimova', 'buyer@demo.test');

        $regions = $this->regions();
        $categories = $this->categories();

        $adverts = [
            ['cars', 'Chevrolet Cobalt 2022, ideal holatda', 145_000_000, 'chilonzor', '🚗', ['#0ea5e9', '#1e3a8a'], ['Yili' => 2022, 'Yurgani (km)' => 38000, 'Rangi' => 'Oq']],
            ['cars', 'Chevrolet Malibu 2, to‘liq komplektatsiya', 310_000_000, 'yunusobod', '🚙', ['#f97316', '#7c2d12'], ['Yili' => 2020, 'Yurgani (km)' => 64000, 'Rangi' => 'Qora']],
            ['cars', 'BYD Song Plus, elektromobil', 420_000_000, 'samarqand', '🚘', ['#22c55e', '#14532d'], ['Yili' => 2024, 'Yurgani (km)' => 9000, 'Rangi' => 'Kulrang']],
            ['flats', '3 xonali kvartira, metro yonida', 980_000_000, 'chilonzor', '🏢', ['#a855f7', '#3b0764'], ['Xonalar' => 3, 'Maydoni (m²)' => 78.5]],
            ['flats', '2 xonali yangi uy, remont bilan', 720_000_000, 'yunusobod', '🏠', ['#ec4899', '#831843'], ['Xonalar' => 2, 'Maydoni (m²)' => 56]],
            ['phones', 'iPhone 15 Pro, 256 GB, kafolat bilan', 13_500_000, 'yunusobod', '📱', ['#64748b', '#0f172a'], ['Xotira' => '256 GB']],
            ['phones', 'Samsung Galaxy S24, yangi', 11_200_000, 'fargona', '📲', ['#6366f1', '#1e1b4b'], ['Xotira' => '128 GB']],
            ['laptops', 'MacBook Air M3, 16 GB RAM', 17_900_000, 'chilonzor', '💻', ['#14b8a6', '#134e4a'], ['Protsessor' => 'Apple M3']],
            ['laptops', 'Lenovo Legion 5, o‘yin noutbuki', 15_400_000, 'samarqand', '🖥️', ['#ef4444', '#450a0a'], ['Protsessor' => 'AMD Ryzen 7']],
        ];

        $created = [];
        foreach ($adverts as [$category, $title, $price, $region, $emoji, $colors, $values]) {
            $created[] = $this->advert($seller, $categories[$category], $regions[$region], $title, $price, $emoji, $colors, $values);
        }

        // Two adverts waiting for a moderator, so the moderation queue is not empty.
        $this->advert($buyer, $categories['phones'], $regions['chilonzor'], 'Xiaomi Redmi Note 13, qutisi bilan', 3_100_000, '📱', ['#f59e0b', '#78350f'], ['Xotira' => '128 GB'], Advert::STATUS_MODERATION);
        $this->advert($buyer, $categories['cars'], $regions['fargona'], 'Damas 2019, gaz-benzin', 68_000_000, '🚐', ['#84cc16', '#365314'], ['Yili' => 2019, 'Yurgani (km)' => 120000, 'Rangi' => 'Oq'], Advert::STATUS_MODERATION);

        $buyer->favoriteAdverts()->attach([$created[0]->id, $created[5]->id, $created[7]->id]);

        $this->dialog($created[0], $seller, $buyer);
        $this->banner($seller, $categories['cars']->parent_id);
        $this->ticket($buyer, $admin);

        Page::create([
            'title' => 'Sayt haqida',
            'menu_title' => 'Biz haqimizda',
            'slug' => 'about',
            'content' => 'E‘lonlar taxtasi: sotuvchi va xaridorlarni bog‘laydigan platforma.',
            'show_in_menu' => true,
        ]);
    }

    private function user(string $name, string $email, string $role = User::ROLE_USER): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    /** @return array<string, Region> */
    private function regions(): array
    {
        $tashkent = Region::create(['name' => 'Toshkent shahri', 'slug' => 'toshkent']);

        return [
            'chilonzor' => Region::create(['name' => 'Chilonzor', 'slug' => 'chilonzor', 'parent_id' => $tashkent->id]),
            'yunusobod' => Region::create(['name' => 'Yunusobod', 'slug' => 'yunusobod', 'parent_id' => $tashkent->id]),
            'samarqand' => Region::create(['name' => 'Samarqand viloyati', 'slug' => 'samarqand']),
            'fargona' => Region::create(['name' => 'Farg‘ona viloyati', 'slug' => 'fargona']),
        ];
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $transport = $this->category('Transport');
        $realty = $this->category('Ko‘chmas mulk');
        $electronics = $this->category('Elektronika');

        $cars = $this->category('Yengil avtomobillar', $transport);
        $flats = $this->category('Kvartiralar', $realty);
        $phones = $this->category('Telefonlar', $electronics);
        $laptops = $this->category('Noutbuklar', $electronics);

        $this->attribute($cars, 'Yili', Attribute::TYPE_INTEGER, true);
        $this->attribute($cars, 'Yurgani (km)', Attribute::TYPE_INTEGER);
        $this->attribute($cars, 'Rangi', Attribute::TYPE_STRING, false, ['Oq', 'Qora', 'Kulrang', 'Ko‘k']);
        $this->attribute($flats, 'Xonalar', Attribute::TYPE_INTEGER, true);
        $this->attribute($flats, 'Maydoni (m²)', Attribute::TYPE_FLOAT);
        $this->attribute($phones, 'Xotira', Attribute::TYPE_STRING, false, ['64 GB', '128 GB', '256 GB', '512 GB']);
        $this->attribute($laptops, 'Protsessor', Attribute::TYPE_STRING);

        return compact('cars', 'flats', 'phones', 'laptops');
    }

    private function category(string $name, ?Category $parent = null): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'parent_id' => $parent?->id,
        ]);
    }

    private function attribute(Category $category, string $name, string $type, bool $required = false, ?array $variants = null): void
    {
        static $sort = 0;

        Attribute::create([
            'category_id' => $category->id,
            'name' => $name,
            'type' => $type,
            'required' => $required,
            'variants' => $variants,
            'sort' => $sort++,
        ]);
    }

    private function advert(User $owner, Category $category, Region $region, string $title, int $price, string $emoji, array $colors, array $values, string $status = Advert::STATUS_ACTIVE): Advert
    {
        $advert = Advert::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'title' => $title,
            'price' => $price,
            'address' => $region->name,
            'content' => "Sotiladi: {$title}. Holati yaxshi, hujjatlari joyida. Qo‘ng‘iroq qiling yoki sayt orqali yozing.",
            'status' => $status,
            'published_at' => $status === Advert::STATUS_ACTIVE ? now() : null,
            'expires_at' => $status === Advert::STATUS_ACTIVE ? now()->addDays(30) : null,
        ]);

        foreach ($category->attributes as $attribute) {
            if (array_key_exists($attribute->name, $values)) {
                $advert->values()->create(['attribute_id' => $attribute->id, 'value' => (string) $values[$attribute->name]]);
            }
        }

        foreach ([0, 1] as $variant) {
            $advert->photos()->create([
                'file' => $this->illustration("adverts/demo/{$advert->id}-{$variant}.svg", $emoji, $variant ? array_reverse($colors) : $colors, 800, 600),
            ]);
        }

        return $advert;
    }

    private function dialog(Advert $advert, User $seller, User $buyer): void
    {
        $dialog = Dialog::create([
            'advert_id' => $advert->id,
            'user_id' => $seller->id,
            'client_id' => $buyer->id,
        ]);

        foreach ([
            [$buyer, 'Assalomu alaykum! Mashina hali sotuvdami?'],
            [$seller, 'Va alaykum assalom, ha, sotuvda. Ko‘rishga qachon kela olasiz?'],
            [$buyer, 'Ertaga soat 18:00 da Chilonzorda bo‘lsa bo‘ladimi?'],
            [$seller, 'Bo‘ladi, kelishdik. Manzilni yozib yuboraman.'],
        ] as [$author, $text]) {
            $dialog->messages()->create(['user_id' => $author->id, 'message' => $text]);
        }
    }

    private function banner(User $owner, int $categoryId): void
    {
        $file = 'banners/demo/auto-728x90.svg';
        Storage::disk('public')->put($file, <<<'SVG'
            <svg xmlns="http://www.w3.org/2000/svg" width="728" height="90" viewBox="0 0 728 90">
              <defs><linearGradient id="g" x1="0" x2="1"><stop offset="0" stop-color="#1e3a8a"/><stop offset="1" stop-color="#0ea5e9"/></linearGradient></defs>
              <rect width="728" height="90" rx="10" fill="url(#g)"/>
              <text x="28" y="58" font-family="Helvetica, Arial, sans-serif" font-size="30" font-weight="700" fill="#fff">🚗 AvtoSalon: kredit 0% boshlang‘ich to‘lov</text>
            </svg>
            SVG);

        Banner::create([
            'user_id' => $owner->id,
            'category_id' => $categoryId,
            'name' => 'AvtoSalon kredit',
            'url' => 'https://example.com',
            'format' => '728x90',
            'file' => $file,
            'status' => Banner::STATUS_ACTIVE,
            'published_at' => now(),
            'expires_at' => now()->addDays(14),
        ]);
    }

    private function ticket(User $author, User $admin): void
    {
        $ticket = Ticket::create([
            'user_id' => $author->id,
            'subject' => 'E‘lonim moderatsiyadan o‘tmayapti',
            'content' => 'Redmi telefon e‘loni ikki kundan beri moderatsiyada turibdi.',
        ]);

        $ticket->messages()->create(['user_id' => $admin->id, 'message' => 'Salom! Bugun ko‘rib chiqamiz, rasmlar sifatini tekshiryapmiz.']);
    }

    private function illustration(string $path, string $emoji, array $colors, int $width, int $height): string
    {
        [$from, $to] = $colors;
        $size = (int) ($height * 0.45);

        Storage::disk('public')->put($path, <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}">
              <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$from}"/><stop offset="1" stop-color="{$to}"/></linearGradient></defs>
              <rect width="{$width}" height="{$height}" fill="url(#g)"/>
              <circle cx="{$width}" cy="0" r="{$height}" fill="#fff" opacity="0.08"/>
              <text x="50%" y="54%" text-anchor="middle" dominant-baseline="middle" font-size="{$size}">{$emoji}</text>
            </svg>
            SVG);

        return $path;
    }
}
