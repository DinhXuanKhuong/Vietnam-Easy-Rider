<?php

namespace Database\Seeders;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Services\SiteSettings;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocalFixtureSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('LocalFixtureSeeder cannot run in production.');
        }

        $this->seedSettings();
        $this->seedPages();
        $this->seedFaqs();
        $this->seedReviews();
    }

    private function seedSettings(): void
    {
        $settings = [
            'brand' => [
                'site_name' => 'Vietnam Easy Rider',
                'tagline_en' => 'Central Highlands Motorbike Adventures',
                'tagline_vi' => 'Hành trình xe máy Tây Nguyên',
                'logo_media_id' => null,
            ],
            'contact' => [
                'phone' => '+84 772 219 890',
                'email' => 'hello@vietnameasyrider.test',
                'address_en' => 'Buon Ma Thuot, Dak Lak, Vietnam',
                'address_vi' => 'Buôn Ma Thuột, Đắk Lắk, Việt Nam',
                'whatsapp_url' => 'https://wa.me/84772219890',
                'zalo_url' => 'https://zalo.me/84772219890',
                'instagram_url' => 'https://www.instagram.com/vietnam_dalat_easyrider/',
                'facebook_url' => null,
            ],
            'cta' => [
                'primary_label_en' => 'Explore tours',
                'primary_label_vi' => 'Xem các tour',
                'secondary_label_en' => 'Plan your ride',
                'secondary_label_vi' => 'Lên lịch hành trình',
                'booking_note_en' => 'Local fixture data — not for production.',
                'booking_note_vi' => 'Dữ liệu mẫu local — không dùng cho production.',
            ],
            'hero' => [
                'eyebrow_en' => 'Buon Ma Thuot · Central Highlands',
                'eyebrow_vi' => 'Buôn Ma Thuột · Tây Nguyên',
                'headline_en' => 'Motorbike tours from Buon Ma Thuot.',
                'headline_vi' => 'Tour xe máy từ Buôn Ma Thuột.',
                'subheadline_en' => 'Ride coffee highland passes, waterfalls, and coastal roads with local guides.',
                'subheadline_vi' => 'Khám phá đèo cao nguyên, thác nước và cung đường biển cùng hướng dẫn viên bản địa.',
                'image_media_id' => null,
            ],
            'footer' => [
                'about_en' => 'Guided motorbike tours, rentals, and riding lessons from Buon Ma Thuot.',
                'about_vi' => 'Tour xe máy, thuê xe và dạy lái xe tại Buôn Ma Thuột và Tây Nguyên.',
                'copyright_en' => '© Vietnam Easy Rider',
                'copyright_vi' => '© Vietnam Easy Rider',
            ],
            'currency' => [
                'show_usd_reference' => true,
                'vnd_per_usd' => 25000,
            ],
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        app(SiteSettings::class)->invalidate();
    }

    private function seedPages(): void
    {
        $pages = [
            PageKey::Home->value => [
                'en' => [
                    'title' => 'Motorbike tours from Buon Ma Thuot',
                    'summary' => 'Guided Central Highlands rides, motorbike rentals, and riding lessons.',
                    'body' => '<h2>Why ride with local guides</h2><p>Small-group back-road itineraries starting from Buon Ma Thuot.</p>',
                ],
                'vi' => [
                    'title' => 'Tour xe máy từ Buôn Ma Thuột',
                    'summary' => 'Tour xe máy Tây Nguyên có hướng dẫn viên, thuê xe và dạy lái.',
                    'body' => '<h2>Vì sao chọn hướng dẫn viên bản địa</h2><p>Hành trình nhóm nhỏ đi theo các cung đường quê từ Buôn Ma Thuột.</p>',
                ],
            ],
            PageKey::About->value => [
                'en' => [
                    'title' => 'About Vietnam Easy Rider',
                    'summary' => 'Experienced local guides based in Buon Ma Thuot.',
                    'body' => '<h2>Our team</h2><p>We have guided riders across the Central Highlands and coast for over a decade.</p>',
                ],
                'vi' => [
                    'title' => 'Về Vietnam Easy Rider',
                    'summary' => 'Đội ngũ hướng dẫn viên bản địa tại Buôn Ma Thuột.',
                    'body' => '<h2>Đội ngũ của chúng tôi</h2><p>Hơn mười năm đồng hành cùng du khách trên các cung đường Tây Nguyên và duyên hải.</p>',
                ],
            ],
            PageKey::Contact->value => [
                'en' => [
                    'title' => 'Contact Vietnam Easy Rider',
                    'summary' => 'Ask about routes, motorbike rentals, or riding lessons.',
                    'body' => '<p>Share your preferred dates and route ideas and we will reply directly.</p>',
                ],
                'vi' => [
                    'title' => 'Liên hệ Vietnam Easy Rider',
                    'summary' => 'Nhắn cho chúng tôi về lộ trình tour, thuê xe hoặc học lái.',
                    'body' => '<p>Gửi ngày dự kiến và nhu cầu chuyến đi để chúng tôi phản hồi trực tiếp.</p>',
                ],
            ],
            PageKey::Terms->value => [
                'en' => [
                    'title' => 'Terms & Conditions',
                    'summary' => 'Booking, rescheduling, and safety guidelines.',
                    'body' => '<h2>Booking & safety</h2><p>All riders wear certified helmets and follow local traffic regulations.</p>',
                ],
                'vi' => [
                    'title' => 'Điều khoản dịch vụ',
                    'summary' => 'Quy định đặt lịch, thay đổi lịch trình và an toàn.',
                    'body' => '<h2>Đặt lịch & an toàn</h2><p>Mọi hành khách đều đội mũ bảo hiểm đạt chuẩn và tuân thủ luật giao thông.</p>',
                ],
            ],
            PageKey::Privacy->value => [
                'en' => [
                    'title' => 'Privacy Policy',
                    'summary' => 'How we protect inquiry contact details.',
                    'body' => '<h2>Data use</h2><p>Contact details submitted via the inquiry form are used strictly to answer your request.</p>',
                ],
                'vi' => [
                    'title' => 'Chính sách bảo mật',
                    'summary' => 'Cách chúng tôi bảo vệ thông tin liên hệ của khách.',
                    'body' => '<h2>Sử dụng thông tin</h2><p>Thông tin gửi qua biểu mẫu chỉ dùng để phản hồi yêu cầu tư vấn của bạn.</p>',
                ],
            ],
        ];

        foreach ($pages as $pageKey => $translations) {
            $page = Page::query()->firstOrNew(['page_key' => $pageKey]);
            $page->forceFill([
                'status' => PublishStatus::Published,
                'published_at' => $page->published_at ?? now()->subDay(),
            ])->save();

            foreach (Locale::cases() as $locale) {
                $page->translations()->updateOrCreate(
                    ['locale' => $locale->value],
                    $translations[$locale->value],
                );
            }
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            [
                'group' => FaqGroup::Tours->value,
                'sort_order' => 10,
                'en' => [
                    'question' => 'Do I need a motorbike licence for an Easy Rider tour?',
                    'answer' => 'No licence is required when riding pillion behind your guide.',
                ],
                'vi' => [
                    'question' => 'Đi tour Easy Rider có cần bằng lái xe máy không?',
                    'answer' => 'Bạn không cần bằng lái nếu ngồi sau hướng dẫn viên.',
                ],
            ],
            [
                'group' => FaqGroup::Booking->value,
                'sort_order' => 20,
                'en' => [
                    'question' => 'How is luggage carried during multi-day rides?',
                    'answer' => 'Main bags are strapped safely on the rear rack with waterproof covers.',
                ],
                'vi' => [
                    'question' => 'Hành lý được chở như thế nào trong tour nhiều ngày?',
                    'answer' => 'Hành lý được chằng chắc chắn trên giá sau có bọc chống nước.',
                ],
            ],
        ];

        foreach ($faqs as $item) {
            $faq = Faq::query()->firstOrNew([
                'group' => $item['group'],
                'sort_order' => $item['sort_order'],
            ]);
            $faq->forceFill(['is_visible' => true])->save();

            foreach (Locale::cases() as $locale) {
                $faq->translations()->updateOrCreate(
                    ['locale' => $locale->value],
                    $item[$locale->value],
                );
            }
        }
    }

    private function seedReviews(): void
    {
        $review = Review::query()->firstOrNew([
            'display_name' => 'Alex M. (Fixture)',
            'sort_order' => 10,
        ]);
        $review->fill([
            'rating' => 5,
            'source_label' => 'Google Maps',
            'source_url' => 'https://maps.google.com/?cid=1000001',
            'consent_reference' => 'Fixture consent record #01',
            'reviewed_on' => now()->subWeek()->toDateString(),
            'is_featured' => true,
        ]);
        $review->forceFill(['is_visible' => true])->save();

        $review->translations()->updateOrCreate(
            ['locale' => Locale::English->value],
            ['quote' => 'Incredible back-road ride from Buon Ma Thuot to Da Lat with a patient local guide.'],
        );
        $review->translations()->updateOrCreate(
            ['locale' => Locale::Vietnamese->value],
            ['quote' => 'Chuyến đi cung đường quê từ Buôn Ma Thuột đi Đà Lạt rất tuyệt cùng hướng dẫn viên bản địa.'],
        );
    }
}
