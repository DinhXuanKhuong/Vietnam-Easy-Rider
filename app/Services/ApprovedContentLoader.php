<?php

namespace App\Services;

use App\Actions\ArticlePublication;
use App\Actions\LessonServicePublication;
use App\Actions\ManageRentalDraft;
use App\Actions\ManageReview;
use App\Actions\RentalPublication;
use App\Actions\StoreMedia;
use App\Actions\TourPublication;
use App\Enums\AdminRole;
use App\Enums\FaqGroup;
use App\Enums\LessonPriceUnit;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PriceUnit;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Faq;
use App\Models\LessonService;
use App\Models\Media;
use App\Models\MediaTranslation;
use App\Models\Page;
use App\Models\Region;
use App\Models\Rental;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourDay;
use App\Models\TourStop;
use App\Models\User;
use App\Support\PriceFormatter;
use App\Support\PublicCache;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ApprovedContentLoader
{
    public function __construct(
        private readonly StoreMedia $storeMedia,
        private readonly TourPublication $tourPublication,
        private readonly RentalPublication $rentalPublication,
        private readonly LessonServicePublication $lessonServicePublication,
        private readonly ArticlePublication $articlePublication,
        private readonly ManageReview $manageReview,
        private readonly PublicCache $cache,
    ) {}

    /** @return array<string, mixed> */
    public function load(User $owner, ?string $mediaDirectory = null, bool $buonMaThuotRoutesOnly = false): array
    {
        if ($owner->admin_role !== AdminRole::Owner && ! $owner->is_admin) {
            throw new RuntimeException('ApprovedContentLoader requires an Owner admin account.');
        }

        $mediaDir = $mediaDirectory ?? base_path('docs/ui-preview/media');
        if (! is_dir($mediaDir)) {
            throw new RuntimeException("Owner media directory not found: {$mediaDir}");
        }

        if ($buonMaThuotRoutesOnly) {
            $summary = DB::transaction(function () use ($owner, $mediaDir): array {
                $media = $this->syncMedia($owner, $mediaDir, ['da_lat', 'waterfall', 'overlook_riders']);
                $region = $this->upsertRegion('central-highlands', 'tay-nguyen', 'Central Highlands', 'Tây Nguyên', 10);
                $multiDay = $this->upsertTourCategory('multi-day-easy-rider', 'tour-nhieu-ngay', 'Multi-Day Easy Rider', 'Tour Nhiều Ngày', 10);
                $dayTours = $this->upsertTourCategory('day-tours', 'tour-trong-ngay', 'Day Tours', 'Tour Trong Ngày', 20);

                $daLat = $this->syncDaLatTour($owner, $region, $multiDay, $media);
                $countryside = $this->syncCountrysideTour($owner, $region, $dayTours, $media);

                return $this->tourCounts([$daLat, $countryside], $media);
            });

            $this->cache->bump('tours');
            $this->cache->bump('sitemap');

            return $summary;
        }

        $media = $this->syncMedia($owner, $mediaDir);
        $this->syncSettings($media);
        $taxonomies = $this->syncTaxonomies();
        $tours = $this->syncTours($owner, $media, $taxonomies);
        $rentals = $this->syncRentals($owner, $media);
        $lesson = $this->syncLessonService($owner, $media);
        $pages = $this->syncPages();
        $faqs = $this->syncFaqs($tours['da_lat']);
        $article = $this->syncArticle($owner, $media, $taxonomies['article_category'], $tours['da_lat']);
        $review = $this->syncReview($owner);

        $this->invalidateAllCaches();

        return [
            ...$this->tourCounts($tours['items'], $media),
            'published_rentals' => array_map(fn (Rental $rental): int => $rental->id, $rentals),
            'published_lesson_id' => $lesson->id,
            'published_pages' => $pages['published'],
            'draft_pages' => $pages['draft'],
            'visible_faqs' => $faqs,
            'article_id' => $article->id,
            'article_published' => $article->status === PublishStatus::Published,
            'review_id' => $review->id,
        ];
    }

    /** @return list<string> English slugs created by this import. */
    public function loadMultiDayCollection(User $owner, string $mediaDir): array
    {
        if ($owner->admin_role !== AdminRole::Owner || ! $owner->is_active) {
            throw new RuntimeException('Loading the multi-day collection requires an active Owner.');
        }
        $collection = require database_path('content/multi-day-tours.php');
        $specs = collect($collection['tours'])->reject(fn (array $spec) => Tour::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $spec['slugs'][0]))
            ->exists());
        if ($specs->isEmpty()) {
            return [];
        }

        $media = $this->syncMedia($owner, $mediaDir, ['da_lat', 'waterfall', 'overlook_riders', 'nha_trang', 'hoi_an', 'saigon', 'mui_ne', 'mang_den', 'hue', 'pleiku', 'kon_tum', 'lak_lake', 'hai_van', 'cat_tien']);

        return DB::transaction(function () use ($owner, $collection, $specs, $media): array {
            $region = $this->upsertRegion('central-highlands', 'tay-nguyen', 'Central Highlands', 'Tây Nguyên', 10);
            $category = $this->upsertTourCategory('multi-day-easy-rider', 'tour-nhieu-ngay', 'Multi-Day Easy Rider', 'Tour Nhiều Ngày', 10);
            $created = [];

            foreach ($specs as $spec) {
                $days = [];
                $previous = 'bmt';
                $finalDay = count($spec['days']);
                foreach ($spec['days'] as $index => [$place, $km, $minutes, $photo, $enTitle, $enBody, $viTitle, $viBody]) {
                    $dayNumber = $index + 1;
                    $overnight = $dayNumber < $finalDay;
                    $days[] = [
                        'day_number' => $dayNumber,
                        'distance_km' => $km,
                        'riding_minutes' => $minutes,
                        'media_id' => $photo === null ? null : $media[$photo]->id,
                        'en' => [
                            'origin' => $collection['places'][$previous][0],
                            'destination' => $collection['places'][$place][0],
                            'title' => $enTitle,
                            'description' => $enBody,
                            'accommodation' => $overnight ? 'Overnight here, property to be confirmed' : 'Tour finishes here',
                        ],
                        'vi' => [
                            'origin' => $collection['places'][$previous][1],
                            'destination' => $collection['places'][$place][1],
                            'title' => $viTitle,
                            'description' => $viBody,
                            'accommodation' => $overnight ? 'Nghỉ đêm tại đây, chỗ ở sẽ xác nhận' : 'Kết thúc tour tại đây',
                        ],
                    ];
                    $previous = $place;
                }

                $translations = [];
                foreach (Locale::cases() as $index => $locale) {
                    [$title, $summary, $highlights, $extension] = $spec[$locale->value];
                    $translations[$locale->value] = [
                        'title' => $title,
                        'slug' => $spec['slugs'][$index],
                        'excerpt' => $summary,
                        'body' => $summary.' '.($locale === Locale::English
                            ? 'Use the itinerary to choose the pace, overnight stops and riding format that suit your group.'
                            : 'Tham khảo lịch trình để chọn nhịp đi, nơi nghỉ và hình thức phù hợp với nhóm của bạn.'),
                        'start_location' => $collection['places']['bmt'][$index],
                        'end_location' => $collection['places'][$previous][$index],
                        'highlights' => $highlights,
                        'extension' => $extension,
                        'meta_title' => $title.' | Vietnam Easy Rider',
                        'meta_description' => $summary,
                    ];
                }

                $slug = $spec['slugs'][0];
                $tour = $this->upsertTour($slug, [
                    'region_id' => $region->id,
                    'tour_category_id' => $category->id,
                    'duration_days' => $finalDay,
                    'duration_nights' => $finalDay - 1,
                    'max_duration_days' => $finalDay + 1,
                    'price_vnd' => null,
                    'price_usd' => null,
                    'price_unit' => PriceUnit::Person,
                    'quote_only' => true,
                    'easy_rider' => true,
                    'self_riding' => true,
                    'is_featured' => true,
                ], $media[$spec['cover']], [], $translations, $days, [], onlyNew: true);
                if ($tour === null) {
                    continue;
                }
                $this->tourPublication->publish($owner, $tour);
                $created[] = $slug;
            }

            DB::afterCommit(fn () => $this->cache->bump('sitemap'));

            return $created;
        });
    }

    /** @return list<string> */
    public function loadRentalFleet(User $owner): array
    {
        if (! $owner->isOwner()) {
            throw new RuntimeException('Loading the rental fleet requires an active Owner.');
        }

        $manage = app(ManageRentalDraft::class);
        $vndPerUsd = app(PriceFormatter::class)->vndPerUsd();
        $fleet = require database_path('content/rental-fleet.php');
        $mediaCatalog = [];
        foreach ($fleet as $slug => [$name]) {
            $mediaCatalog[$slug] = [
                'file' => $slug.'.webp',
                'mime' => 'image/webp',
                'en' => $name.' rental motorbike',
                'vi' => 'Xe cho thuê '.$name,
            ];
        }
        $covers = $this->syncMediaCatalog($owner, database_path('content/rental-media'), $mediaCatalog);

        foreach ($fleet as $slug => [$name, $engine, $usd, $transmission, $type]) {
            $rental = Rental::query()->whereHas('translations', fn ($query) => $query
                ->where('locale', Locale::English->value)->where('slug', $slug))->first();
            $data = $rental ? $manage->formData($rental) : [];
            $data['price_usd'] ??= $usd;
            if (! $rental || $rental->price_vnd === null || $rental->price_vnd_estimated) {
                $data['price_vnd'] = (int) round($data['price_usd'] * $vndPerUsd);
                $data['price_vnd_estimated'] = true;
            }
            $data['engine_cc'] ??= $engine;
            $data['transmission'] ??= $transmission;
            $data['bike_type'] ??= $type;
            $data['cover_media_id'] = $covers[$slug]->id;
            $data['en'] = [
                ...($data['en'] ?? []),
                'title' => $name,
                'slug' => $slug,
                'excerpt' => "Rent the {$name} by the day in Buon Ma Thuot.",
                'body' => "Ask our team about dates and pickup in Buon Ma Thuot for your {$name} rental.",
                'specifications' => "Engine: {$engine}cc",
                'meta_title' => "{$name} Rental in Buon Ma Thuot",
                'meta_description' => "View the daily rate for the {$name} and ask Buon Ma Thuot Easy Rider about rental availability.",
            ];
            $data['vi'] = [
                ...($data['vi'] ?? []),
                'title' => $name,
                'slug' => $data['vi']['slug'] ?? 'thue-xe-'.$slug,
                'excerpt' => "Thuê xe {$name} theo ngày tại Buôn Ma Thuột.",
                'body' => "Liên hệ để xác nhận ngày thuê và điểm nhận xe {$name} tại Buôn Ma Thuột.",
                'specifications' => "Dung tích động cơ: {$engine} cc",
                'meta_title' => "Thuê xe {$name} tại Buôn Ma Thuột",
                'meta_description' => "Xem giá thuê theo ngày của {$name} và hỏi Buon Ma Thuot Easy Rider về tình trạng xe.",
            ];

            DB::transaction(function () use ($manage, $owner, $rental, $data): void {
                if ($rental?->status === PublishStatus::Published) {
                    $manage->updatePublished($owner, $rental, $data);

                    return;
                }

                $saved = $manage->save($owner, $data, $rental);
                $this->rentalPublication->publish($owner, $saved);
            });
        }

        return array_keys($fleet);
    }

    /**
     * @param  list<string>|null  $only
     * @return array<string, Media>
     */
    private function syncMedia(User $owner, string $mediaDir, ?array $only = null): array
    {
        $catalog = [
            'logo' => [
                'file' => 'vietnam-easy-rider-logo.png',
                'mime' => 'image/png',
                'en' => 'Vietnam Easy Rider emblem logo',
                'vi' => 'Biểu trưng thương hiệu Vietnam Easy Rider',
            ],
            'hero' => [
                'file' => 'vintage-easy-rider-hero.webp',
                'mime' => 'image/webp',
                'en' => 'Archival photograph of original Vietnam Easy Rider guides cruising side-by-side with travellers on classic motorbikes',
                'vi' => 'Ảnh tư liệu các hướng dẫn viên Vietnam Easy Rider nguyên bản đồng hành cùng du khách trên những chiếc xe máy cổ điển',
            ],
            'da_lat' => [
                'file' => 'da-lat-fields.webp',
                'mime' => 'image/webp',
                'en' => 'Terraced farmland and pine hills along the Buon Ma Thuot to Da Lat motorbike route',
                'vi' => 'Ruộng bậc thang và đồi thông trên cung đường xe máy Buôn Ma Thuột đi Đà Lạt',
            ],
            'waterfall' => [
                'file' => 'highland-waterfall.webp',
                'mime' => 'image/webp',
                'en' => 'Dray Nur waterfall cascading over basalt cliffs near Buon Ma Thuot',
                'vi' => 'Thác Dray Nur đổ nước qua vách đá bazan gần Buôn Ma Thuột',
            ],
            'overlook_riders' => [
                'file' => 'riders-at-overlook.webp',
                'mime' => 'image/webp',
                'en' => 'Easy Rider guides and travellers pausing at a highland valley viewpoint',
                'vi' => 'Hướng dẫn viên Easy Rider và du khách dừng chân ngắm thung lũng cao nguyên',
            ],
            'nha_trang' => [
                'file' => 'nha-trang-coast.webp',
                'mime' => 'image/webp',
                'en' => 'Turquoise coastline descending from the Central Highlands to Nha Trang',
                'vi' => 'Bờ biển xanh ngọc khi đổ đèo từ Tây Nguyên xuống Nha Trang',
            ],
            'hoi_an' => [
                'file' => 'hoi-an-river.webp',
                'mime' => 'image/webp',
                'en' => 'Thu Bon riverfront in Hoi An at the finish of the Ho Chi Minh trail ride',
                'vi' => 'Bờ sông Thu Bồn tại Hội An ở chặng cuối hành trình đường Trường Sơn',
            ],
            'crf300l' => [
                'file' => 'honda-crf300l.webp',
                'mime' => 'image/webp',
                'en' => 'Honda CRF300L dual-sport motorbike prepared for Central Highlands touring',
                'vi' => 'Xe côn tay địa hình Honda CRF300L sẵn sàng cho hành trình Tây Nguyên',
            ],
            'air_blade' => [
                'file' => 'honda-air-blade.webp',
                'mime' => 'image/webp',
                'en' => 'Honda Air Blade automatic scooter for Buon Ma Thuot city and lake rides',
                'vi' => 'Xe tay ga Honda Air Blade phù hợp di chuyển tại Buôn Ma Thuột và vùng lân cận',
            ],
            'scooter_road' => [
                'file' => 'scooter-on-road.webp',
                'mime' => 'image/webp',
                'en' => 'Rider practising motorbike control on a quiet paved highland road',
                'vi' => 'Học viên thực hành điều khiển xe máy trên cung đường nhựa vắng xe tại cao nguyên',
            ],
        ];

        if ($only !== null) {
            $catalog['pleiku'] = [
                'file' => 'pleiku-tour.webp', 'mime' => 'image/webp',
                'en' => 'Bien Ho lake near Pleiku', 'vi' => 'Biển Hồ gần Pleiku',
            ];
            $catalog['kon_tum'] = [
                'file' => 'kon-tum-tour.webp', 'mime' => 'image/webp',
                'en' => 'Wooden cathedral in Kon Tum', 'vi' => 'Nhà thờ gỗ Kon Tum',
            ];
            $catalog['lak_lake'] = [
                'file' => 'lak-lake-tour.webp', 'mime' => 'image/webp',
                'en' => 'Lak Lake in Dak Lak', 'vi' => 'Hồ Lắk ở Đắk Lắk',
            ];
            $catalog['hai_van'] = [
                'file' => 'hai-van-tour.webp', 'mime' => 'image/webp',
                'en' => 'Mountain foothills at the Hai Van Pass near Lang Co', 'vi' => 'Sườn núi đèo Hải Vân gần Lăng Cô',
            ];
            $catalog['cat_tien'] = [
                'file' => 'cat-tien-tour.webp', 'mime' => 'image/webp',
                'en' => 'Bau Sau wetland in Cat Tien National Park', 'vi' => 'Vùng đất ngập nước Bàu Sấu tại Vườn quốc gia Cát Tiên',
            ];
            $catalog['mang_den'] = [
                'file' => 'mang-den-tour.webp', 'mime' => 'image/webp',
                'en' => 'Pa Sy waterfall in Mang Den', 'vi' => 'Thác Pa Sỹ tại Măng Đen',
            ];
            $catalog['hue'] = [
                'file' => 'hue-tour.webp', 'mime' => 'image/webp',
                'en' => 'Meridian Gate at the Imperial City of Hue', 'vi' => 'Ngọ Môn tại Đại Nội Huế',
            ];
            $catalog['saigon'] = [
                'file' => 'saigon-skyline.webp', 'mime' => 'image/webp',
                'en' => 'Ho Chi Minh City skyline', 'vi' => 'Đường chân trời TP. Hồ Chí Minh',
            ];
            $catalog['mui_ne'] = [
                'file' => 'mui-ne-harbour.webp', 'mime' => 'image/webp',
                'en' => 'Fishing boats at Mui Ne harbour', 'vi' => 'Thuyền đánh cá tại bến Mũi Né',
            ];
            $catalog = array_intersect_key($catalog, array_flip($only));
        }

        return $this->syncMediaCatalog($owner, $mediaDir, $catalog);
    }

    /**
     * @param  array<string, array{file: string, mime: string, en: string, vi: string}>  $catalog
     * @return array<string, Media>
     */
    private function syncMediaCatalog(User $owner, string $mediaDir, array $catalog): array
    {
        $result = [];
        foreach ($catalog as $key => $spec) {
            $existing = MediaTranslation::query()
                ->where('locale', Locale::English->value)
                ->where('alt_text', $spec['en'])
                ->first()?->media;

            if ($existing instanceof Media && $this->mediaVariantsExist($existing)) {
                $existing->translations()->updateOrCreate(
                    ['locale' => Locale::Vietnamese->value],
                    ['alt_text' => $spec['vi']],
                );
                $result[$key] = $existing;

                continue;
            }

            $sourcePath = $mediaDir.'/'.$spec['file'];
            $encodedSourcePath = $sourcePath.'.b64';
            $tmpCopy = tempnam(sys_get_temp_dir(), 'ver_media_');
            if ($tmpCopy === false) {
                throw new RuntimeException("Unable to stage media asset: {$sourcePath}");
            }

            if (is_file($sourcePath)) {
                if (! copy($sourcePath, $tmpCopy)) {
                    @unlink($tmpCopy);
                    throw new RuntimeException("Unable to stage media asset: {$sourcePath}");
                }
            } elseif (is_file($encodedSourcePath)) {
                $decoded = base64_decode((string) preg_replace('/\s+/', '', (string) file_get_contents($encodedSourcePath)), true);
                if ($decoded === false || $decoded === '' || file_put_contents($tmpCopy, $decoded) === false) {
                    @unlink($tmpCopy);
                    throw new RuntimeException("Unable to decode media asset: {$encodedSourcePath}");
                }
            } else {
                @unlink($tmpCopy);
                throw new RuntimeException("Missing approved media asset: {$sourcePath}");
            }

            try {
                $upload = new UploadedFile($tmpCopy, $spec['file'], $spec['mime'], null, true);
                $result[$key] = $this->storeMedia->handle($owner, $upload, [
                    Locale::English->value => $spec['en'],
                    Locale::Vietnamese->value => $spec['vi'],
                ]);
            } finally {
                @unlink($tmpCopy);
            }
        }

        return $result;
    }

    private function mediaVariantsExist(Media $media): bool
    {
        if (! is_array($media->variants) || $media->variants === []) {
            return false;
        }

        $disk = Storage::disk($media->disk);
        foreach (array_keys($media->variants) as $size) {
            if (! $disk->exists($media->path.'/'.$size.'.webp')) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, Media> $media */
    private function syncSettings(array $media): void
    {
        $existingContact = SiteSetting::query()->where('key', 'contact')->first()?->value;
        $preservedEmail = '';
        if (is_array($existingContact) && is_string($existingContact['email'] ?? null)) {
            $candidate = trim($existingContact['email']);
            if ($candidate !== '' && ! str_ends_with(strtolower($candidate), '.test') && ! str_ends_with(strtolower($candidate), '@example.com')) {
                $preservedEmail = $candidate;
            }
        }

        $settings = [
            'brand' => [
                'site_name' => 'Vietnam Easy Rider',
                'tagline_en' => 'Original Easy Rider Heritage · Buon Ma Thuot Branch',
                'tagline_vi' => 'Di Sản Easy Rider Nguyên Bản · Chi Nhánh Buôn Ma Thuột',
                'logo_media_id' => $media['logo']->id,
            ],
            'contact' => [
                'phone' => '+84 772 219 890',
                'email' => $preservedEmail,
                'address_en' => '218 Hung Vuong St, Buon Ma Thuot, Dak Lak, Vietnam',
                'address_vi' => '218 Hùng Vương, Buôn Ma Thuột, Đắk Lắk, Việt Nam',
                'whatsapp_url' => 'https://wa.me/84772219890',
                'zalo_url' => 'https://zalo.me/84772219890',
                'instagram_url' => 'https://www.instagram.com/vietnam_dalat_easyrider/',
                'facebook_url' => '',
            ],
            'cta' => [
                'primary_label_en' => 'Explore tours',
                'primary_label_vi' => 'Xem các tour',
                'secondary_label_en' => 'Plan your ride',
                'secondary_label_vi' => 'Tư vấn hành trình',
                'booking_note_en' => 'No deposit or advance payment required. Free reschedule or cancellation at least 10 days before departure.',
                'booking_note_vi' => 'Không cần đặt cọc trước. Miễn phí đổi hoặc hủy lịch ít nhất 10 ngày trước ngày khởi hành.',
            ],
            'footer' => [
                'about_en' => 'The Buon Ma Thuot branch of Vietnam Original Easy Rider (vietnameasyrider.net) — private guided motorbike tours, rentals, and riding lessons across the Central Highlands.',
                'about_vi' => 'Chi nhánh Buôn Ma Thuột của Vietnam Original Easy Rider (vietnameasyrider.net) — tour xe máy có hướng dẫn viên riêng, thuê xe và dạy lái khắp Tây Nguyên.',
                'copyright_en' => '© Vietnam Easy Rider · Buon Ma Thuot, Dak Lak',
                'copyright_vi' => '© Vietnam Easy Rider · Buôn Ma Thuột, Đắk Lắk',
            ],
            'currency' => [
                'show_usd_reference' => true,
                'vnd_per_usd' => 26667,
            ],
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** @return array{highlands: Region, coast: Region, multi_day: TourCategory, day_tours: TourCategory, article_category: ArticleCategory} */
    private function syncTaxonomies(): array
    {
        $highlands = $this->upsertRegion('central-highlands', 'tay-nguyen', 'Central Highlands', 'Tây Nguyên', 10);
        $coast = $this->upsertRegion('central-coast', 'duyen-hai-mien-trung', 'Central Coast', 'Duyên Hải Miền Trung', 20);
        $multiDay = $this->upsertTourCategory('multi-day-easy-rider', 'tour-nhieu-ngay', 'Multi-Day Easy Rider', 'Tour Nhiều Ngày', 10);
        $dayTours = $this->upsertTourCategory('day-tours', 'tour-trong-ngay', 'Day Tours', 'Tour Trong Ngày', 20);
        $articleCategory = $this->upsertArticleCategory('route-guides', 'cam-nang-cung-duong', 'Route Guides', 'Cẩm Nang Cung Đường', 10);

        return [
            'highlands' => $highlands,
            'coast' => $coast,
            'multi_day' => $multiDay,
            'day_tours' => $dayTours,
            'article_category' => $articleCategory,
        ];
    }

    private function upsertRegion(string $enSlug, string $viSlug, string $enName, string $viName, int $sortOrder): Region
    {
        $region = Region::query()
            ->whereHas('translations', fn ($q) => $q->where('locale', Locale::English->value)->where('slug', $enSlug))
            ->first() ?? new Region;

        $region->fill(['sort_order' => $sortOrder]);
        $region->forceFill([
            'status' => PublishStatus::Published,
            'published_at' => $region->published_at ?? now()->subDay(),
        ])->save();

        $region->translations()->updateOrCreate(
            ['locale' => Locale::English->value],
            ['name' => $enName, 'slug' => $enSlug],
        );
        $region->translations()->updateOrCreate(
            ['locale' => Locale::Vietnamese->value],
            ['name' => $viName, 'slug' => $viSlug],
        );

        return $region;
    }

    private function upsertTourCategory(string $enSlug, string $viSlug, string $enName, string $viName, int $sortOrder): TourCategory
    {
        $category = TourCategory::query()
            ->whereHas('translations', fn ($q) => $q->where('locale', Locale::English->value)->where('slug', $enSlug))
            ->first() ?? new TourCategory;

        $category->fill(['sort_order' => $sortOrder]);
        $category->forceFill(['status' => PublishStatus::Published])->save();

        $category->translations()->updateOrCreate(
            ['locale' => Locale::English->value],
            ['name' => $enName, 'slug' => $enSlug],
        );
        $category->translations()->updateOrCreate(
            ['locale' => Locale::Vietnamese->value],
            ['name' => $viName, 'slug' => $viSlug],
        );

        return $category;
    }

    private function upsertArticleCategory(string $enSlug, string $viSlug, string $enName, string $viName, int $sortOrder): ArticleCategory
    {
        $category = ArticleCategory::query()
            ->whereHas('translations', fn ($q) => $q->where('locale', Locale::English->value)->where('slug', $enSlug))
            ->first() ?? new ArticleCategory;

        $category->fill(['sort_order' => $sortOrder]);
        $category->forceFill(['status' => PublishStatus::Published])->save();

        $category->translations()->updateOrCreate(
            ['locale' => Locale::English->value],
            ['name' => $enName, 'slug' => $enSlug],
        );
        $category->translations()->updateOrCreate(
            ['locale' => Locale::Vietnamese->value],
            ['name' => $viName, 'slug' => $viSlug],
        );

        return $category;
    }

    /**
     * @param  array<string, Media>  $media
     * @param  array{highlands: Region, coast: Region, multi_day: TourCategory, day_tours: TourCategory, article_category: ArticleCategory}  $taxonomies
     * @return array{da_lat: Tour, items: list<Tour>}
     */
    private function syncTours(User $owner, array $media, array $taxonomies): array
    {
        $daLat = $this->syncDaLatTour($owner, $taxonomies['highlands'], $taxonomies['multi_day'], $media);
        $countryside = $this->syncCountrysideTour($owner, $taxonomies['highlands'], $taxonomies['day_tours'], $media);
        $otherTours = $this->syncOtherTours($owner, $media, $taxonomies['coast'], $taxonomies['highlands'], $taxonomies['multi_day']);

        return ['da_lat' => $daLat, 'items' => [$daLat, $countryside, ...$otherTours]];
    }

    /** @param array<string, Media> $media */
    private function syncDaLatTour(User $owner, Region $region, TourCategory $category, array $media): Tour
    {
        $daLat = $this->upsertTour(
            enSlug: 'buon-ma-thuot-to-da-lat-2-days',
            attributes: [
                'region_id' => $region->id,
                'tour_category_id' => $category->id,
                'duration_days' => 2,
                'duration_nights' => 1,
                'distance_km' => 210,
                'price_vnd' => 2000000,
                'price_usd' => 80,
                'price_unit' => PriceUnit::Person,
                'is_featured' => true,
            ],
            cover: $media['da_lat'],
            gallery: [$media['waterfall'], $media['overlook_riders']],
            translations: [
                Locale::English->value => [
                    'title' => 'Buon Ma Thuot to Da Lat',
                    'slug' => 'buon-ma-thuot-to-da-lat-2-days',
                    'excerpt' => 'A 2-day, 1-night private Easy Rider motorbike journey from Buon Ma Thuot through Dray Nur Waterfall, Lak Lake, and Ta Nung Pass into Da Lat.',
                    'body' => "Leave Buon Ma Thuot on smaller roads through the coffee-growing highlands. Spend the first afternoon by Lak Lake and the second on the climb into Da Lat, with time to stop for photos or a coffee along the way.\nYour guide will arrange a pickup point in Buon Ma Thuot and a drop-off in Da Lat. We adjust optional stops for weather and local access. No deposit or advance payment is required.",
                    'start_location' => 'Buon Ma Thuot',
                    'end_location' => 'Da Lat',
                    'included' => [
                        '1 night hotel accommodation at Lak Lake',
                        'Admission fees for all scheduled sightseeing stops',
                        'Fuel for the tour',
                        'Experienced English-speaking local Easy Rider guide and motorbike',
                        'Certified helmet, rain gear, and luggage strapping',
                    ],
                    'excluded' => [
                        'Personal meals and drinks',
                        'Personal travel insurance and gratuities',
                    ],
                    'meta_title' => 'Buon Ma Thuot to Da Lat Motorbike Tour 2D1N | Easy Rider',
                    'meta_description' => 'Ride from Buon Ma Thuot to Da Lat in 2 days via Dray Nur and Lak Lake. $80 USD per person per day includes lodging, entry fees and fuel.',
                ],
                Locale::Vietnamese->value => [
                    'title' => 'Buôn Ma Thuột đi Đà Lạt',
                    'slug' => 'buon-ma-thuot-di-da-lat-2-ngay',
                    'excerpt' => 'Hành trình Easy Rider 2 ngày 1 đêm từ Buôn Ma Thuột qua thác Dray Nur, Hồ Lắk và đèo Tà Nung đến Đà Lạt cùng hướng dẫn viên bản địa.',
                    'body' => "Rời Buôn Ma Thuột theo những con đường nhỏ qua rẫy cà phê. Chiều đầu tiên dành cho Hồ Lắk, chiều hôm sau lên dốc về Đà Lạt. Dọc đường có thời gian dừng chụp ảnh hoặc uống một ly cà phê.\nHướng dẫn viên sẽ hẹn điểm đón tại Buôn Ma Thuột và điểm trả khách ở Đà Lạt. Các điểm ghé thêm có thể thay đổi tùy thời tiết và điều kiện tiếp cận. Không cần đặt cọc hay thanh toán trước.",
                    'start_location' => 'Buôn Ma Thuột',
                    'end_location' => 'Đà Lạt',
                    'included' => [
                        '1 đêm lưu trú khách sạn tại Hồ Lắk',
                        'Vé tham quan các điểm dừng trong hành trình',
                        'Xăng xe trong suốt hành trình',
                        'Hướng dẫn viên Easy Rider bản địa và xe máy bảo dưỡng chuẩn',
                        'Mũ bảo hiểm đạt chuẩn, áo mưa và chằng hành lý chống nước',
                    ],
                    'excluded' => [
                        'Bữa ăn và đồ uống cá nhân',
                        'Bảo hiểm du lịch cá nhân và tiền thưởng tùy chọn',
                    ],
                    'meta_title' => 'Tour Xe Máy Buôn Ma Thuột – Đà Lạt 2N1Đ | Easy Rider',
                    'meta_description' => 'Tour xe máy Easy Rider 2 ngày 1 đêm từ Buôn Ma Thuột đi Đà Lạt qua thác Dray Nur và Hồ Lắk. Giá 2.000.000 ₫ / người / ngày, gồm chỗ nghỉ, vé tham quan và xăng.',
                ],
            ],
            days: [
                [
                    'day_number' => 1,
                    'media_id' => $media['waterfall']->id,
                    'en' => [
                        'title' => 'Buon Ma Thuot to Lak Lake via Dray Nur Waterfall',
                        'destination' => 'Lak Lake',
                        'description' => 'Meet your rider in Buon Ma Thuot and follow coffee roads to the Dray Nur and Dray Sap waterfall area. Pause for lunch at a local stop before continuing to Lak Lake. If time and access allow, take a short walk in Jun Village before settling in for the night near the lake.',
                    ],
                    'vi' => [
                        'title' => 'Buôn Ma Thuột – Thác Dray Nur – Hồ Lắk',
                        'destination' => 'Hồ Lắk',
                        'description' => 'Gặp hướng dẫn viên tại Buôn Ma Thuột rồi theo đường rẫy cà phê đến khu vực thác Dray Nur và Dray Sáp. Dừng ăn trưa ở quán địa phương trước khi đi tiếp đến Hồ Lắk. Nếu thời gian và đường vào thuận tiện, có thể đi bộ một vòng quanh buôn Jun rồi nghỉ đêm gần hồ.',
                    ],
                ],
                [
                    'day_number' => 2,
                    'media_id' => $media['da_lat']->id,
                    'en' => [
                        'title' => 'Lak Lake to Da Lat over Ta Nung Pass',
                        'destination' => 'Da Lat',
                        'description' => 'Start by the lake before climbing through farming valleys toward Ta Nung. Ask your guide about stopping for coffee, visiting a silk workshop or taking a short detour to Linh An Pagoda, depending on the day. Finish at the agreed drop-off in Da Lat.',
                    ],
                    'vi' => [
                        'title' => 'Hồ Lắk – Đèo Tà Nung – Đà Lạt',
                        'destination' => 'Đà Lạt',
                        'description' => 'Bắt đầu buổi sáng bên hồ rồi qua những thung lũng canh tác trên đường lên Tà Nung. Bạn có thể hỏi hướng dẫn viên về điểm dừng uống cà phê, xưởng tơ tằm hoặc chùa Linh Ẩn tùy lịch trong ngày. Kết thúc tại điểm trả khách đã hẹn ở Đà Lạt.',
                    ],
                ],
            ],
            stops: [
                ['position' => 1, 'latitude' => '12.666700', 'longitude' => '108.037800', 'en' => 'Buon Ma Thuot', 'vi' => 'Buôn Ma Thuột'],
                ['position' => 2, 'latitude' => '12.554200', 'longitude' => '107.888600', 'en' => 'Dray Nur Waterfall', 'vi' => 'Thác Dray Nur'],
                ['position' => 3, 'latitude' => '12.423900', 'longitude' => '108.174200', 'en' => 'Lak Lake', 'vi' => 'Hồ Lắk'],
                ['position' => 4, 'latitude' => '11.911400', 'longitude' => '108.353600', 'en' => 'Ta Nung Pass', 'vi' => 'Đèo Tà Nung'],
                ['position' => 5, 'latitude' => '11.940400', 'longitude' => '108.458300', 'en' => 'Da Lat', 'vi' => 'Đà Lạt'],
            ],
        );

        if ($daLat->status !== PublishStatus::Published) {
            $this->tourPublication->publish($owner, $daLat);
            $daLat->refresh();
        }

        return $daLat;
    }

    /**
     * @param  array<string, Media>  $media
     * @return list<Tour>
     */
    private function syncOtherTours(User $owner, array $media, Region $coast, Region $highlands, TourCategory $category): array
    {
        // Tour #2 (DRAFT — awaiting Owner price confirmation in Filament before publishing)
        $nhaTrang = $this->upsertTour(
            enSlug: 'buon-ma-thuot-to-nha-trang-2-days',
            attributes: [
                'region_id' => $coast->id,
                'tour_category_id' => $category->id,
                'duration_days' => 2,
                'duration_nights' => 1,
                'distance_km' => 195,
                'price_vnd' => null,
                'price_unit' => PriceUnit::Person,
                'is_featured' => false,
            ],
            cover: $media['nha_trang'],
            gallery: [$media['overlook_riders']],
            translations: [
                Locale::English->value => [
                    'title' => 'Buon Ma Thuot to Nha Trang Coast (2 Days)',
                    'slug' => 'buon-ma-thuot-to-nha-trang-2-days',
                    'excerpt' => 'Ride from Buon Ma Thuot through Phoenix Pass and rural highland valleys down to the turquoise coastline of Nha Trang.',
                    'body' => 'Draft route prepared for Owner price and inclusion approval. Ride east from the coffee plateau of Buon Ma Thuot over Phoenix Pass toward the beaches and coastal fishing villages of Nha Trang.',
                    'start_location' => 'Buon Ma Thuot',
                    'end_location' => 'Nha Trang',
                    'included' => ['Experienced local Easy Rider guide and motorbike', 'Certified helmet and rain gear'],
                    'excluded' => ['Personal meals and drinks'],
                    'meta_title' => 'Buon Ma Thuot to Nha Trang Motorbike Tour | Easy Rider',
                    'meta_description' => 'Discover the scenic Easy Rider motorbike route from Buon Ma Thuot over Phoenix Pass to Nha Trang beaches with experienced local guides.',
                ],
                Locale::Vietnamese->value => [
                    'title' => 'Tour Xe Máy Buôn Ma Thuột – Nha Trang (2N1Đ)',
                    'slug' => 'buon-ma-thuot-di-nha-trang-2-ngay',
                    'excerpt' => 'Hành trình xe máy từ cao nguyên Buôn Ma Thuột vượt đèo Phượng Hoàng xuống bờ biển Nha Trang.',
                    'body' => 'Bản nháp lộ trình chờ Owner xác nhận giá và điều khoản bao gồm. Xuất phát từ Buôn Ma Thuột qua đèo Phượng Hoàng, thung lũng nông thôn và làng chài ven biển đến Nha Trang.',
                    'start_location' => 'Buôn Ma Thuột',
                    'end_location' => 'Nha Trang',
                    'included' => ['Hướng dẫn viên Easy Rider bản địa và xe máy', 'Mũ bảo hiểm đạt chuẩn và áo mưa'],
                    'excluded' => ['Bữa ăn và đồ uống cá nhân'],
                    'meta_title' => 'Tour Xe Máy Buôn Ma Thuột – Nha Trang 2N1Đ | Easy Rider',
                    'meta_description' => 'Hành trình xe máy Easy Rider từ Buôn Ma Thuột vượt đèo Phượng Hoàng xuống biển Nha Trang cùng hướng dẫn viên bản địa giàu kinh nghiệm.',
                ],
            ],
            days: [
                [
                    'day_number' => 1,
                    'media_id' => $media['overlook_riders']->id,
                    'en' => [
                        'title' => 'Buon Ma Thuot to M Drak Highland Valley',
                        'destination' => 'M Drak',
                        'description' => 'Leave Buon Ma Thuot via quiet agricultural back roads, rubber plantations, and highland villages toward M Drak.',
                    ],
                    'vi' => [
                        'title' => 'Buôn Ma Thuột – Thung Lũng M Đrắk',
                        'destination' => 'M Đrắk',
                        'description' => 'Rời Buôn Ma Thuột theo các cung đường nông thôn, rừng cao su và buôn làng Tây Nguyên hướng về M Đrắk.',
                    ],
                ],
                [
                    'day_number' => 2,
                    'media_id' => $media['nha_trang']->id,
                    'en' => [
                        'title' => 'Phoenix Pass Descent to Nha Trang Coast',
                        'destination' => 'Nha Trang',
                        'description' => 'Descend sweeping bends on Phoenix Pass, visit coastal salt fields and fishing harbours, and finish in Nha Trang.',
                    ],
                    'vi' => [
                        'title' => 'Đổ Đèo Phượng Hoàng Xuống Biển Nha Trang',
                        'destination' => 'Nha Trang',
                        'description' => 'Chinh phục những khúc cua đèo Phượng Hoàng, ghé thăm đồng muối và cảng cá trước khi kết thúc tại Nha Trang.',
                    ],
                ],
            ],
            stops: [
                ['position' => 1, 'latitude' => '12.666700', 'longitude' => '108.037800', 'en' => 'Buon Ma Thuot', 'vi' => 'Buôn Ma Thuột'],
                ['position' => 2, 'latitude' => '12.742000', 'longitude' => '108.738000', 'en' => 'Phoenix Pass', 'vi' => 'Đèo Phượng Hoàng'],
                ['position' => 3, 'latitude' => '12.238800', 'longitude' => '109.196700', 'en' => 'Nha Trang', 'vi' => 'Nha Trang'],
            ],
        );

        // Tour #3: daily rates and inclusions approved by Owner in issue #33.
        $hoiAn = $this->upsertTour(
            enSlug: 'buon-ma-thuot-to-hoi-an-4-days',
            attributes: [
                'region_id' => $highlands->id,
                'tour_category_id' => $category->id,
                'duration_days' => 4,
                'duration_nights' => 3,
                'distance_km' => 540,
                'price_vnd' => 2000000,
                'price_usd' => 80,
                'price_unit' => PriceUnit::Person,
                'is_featured' => false,
            ],
            cover: $media['hoi_an'],
            gallery: [$media['hero']],
            translations: [
                Locale::English->value => [
                    'title' => 'Buon Ma Thuot to Hoi An via Ho Chi Minh Trail (4 Days)',
                    'slug' => 'buon-ma-thuot-to-hoi-an-4-days',
                    'excerpt' => 'A 4-day highland expedition riding north from Buon Ma Thuot through Kon Tum and Kham Duc along the Ho Chi Minh Trail to Hoi An.',
                    'body' => 'Cross the Central Highlands through Pleiku and Kon Tum, ride the mountain passes around Kham Duc, then descend to the Thu Bon River valley and Hoi An Ancient Town.',
                    'start_location' => 'Buon Ma Thuot',
                    'end_location' => 'Hoi An',
                    'included' => ['Overnight accommodation', 'Admission fees for scheduled sightseeing stops', 'Fuel', 'Experienced local Easy Rider guide and motorbike', 'Certified helmet and rain gear'],
                    'excluded' => ['Personal meals and drinks'],
                    'meta_title' => 'Buon Ma Thuot to Hoi An Motorbike Tour 4D3N | Easy Rider',
                    'meta_description' => 'Ride the historic Ho Chi Minh Trail from Buon Ma Thuot through Kon Tum and mountain passes to Hoi An Ancient Town with local Easy Rider guides.',
                ],
                Locale::Vietnamese->value => [
                    'title' => 'Tour Xe Máy Buôn Ma Thuột – Hội An Đường Trường Sơn (4N3Đ)',
                    'slug' => 'buon-ma-thuot-di-hoi-an-4-ngay',
                    'excerpt' => 'Hành trình 4 ngày vượt Tây Nguyên theo đường Hồ Chí Minh qua Kon Tum, Khâm Đức đến phố cổ Hội An.',
                    'body' => 'Vượt Tây Nguyên qua Pleiku và Kon Tum, đi qua các đèo quanh Khâm Đức rồi xuống thung lũng sông Thu Bồn và kết thúc ở phố cổ Hội An.',
                    'start_location' => 'Buôn Ma Thuột',
                    'end_location' => 'Hội An',
                    'included' => ['Chỗ nghỉ qua đêm', 'Vé vào cửa các điểm tham quan trong lịch trình', 'Xăng xe', 'Hướng dẫn viên Easy Rider bản địa và xe máy', 'Mũ bảo hiểm đạt chuẩn và áo mưa'],
                    'excluded' => ['Bữa ăn và đồ uống cá nhân'],
                    'meta_title' => 'Tour Xe Máy Buôn Ma Thuột – Hội An 4N3Đ | Easy Rider',
                    'meta_description' => 'Chinh phục cung đường Trường Sơn 4 ngày 3 đêm từ Buôn Ma Thuột qua Kon Tum đến phố cổ Hội An cùng đội ngũ hướng dẫn viên Easy Rider bản địa.',
                ],
            ],
            days: [
                [
                    'day_number' => 1,
                    'media_id' => $media['hero']->id,
                    'en' => ['title' => 'Buon Ma Thuot to Pleiku', 'destination' => 'Pleiku', 'description' => 'Ride north across red-soil basalt hills, pepper plantations, and volcanic crater lakes toward Pleiku.'],
                    'vi' => ['title' => 'Buôn Ma Thuột – Pleiku', 'destination' => 'Pleiku', 'description' => 'Chạy ngược lên phía Bắc qua đồi đất đỏ bazan, vườn tiêu và hồ núi lửa hướng về Pleiku.'],
                ],
                [
                    'day_number' => 2,
                    'media_id' => $media['overlook_riders']->id,
                    'en' => ['title' => 'Pleiku to Kon Tum', 'destination' => 'Kon Tum', 'description' => 'Visit Bahnar communal Rong houses, suspension bridges, and the wooden church in Kon Tum.'],
                    'vi' => ['title' => 'Pleiku – Kon Tum', 'destination' => 'Kon Tum', 'description' => 'Tham quan nhà Rông của người Ba Na, cầu treo và nhà thờ gỗ tại Kon Tum.'],
                ],
                [
                    'day_number' => 3,
                    'media_id' => $media['waterfall']->id,
                    'en' => ['title' => 'Kon Tum to Kham Duc on Ho Chi Minh Trail', 'destination' => 'Kham Duc', 'description' => 'Climb Lo Xo Pass through primary mountain forest along the historic Ho Chi Minh Trail.'],
                    'vi' => ['title' => 'Kon Tum – Khâm Đức Trên Đường Hồ Chí Minh', 'destination' => 'Khâm Đức', 'description' => 'Vượt đèo Lò Xo xuyên rừng nguyên sinh trên tuyến đường Hồ Chí Minh lịch sử.'],
                ],
                [
                    'day_number' => 4,
                    'media_id' => $media['hoi_an']->id,
                    'en' => ['title' => 'Kham Duc to Hoi An Ancient Town', 'destination' => 'Hoi An', 'description' => 'Descend to the Thu Bon river valley, visit rural craft villages, and arrive in Hoi An.'],
                    'vi' => ['title' => 'Khâm Đức – Phố Cổ Hội An', 'destination' => 'Hội An', 'description' => 'Xuống thung lũng sông Thu Bồn, ghé các làng nghề truyền thống và kết thúc tại Hội An.'],
                ],
            ],
            stops: [
                ['position' => 1, 'latitude' => '12.666700', 'longitude' => '108.037800', 'en' => 'Buon Ma Thuot', 'vi' => 'Buôn Ma Thuột'],
                ['position' => 2, 'latitude' => '14.349700', 'longitude' => '108.000500', 'en' => 'Kon Tum', 'vi' => 'Kon Tum'],
                ['position' => 3, 'latitude' => '15.880100', 'longitude' => '108.338000', 'en' => 'Hoi An', 'vi' => 'Hội An'],
            ],
        );

        if ($hoiAn->status === PublishStatus::Draft) {
            $this->tourPublication->publish($owner, $hoiAn);
            $hoiAn->refresh();
        }

        return [$nhaTrang, $hoiAn];
    }

    /** @param array<string, Media> $media */
    private function syncCountrysideTour(User $owner, Region $region, TourCategory $category, array $media): Tour
    {
        $countryside = $this->upsertTour(
            enSlug: 'buon-ma-thuot-countryside-tour',
            attributes: [
                'region_id' => $region->id,
                'tour_category_id' => $category->id,
                'duration_days' => 1,
                'duration_nights' => 0,
                'price_vnd' => 2000000,
                'price_usd' => 75,
                'price_unit' => PriceUnit::Person,
                'is_featured' => true,
            ],
            cover: $media['waterfall'],
            gallery: [$media['overlook_riders']],
            translations: [
                Locale::English->value => [
                    'title' => 'Buon Ma Thuot Countryside Tour',
                    'slug' => 'buon-ma-thuot-countryside-tour',
                    'excerpt' => 'A full-day Easy Rider loop from Buon Ma Thuot through coffee country, Dray Nur Waterfall and Lak Lake.',
                    'body' => "Spend a day exploring the countryside without changing hotels. Ride past coffee farms, take a break by the basalt cliffs at Dray Nur, and slow down along the shores of Lak Lake before returning to Buon Ma Thuot.\nYour guide will confirm the pickup point and choose optional stops according to the weather and local access. No deposit or advance payment is required.",
                    'start_location' => 'Buon Ma Thuot',
                    'end_location' => 'Buon Ma Thuot',
                    'included' => [
                        'Local Easy Rider guide and motorbike',
                        'Fuel for the tour',
                        'Admission fees for scheduled sightseeing stops',
                        'Helmet and rain gear',
                    ],
                    'excluded' => [
                        'Meals, drinks and personal expenses',
                        'Overnight accommodation and personal travel insurance',
                    ],
                    'meta_title' => 'Buon Ma Thuot Countryside Tour | 1-Day Easy Rider',
                    'meta_description' => 'Explore coffee country, Dray Nur Waterfall and Lak Lake on a guided one-day motorbike loop from Buon Ma Thuot. Fuel and sightseeing admissions included.',
                ],
                Locale::Vietnamese->value => [
                    'title' => 'Tour Ngoại Ô Buôn Ma Thuột',
                    'slug' => 'tour-ngoai-o-buon-ma-thuot',
                    'excerpt' => 'Một ngày đi xe máy qua vùng cà phê, thác Dray Nur và Hồ Lắk, khởi hành và trở về Buôn Ma Thuột.',
                    'body' => "Dành một ngày để khám phá ngoại ô mà không phải đổi chỗ nghỉ. Cung đường đi qua rẫy cà phê, dừng chân bên vách đá bazan ở thác Dray Nur rồi men theo bờ Hồ Lắk trước khi trở lại Buôn Ma Thuột.\nHướng dẫn viên sẽ xác nhận điểm đón và điều chỉnh các điểm ghé thêm tùy thời tiết và điều kiện tiếp cận. Không cần đặt cọc hay thanh toán trước.",
                    'start_location' => 'Buôn Ma Thuột',
                    'end_location' => 'Buôn Ma Thuột',
                    'included' => [
                        'Hướng dẫn viên Easy Rider địa phương và xe máy',
                        'Xăng xe trong suốt hành trình',
                        'Vé vào cửa các điểm tham quan theo lịch trình',
                        'Mũ bảo hiểm và áo mưa',
                    ],
                    'excluded' => [
                        'Bữa ăn, đồ uống và chi phí cá nhân',
                        'Chỗ nghỉ qua đêm và bảo hiểm du lịch cá nhân',
                    ],
                    'meta_title' => 'Tour Ngoại Ô Buôn Ma Thuột 1 Ngày | Easy Rider',
                    'meta_description' => 'Đi xe máy cùng hướng dẫn viên qua rẫy cà phê, thác Dray Nur và Hồ Lắk. Tour khứ hồi trong ngày từ Buôn Ma Thuột, gồm vé tham quan và xăng xe.',
                ],
            ],
            days: [
                [
                    'day_number' => 1,
                    'media_id' => null,
                    'en' => [
                        'title' => 'Coffee roads, Dray Nur and Lak Lake',
                        'destination' => 'Buon Ma Thuot',
                        'description' => 'Ride out through coffee country in the morning and stop to walk around Dray Nur Waterfall. Take a lunch break on the way to Lak Lake, then spend part of the afternoon by the water. If access and timing allow, walk through a lakeside village with your guide. Return to Buon Ma Thuot in the late afternoon.',
                    ],
                    'vi' => [
                        'title' => 'Đường rẫy cà phê, thác Dray Nur và Hồ Lắk',
                        'destination' => 'Buôn Ma Thuột',
                        'description' => 'Buổi sáng theo đường rẫy cà phê ra ngoại ô và đi bộ tham quan khu vực thác Dray Nur. Nghỉ ăn trưa trên đường đến Hồ Lắk rồi dành một phần buổi chiều bên hồ. Nếu thuận đường và còn thời gian, có thể dạo qua buôn ven hồ cùng hướng dẫn viên. Trở về Buôn Ma Thuột vào cuối buổi chiều.',
                    ],
                ],
            ],
            stops: [
                ['position' => 1, 'latitude' => '12.666700', 'longitude' => '108.037800', 'en' => 'Buon Ma Thuot', 'vi' => 'Buôn Ma Thuột'],
                ['position' => 2, 'latitude' => '12.554200', 'longitude' => '107.888600', 'en' => 'Dray Nur Waterfall', 'vi' => 'Thác Dray Nur'],
                ['position' => 3, 'latitude' => '12.423900', 'longitude' => '108.174200', 'en' => 'Lak Lake', 'vi' => 'Hồ Lắk'],
            ],
        );

        if ($countryside->status === PublishStatus::Draft) {
            $this->tourPublication->publish($owner, $countryside);
            $countryside->refresh();
        }

        return $countryside;
    }

    /**
     * @param  list<Tour>  $tours
     * @param  array<string, Media>  $media
     * @return array{media_synced: int, published_tours: list<int>, draft_tours: list<int>}
     */
    private function tourCounts(array $tours, array $media): array
    {
        $tourIds = fn (PublishStatus $status): array => array_values(array_map(
            fn (Tour $tour): int => $tour->id,
            array_filter($tours, fn (Tour $tour): bool => $tour->status === $status),
        ));

        return [
            'media_synced' => count($media),
            'published_tours' => $tourIds(PublishStatus::Published),
            'draft_tours' => $tourIds(PublishStatus::Draft),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<Media>  $gallery
     * @param  array<string, array<string, mixed>>  $translations
     * @param  list<array<string, mixed>>  $days
     * @param  list<array<string, mixed>>  $stops
     */
    private function upsertTour(
        string $enSlug,
        array $attributes,
        Media $cover,
        array $gallery,
        array $translations,
        array $days,
        array $stops,
        bool $onlyNew = false,
    ): ?Tour {
        return DB::transaction(function () use ($enSlug, $attributes, $cover, $gallery, $translations, $days, $stops, $onlyNew): ?Tour {
            $tour = Tour::query()
                ->whereHas('translations', fn ($q) => $q->where('locale', Locale::English->value)->where('slug', $enSlug))
                ->first() ?? new Tour;
            if ($onlyNew && $tour->exists) {
                return null;
            }

            // Preserve Owner-set price if already configured on an existing draft/published record
            if ($tour->exists && $attributes['price_vnd'] === null && $tour->price_vnd !== null) {
                $attributes['price_vnd'] = $tour->price_vnd;
            }
            if ($tour->exists && ($attributes['price_usd'] ?? null) === null && $tour->price_usd !== null) {
                $attributes['price_usd'] = $tour->price_usd;
            }

            $tour->fill($attributes);
            $tour->cover_media_id = $cover->id;
            $tour->save();

            foreach (Locale::cases() as $locale) {
                $tour->translations()->updateOrCreate(
                    ['locale' => $locale->value],
                    $translations[$locale->value],
                );
            }

            $gallerySync = [];
            foreach ($gallery as $index => $item) {
                $gallerySync[$item->id] = ['sort_order' => ($index + 1) * 10];
            }
            $tour->gallery()->sync($gallerySync);

            $dayNumbers = [];
            foreach ($days as $daySpec) {
                $dayNumbers[] = $daySpec['day_number'];
                $day = TourDay::query()->updateOrCreate(
                    ['tour_id' => $tour->id, 'day_number' => $daySpec['day_number']],
                    [
                        'media_id' => $daySpec['media_id'],
                        ...array_intersect_key($daySpec, array_flip(TourDay::DETAIL_FIELDS)),
                    ],
                );

                foreach (Locale::cases() as $locale) {
                    $day->translations()->updateOrCreate(
                        ['locale' => $locale->value],
                        $daySpec[$locale->value],
                    );
                }
            }
            $tour->days()->whereNotIn('day_number', $dayNumbers)->delete();

            $positions = [];
            foreach ($stops as $stopSpec) {
                $positions[] = $stopSpec['position'];
                $stop = TourStop::query()->updateOrCreate(
                    ['tour_id' => $tour->id, 'position' => $stopSpec['position']],
                    ['latitude' => $stopSpec['latitude'], 'longitude' => $stopSpec['longitude']],
                );

                foreach (Locale::cases() as $locale) {
                    $stop->translations()->updateOrCreate(
                        ['locale' => $locale->value],
                        ['name' => $stopSpec[$locale->value]],
                    );
                }
            }
            $tour->stops()->whereNotIn('position', $positions)->delete();

            return $tour->fresh();
        });
    }

    /**
     * @param  array<string, Media>  $media
     * @return list<Rental>
     */
    private function syncRentals(User $owner, array $media): array
    {
        $specs = [
            [
                'en_slug' => 'honda-crf300l',
                'cover' => $media['crf300l'],
                'price_vnd' => 800000,
                'price_usd' => 30,
                'translations' => [
                    Locale::English->value => [
                        'title' => 'Honda CRF300L Dual-Sport Rental',
                        'slug' => 'honda-crf300l',
                        'excerpt' => 'Lightweight 300cc dual-sport motorbike maintained in Buon Ma Thuot for Central Highlands passes and dirt tracks.',
                        'body' => 'Explore the Central Highlands at your own pace on our regularly serviced Honda CRF300L. Ideal for experienced riders tackling highland loops, forest trails, and multi-day self-guided journeys from Buon Ma Thuot, backed by local mechanical support and certified helmets.',
                        'specifications' => "Engine: 286cc liquid-cooled single\nTransmission: 6-speed manual\nIncludes: Certified helmet, phone mount, rear luggage rack",
                        'meta_title' => 'Rent Honda CRF300L in Buon Ma Thuot | Vietnam Easy Rider',
                        'meta_description' => 'Rent a well-maintained Honda CRF300L dual-sport motorbike in Buon Ma Thuot for Central Highlands touring with helmet, luggage rack, and local support.',
                    ],
                    Locale::Vietnamese->value => [
                        'title' => 'Thuê Xe Địa Hình Honda CRF300L',
                        'slug' => 'thue-xe-honda-crf300l',
                        'excerpt' => 'Xe côn tay địa hình 300cc bảo dưỡng định kỳ tại Buôn Ma Thuột, phù hợp cung đèo Tây Nguyên và đường đất.',
                        'body' => 'Tự do khám phá Tây Nguyên theo nhịp của bạn cùng Honda CRF300L được bảo dưỡng định kỳ tại Buôn Ma Thuột. Phù hợp cho người lái có kinh nghiệm đi cung đèo, đường đất và hành trình nhiều ngày, kèm mũ bảo hiểm đạt chuẩn và hỗ trợ kỹ thuật địa phương.',
                        'specifications' => "Động cơ: 286cc làm mát bằng dung dịch\nHộp số: Côn tay 6 cấp\nĐi kèm: Mũ bảo hiểm đạt chuẩn, giá đỡ điện thoại, baga hành lý",
                        'meta_title' => 'Thuê Xe Honda CRF300L Tại Buôn Ma Thuột | Easy Rider',
                        'meta_description' => 'Thuê xe địa hình Honda CRF300L bảo dưỡng chuẩn tại Buôn Ma Thuột cho hành trình Tây Nguyên, kèm mũ bảo hiểm, baga hành lý và hỗ trợ địa phương.',
                    ],
                ],
            ],
            [
                'en_slug' => 'honda-air-blade',
                'cover' => $media['air_blade'],
                'price_vnd' => 1300000,
                'price_usd' => 50,
                'translations' => [
                    Locale::English->value => [
                        'title' => 'Honda Air Blade Automatic Scooter Rental',
                        'slug' => 'honda-air-blade',
                        'excerpt' => 'Reliable automatic scooter in Buon Ma Thuot for city cafés, Dray Nur Waterfall day trips, and Lak Lake loops.',
                        'body' => 'Enjoy smooth, effortless riding around Buon Ma Thuot on a well-kept Honda Air Blade automatic scooter. With roomy under-seat storage, two certified helmets, and rain ponchos included, it is ideal for coffee farm visits, Dray Nur Waterfall, and relaxed Lak Lake day loops.',
                        'specifications' => "Engine: 125cc–160cc eSP+ automatic\nTransmission: Automatic CVT\nIncludes: 2 helmets, rain ponchos, under-seat storage",
                        'meta_title' => 'Rent Honda Air Blade in Buon Ma Thuot | Easy Rider',
                        'meta_description' => 'Rent a reliable Honda Air Blade automatic scooter in Buon Ma Thuot for easy city riding, coffee farm visits, and waterfall day trips around Dak Lak.',
                    ],
                    Locale::Vietnamese->value => [
                        'title' => 'Thuê Xe Tay Ga Honda Air Blade',
                        'slug' => 'thue-xe-honda-air-blade',
                        'excerpt' => 'Xe tay ga êm ái tại Buôn Ma Thuột, phù hợp đi quán cà phê, tham quan thác Dray Nur và dạo quanh Hồ Lắk.',
                        'body' => 'Di chuyển nhẹ nhàng quanh Buôn Ma Thuột trên mẫu xe tay ga Honda Air Blade được chăm sóc kỹ lưỡng. Xe có cốp chứa đồ rộng, đi kèm 2 mũ bảo hiểm đạt chuẩn và áo mưa, rất tiện cho chuyến thăm rẫy cà phê, thác Dray Nur và dạo quanh Hồ Lắk trong ngày.',
                        'specifications' => "Động cơ: 125cc–160cc eSP+\nHộp số: Tay ga tự động\nĐi kèm: 2 mũ bảo hiểm, áo mưa và cốp chứa đồ rộng",
                        'meta_title' => 'Thuê Xe Honda Air Blade Buôn Ma Thuột | Easy Rider',
                        'meta_description' => 'Thuê xe tay ga Honda Air Blade tại Buôn Ma Thuột để di chuyển thuận tiện trong thành phố, thăm rẫy cà phê và đi thác Dray Nur trong ngày.',
                    ],
                ],
            ],
        ];

        $rentals = [];
        foreach ($specs as $spec) {
            $rental = Rental::query()
                ->whereHas('translations', fn ($q) => $q->where('locale', Locale::English->value)->where('slug', $spec['en_slug']))
                ->first() ?? new Rental;

            // The older launch seed must not replace the fleet's published Air Blade content.
            if ($spec['en_slug'] === 'honda-air-blade' && $rental->exists
                && $rental->translation(Locale::English)?->title === 'Honda Air Blade 125cc') {
                $rentals[] = $rental;

                continue;
            }

            if ($rental->price_vnd === null) {
                $rental->price_vnd = $spec['price_vnd'];
            }
            if ($rental->price_usd === null) {
                $rental->price_usd = $spec['price_usd'];
            }
            $rental->cover_media_id = $spec['cover']->id;
            $rental->save();

            foreach (Locale::cases() as $locale) {
                $rental->translations()->updateOrCreate(
                    ['locale' => $locale->value],
                    $spec['translations'][$locale->value],
                );
            }

            if ($rental->status !== PublishStatus::Published) {
                $this->rentalPublication->publish($owner, $rental);
                $rental->refresh();
            }

            $rentals[] = $rental->fresh();
        }

        return $rentals;
    }

    /** @param array<string, Media> $media */
    private function syncLessonService(User $owner, array $media): LessonService
    {
        $lesson = LessonService::query()->firstOrNew(['singleton_key' => 1]);
        if ($lesson->price_vnd === null) {
            $lesson->price_vnd = 1300000;
            $lesson->price_unit = LessonPriceUnit::Day;
        } elseif ($lesson->price_vnd === 1300000 && $lesson->price_unit === LessonPriceUnit::Session) {
            $lesson->price_unit = LessonPriceUnit::Day;
        }
        if ($lesson->price_usd === null) {
            $lesson->price_usd = 50;
        }
        $lesson->cover_media_id = $media['scooter_road']->id;
        $lesson->save();

        $lesson->translations()->updateOrCreate(
            ['locale' => Locale::English->value],
            [
                'title' => 'Motorbike Riding Lessons in Buon Ma Thuot',
                'body' => 'Build real road confidence at your own pace with patient local Easy Rider instructors. Practise smooth throttle control, braking, slow-speed balance, and Vietnamese traffic awareness on quiet paved highland roads before heading out on your own.',
                'price_unit_label' => null,
                'meta_title' => 'Motorbike Riding Lessons in Buon Ma Thuot | Easy Rider',
                'meta_description' => 'Learn to ride a scooter or manual motorbike safely in Buon Ma Thuot with patient local Easy Rider instructors on quiet highland practice roads.',
            ],
        );

        $lesson->translations()->updateOrCreate(
            ['locale' => Locale::Vietnamese->value],
            [
                'title' => 'Dạy Lái Xe Máy Tại Buôn Ma Thuột',
                'body' => 'Luyện tay lái tự tin theo nhịp riêng cùng hướng dẫn viên Easy Rider bản địa tận tâm. Bạn sẽ thực hành kiểm soát tay ga, phanh, giữ thăng bằng ở tốc độ chậm và kỹ năng xử lý tình huống giao thông Việt Nam trên cung đường nhựa yên tĩnh tại cao nguyên.',
                'price_unit_label' => null,
                'meta_title' => 'Dạy Lái Xe Máy Tại Buôn Ma Thuột | Vietnam Easy Rider',
                'meta_description' => 'Học lái xe tay ga và xe côn tay an toàn tại Buôn Ma Thuột cùng hướng dẫn viên Easy Rider bản địa trên cung đường thực hành yên tĩnh.',
            ],
        );

        if ($lesson->status !== PublishStatus::Published) {
            $this->lessonServicePublication->publish($owner, $lesson);
            $lesson->refresh();
        }

        return $lesson->fresh();
    }

    /** @return array{published: list<string>, draft: list<string>} */
    private function syncPages(): array
    {
        $specs = [
            PageKey::Home->value => [
                'publish' => true,
                'en' => [
                    'title' => 'Original Vietnam Easy Rider — Buon Ma Thuot Branch',
                    'summary' => 'Expanded from our original Da Lat team (vietnameasyrider.net) into Buon Ma Thuot for closer access to the Central Highlands, motorbike tours, rentals, and riding lessons.',
                    'body' => '<h2>From Da Lat\'s Original Easy Riders to Buon Ma Thuot</h2><p>Since 2000, our family of riders at <a href="https://vietnameasyrider.net/" rel="noopener noreferrer">Vietnam Original Dalat Easy Rider (vietnameasyrider.net)</a> has introduced travellers to the unhurried back roads of Vietnam on two wheels. To make the heart of the Central Highlands easier to reach, we opened our dedicated Buon Ma Thuot branch right in Vietnam\'s coffee capital.</p><p>Start your journey minutes from basalt waterfalls, red-soil coffee plantations, and Lak Lake — whether you ride pillion with a veteran local guide to Da Lat, Nha Trang, and Hoi An, rent a well-kept motorbike, or learn to ride safely on quiet highland roads.</p><h2>Unhurried Pace, Transparent Booking</h2><p>Every route is planned directly with the guide who rides with you via WhatsApp, Zalo, or our inquiry form. No advance deposit is required, and schedule changes or cancellations are free at least 10 days before departure.</p>',
                    'meta_title' => 'Vietnam Easy Rider | Buon Ma Thuot Branch (Est. 2000)',
                    'meta_description' => 'The Buon Ma Thuot branch of Vietnam Original Easy Rider (vietnameasyrider.net): guided Central Highlands motorbike tours, bike rentals, and riding lessons.',
                ],
                'vi' => [
                    'title' => 'Vietnam Easy Rider Nguyên Bản — Chi Nhánh Buôn Ma Thuột',
                    'summary' => 'Mở rộng từ đội ngũ nguyên bản tại Đà Lạt (vietnameasyrider.net) sang Buôn Ma Thuột, giúp du khách tiếp cận gần hơn với tour xe máy Tây Nguyên, thuê xe và dạy lái.',
                    'body' => '<h2>Từ Đội Ngũ Easy Rider Nguyên Bản Đà Lạt Đến Buôn Ma Thuột</h2><p>Từ năm 2000, tập thể hướng dẫn viên <a href="https://vietnameasyrider.net/" rel="noopener noreferrer">Vietnam Original Dalat Easy Rider (vietnameasyrider.net)</a> đã đồng hành cùng du khách quốc tế và trong nước rong ruổi qua những cung đường quê yên bình của Việt Nam. Để hành trình khám phá Tây Nguyên trở nên gần gũi và thuận tiện hơn, chúng tôi mở rộng chi nhánh chính thức ngay tại Buôn Ma Thuột — thủ phủ cà phê Đắk Lắk.</p><p>Chỉ cách vài phút chạy xe từ thác đá bazan, những rẫy cà phê đất đỏ và Hồ Lắk thơ mộng, bạn có thể ngồi sau xe cùng hướng dẫn viên dày dạn kinh nghiệm đi Đà Lạt, Nha Trang, Hội An, hoặc chọn thuê xe bảo dưỡng chuẩn và học lái xe an toàn trên những cung đường vắng.</p><h2>Lịch Trình Linh Hoạt, Đặt Tour Minh Bạch</h2><p>Bạn trao đổi trực tiếp với người dẫn đường qua WhatsApp, Zalo hoặc biểu mẫu tư vấn. Không cần đặt cọc trước và miễn phí đổi hoặc hủy lịch ít nhất 10 ngày trước ngày khởi hành.</p>',
                    'meta_title' => 'Vietnam Easy Rider | Chi Nhánh Buôn Ma Thuột (Từ 2000)',
                    'meta_description' => 'Chi nhánh Buôn Ma Thuột của Vietnam Original Easy Rider (vietnameasyrider.net): tour xe máy Tây Nguyên có hướng dẫn viên, thuê xe và dạy lái an toàn.',
                ],
            ],
            PageKey::About->value => [
                'publish' => true,
                'en' => [
                    'title' => 'About Vietnam Easy Rider — Buon Ma Thuot Branch',
                    'summary' => 'Rooted in Vietnam Original Dalat Easy Rider (vietnameasyrider.net, est. 2000) and expanded to Buon Ma Thuot so travellers can step straight into the Central Highlands.',
                    'body' => '<h2>Our Roots: Original Dalat Easy Rider Since 2000</h2><p>Long before highways and tour buses filled the highlands, our guides began riding out of Da Lat in 2000 under <a href="https://vietnameasyrider.net/" rel="noopener noreferrer">vietnameasyrider.net</a> (70 Phan Dinh Phung St, Da Lat). For more than two decades, our purpose has stayed timeless: skip the tourist crowds, take the quiet back roads, share roadside coffee with local farmers, and turn every mile into a story worth remembering.</p><h2>Why We Opened Our Buon Ma Thuot Branch</h2><p>Many travellers told us they wanted to begin their Easy Rider adventure deeper in the Central Highlands without backtracking. Opening our Buon Ma Thuot branch in Dak Lak puts our guides right at the crossroads of the coffee plateau — minutes from Dray Nur Waterfall, Lak Lake, Ede and M\'Nong villages, and the scenic mountain passes leading to Da Lat, Nha Trang, and the historic Ho Chi Minh Trail to Hoi An.</p><h2>Same Team, Same Roadbook Promise</h2><p>Whether you book through our original Da Lat base or right here in Buon Ma Thuot, you ride with the same seasoned local team: well-maintained motorbikes, certified helmets, unhurried private itineraries tailored to your rhythm, plus reliable motorbike rentals and patient riding lessons for independent travellers. No deposit is required to reserve, and rescheduling or cancellation is free at least 10 days before departure.</p>',
                    'meta_title' => 'About Us | Original Vietnam Easy Rider Buon Ma Thuot',
                    'meta_description' => 'Founded in Da Lat in 2000 (vietnameasyrider.net), we opened our Buon Ma Thuot branch to bring authentic Easy Rider motorbike journeys closer to travellers.',
                ],
                'vi' => [
                    'title' => 'Về Vietnam Easy Rider — Chi Nhánh Buôn Ma Thuột',
                    'summary' => 'Khởi nguồn từ Vietnam Original Dalat Easy Rider (vietnameasyrider.net, từ năm 2000) và mở rộng chi nhánh tại Buôn Ma Thuột để kết nối gần hơn với du khách khám phá Tây Nguyên.',
                    'body' => '<h2>Khởi Nguồn: Original Dalat Easy Rider Từ Năm 2000</h2><p>Từ năm 2000 tại số 70 Phan Đình Phùng, Đà Lạt, những người anh em đầu tiên của <a href="https://vietnameasyrider.net/" rel="noopener noreferrer">vietnameasyrider.net</a> đã bắt đầu đưa du khách rời xa tuyến quốc lộ ồn ào để đi vào những con đường đất đỏ, đèo núi và bản làng yên bình. Hơn hai thập kỷ trôi qua, tinh thần Easy Rider nguyên bản vẫn vẹn nguyên: đi chậm lại để cảm nhận văn hóa bản địa, nhâm nhi ly cà phê bên đường và biến mỗi chặng đường thành một kỷ niệm đáng nhớ.</p><h2>Vì Sao Chúng Tôi Mở Chi Nhánh Tại Buôn Ma Thuột</h2><p>Rất nhiều du khách mong muốn khởi hành ngay từ trái tim Tây Nguyên để tiết kiệm thời gian di chuyển. Chi nhánh Buôn Ma Thuột (Đắk Lắk) ra đời như một điểm hẹn gần gũi hơn — nằm ngay giao lộ của cao nguyên cà phê, kết nối thuận tiện tới thác Dray Nur, Hồ Lắk, các buôn làng Ê Đê – M\'Nông cùng những cung đèo tuyệt đẹp đi Đà Lạt, Nha Trang và đường Trường Sơn tới Hội An.</p><h2>Cùng Một Đội Ngũ, Trọn Vẹn Một Lời Hứa</h2><p>Dù bạn đồng hành từ trụ sở gốc tại Đà Lạt hay xuất phát từ chi nhánh Buôn Ma Thuột, chất lượng phục vụ luôn đồng nhất: hướng dẫn viên bản địa giàu kinh nghiệm, xe máy bảo dưỡng định kỳ, mũ bảo hiểm đạt chuẩn, lịch trình riêng theo nhịp độ của bạn, cùng dịch vụ thuê xe và dạy lái tận tâm. Chúng tôi không yêu cầu đặt cọc trước và hỗ trợ đổi hoặc hủy lịch miễn phí ít nhất 10 ngày trước ngày đi.</p>',
                    'meta_title' => 'Về Chúng Tôi | Vietnam Easy Rider Chi Nhánh Buôn Ma Thuột',
                    'meta_description' => 'Khởi nguồn từ Đà Lạt năm 2000 (vietnameasyrider.net), chúng tôi mở chi nhánh Buôn Ma Thuột để đưa hành trình Easy Rider Tây Nguyên đến gần du khách hơn.',
                ],
            ],
            PageKey::Contact->value => [
                'publish' => true,
                'en' => [
                    'title' => 'Contact Vietnam Easy Rider',
                    'summary' => 'Message us directly on WhatsApp, Zalo, phone, or via the inquiry form to plan your Buon Ma Thuot ride.',
                    'body' => '<p>Tell us your preferred dates, route idea, group size, and whether you want to ride pillion or self-ride. We coordinate pickup and drop-off directly with you in Buon Ma Thuot.</p>',
                    'meta_title' => 'Contact Vietnam Easy Rider | Plan Your Motorbike Tour',
                    'meta_description' => 'Contact Vietnam Easy Rider in Buon Ma Thuot via WhatsApp, Zalo, phone (+84 772 219 890), or inquiry form to plan your Central Highlands ride.',
                ],
                'vi' => [
                    'title' => 'Liên Hệ Vietnam Easy Rider',
                    'summary' => 'Liên hệ trực tiếp qua WhatsApp, Zalo, điện thoại hoặc biểu mẫu tư vấn để lên lịch trình từ Buôn Ma Thuột.',
                    'body' => '<p>Hãy chia sẻ ngày dự kiến, cung đường quan tâm, số lượng khách và nhu cầu ngồi sau hay tự lái. Chúng tôi sẽ thống nhất điểm đón trả trực tiếp cùng bạn tại Buôn Ma Thuột.</p>',
                    'meta_title' => 'Liên Hệ Vietnam Easy Rider | Tư Vấn Tour Xe Máy',
                    'meta_description' => 'Liên hệ Vietnam Easy Rider tại Buôn Ma Thuột qua WhatsApp, Zalo, điện thoại (+84 772 219 890) hoặc biểu mẫu để tư vấn tour và thuê xe máy.',
                ],
            ],
            // Legal pages remain Draft until Owner approves final legal wording
            PageKey::Terms->value => [
                'publish' => false,
                'en' => [
                    'title' => 'Terms & Booking Policy',
                    'summary' => 'Booking, rescheduling, cancellation, and rider safety policy for Vietnam Easy Rider.',
                    'body' => '<h2>Booking & Cancellation</h2><p>All Easy Rider tours are priced per person per day. We will contact you to confirm the arrangements. No deposit or advance payment is required. Please email us at least 10 days before departure to reschedule or cancel. Reply to the email we sent about your tour.</p><h2>Safety & Equipment</h2><p>All passengers and self-riders wear certified helmets and follow Vietnamese traffic regulations.</p>',
                    'meta_title' => 'Terms & Booking Policy | Vietnam Easy Rider',
                    'meta_description' => 'Review booking, the 10-day change or cancellation notice, and the no-deposit policy for Vietnam Easy Rider tours from Buon Ma Thuot.',
                ],
                'vi' => [
                    'title' => 'Điều Khoản & Chính Sách Đặt Tour',
                    'summary' => 'Quy định đặt lịch, thông báo đổi hoặc hủy trước ít nhất 10 ngày và an toàn hành trình của Vietnam Easy Rider.',
                    'body' => '<h2>Đặt Lịch & Đổi Hủy</h2><p>Giá tour Easy Rider tính theo người/ngày. Chúng tôi sẽ chủ động liên hệ để xác nhận chuyến đi. Bạn không cần đặt cọc hoặc thanh toán trước. Để đổi hoặc hủy tour, vui lòng trả lời email chúng tôi đã gửi về chuyến đi ít nhất 10 ngày trước ngày khởi hành.</p><h2>An Toàn & Trang Bị</h2><p>Tất cả hành khách và người tự lái đều đội mũ bảo hiểm đạt chuẩn và tuân thủ luật giao thông Việt Nam.</p>',
                    'meta_title' => 'Điều Khoản & Chính Sách Đặt Tour | Vietnam Easy Rider',
                    'meta_description' => 'Xem điều kiện đặt tour không cần đặt cọc và cách thông báo đổi hoặc hủy trước ít nhất 10 ngày.',
                ],
            ],
            PageKey::Privacy->value => [
                'publish' => false,
                'en' => [
                    'title' => 'Privacy Policy',
                    'summary' => 'How Vietnam Easy Rider collects, uses, and protects your inquiry contact details.',
                    'body' => '<h2>Inquiry Data Use</h2><p>Contact details submitted through our inquiry form (name, email, phone, and trip preferences) are used solely to respond to your booking or rental inquiry and coordinate pickup with your guide.</p><h2>Data Protection</h2><p>We do not sell or share guest contact details with third-party marketers.</p><h2>Retention and privacy requests</h2><p>We anonymize the name, email address, phone number and message on processed inquiries 365 days after the record was last updated. For questions about your personal data or to request access, correction or deletion, contact us through the website contact form.</p>',
                    'meta_title' => 'Privacy Policy | Vietnam Easy Rider',
                    'meta_description' => 'Learn how Vietnam Easy Rider protects your inquiry contact details and uses them strictly to coordinate your motorbike tour, rental, or lesson.',
                ],
                'vi' => [
                    'title' => 'Chính Sách Bảo Mật',
                    'summary' => 'Cách Vietnam Easy Rider thu thập, sử dụng và bảo vệ thông tin liên hệ của khách hàng.',
                    'body' => '<h2>Mục Đích Sử Dụng Thông Tin</h2><p>Thông tin khách hàng gửi qua biểu mẫu tư vấn (họ tên, email, số điện thoại và nhu cầu chuyến đi) chỉ được dùng để phản hồi tư vấn và thống nhất lịch đón trả cùng hướng dẫn viên.</p><h2>Bảo Vệ Dữ Liệu</h2><p>Chúng tôi không bán hoặc chia sẻ thông tin cá nhân của khách cho bên thứ ba vì mục đích quảng cáo.</p><h2>Lưu giữ dữ liệu và yêu cầu về quyền riêng tư</h2><p>Với yêu cầu đã xử lý, chúng tôi ẩn danh họ tên, email, số điện thoại và nội dung khách gửi sau 365 ngày kể từ lần cập nhật cuối cùng. Nếu có câu hỏi về dữ liệu cá nhân hoặc muốn yêu cầu truy cập, sửa hoặc xóa dữ liệu, hãy gửi qua biểu mẫu liên hệ trên website.</p>',
                    'meta_title' => 'Chính Sách Bảo Mật | Vietnam Easy Rider',
                    'meta_description' => 'Tìm hiểu cách Vietnam Easy Rider bảo vệ thông tin liên hệ của khách hàng và chỉ sử dụng cho việc tư vấn, điều phối tour và thuê xe máy.',
                ],
            ],
        ];

        $published = [];
        $draft = [];

        foreach ($specs as $pageKey => $spec) {
            $page = Page::query()->firstOrNew(['page_key' => $pageKey]);
            if ($spec['publish']) {
                $page->forceFill([
                    'status' => PublishStatus::Published,
                    'published_at' => $page->published_at ?? now()->subDay(),
                ])->save();
                $published[] = $pageKey;
            } else {
                // Never downgrade a page that the Owner has already published
                if (! $page->exists) {
                    $page->forceFill(['status' => PublishStatus::Draft])->save();
                }
                if ($page->status === PublishStatus::Published) {
                    $published[] = $pageKey;

                    // Draft policy copy must not replace text already approved and published.
                    continue;
                }
                $draft[] = $pageKey;
            }

            foreach (Locale::cases() as $locale) {
                $page->translations()->updateOrCreate(
                    ['locale' => $locale->value],
                    $spec[$locale->value],
                );
            }
        }

        return ['published' => $published, 'draft' => $draft];
    }

    private function syncFaqs(Tour $daLatTour): int
    {
        $items = [
            [
                'group' => FaqGroup::Tours->value,
                'sort_order' => 10,
                'en' => [
                    'question' => 'Do I need a motorbike licence for an Easy Rider tour?',
                    'answer' => 'No licence is required when you ride pillion behind your local Easy Rider guide. If you prefer to self-ride alongside your guide, you need a valid licence recognised in Vietnam.',
                ],
                'vi' => [
                    'question' => 'Đi tour Easy Rider có cần bằng lái xe máy không?',
                    'answer' => 'Bạn không cần bằng lái nếu ngồi sau hướng dẫn viên Easy Rider bản địa. Nếu muốn tự lái theo đoàn, bạn cần có bằng lái hợp lệ tại Việt Nam.',
                ],
            ],
            [
                'group' => FaqGroup::Booking->value,
                'sort_order' => 20,
                'en' => [
                    'question' => 'Do I need to pay a deposit or can I reschedule my tour?',
                    'answer' => 'No deposit or advance payment is required. To reschedule or cancel, reply to our email about your tour at least 10 days before departure.',
                ],
                'vi' => [
                    'question' => 'Đặt tour có cần đặt cọc không và chính sách đổi lịch như thế nào?',
                    'answer' => 'Bạn không cần đặt cọc hoặc thanh toán trước. Để đổi hoặc hủy tour, vui lòng trả lời email chúng tôi đã gửi về chuyến đi ít nhất 10 ngày trước ngày khởi hành.',
                ],
            ],
            [
                'group' => FaqGroup::Tours->value,
                'sort_order' => 30,
                'tour_id' => $daLatTour->id,
                'en' => [
                    'question' => 'What is included in the Buon Ma Thuot to Da Lat 2-day tour?',
                    'answer' => 'See the tour for the current rate and what is included.',
                ],
                'vi' => [
                    'question' => 'Tour Buôn Ma Thuột – Đà Lạt 2 ngày 1 đêm bao gồm những gì?',
                    'answer' => 'Xem trang tour để biết giá hiện tại và các dịch vụ bao gồm.',
                ],
            ],
            [
                'group' => FaqGroup::Booking->value,
                'sort_order' => 40,
                'en' => [
                    'question' => 'How are pickup, drop-off, and luggage handled?',
                    'answer' => 'Pickup and drop-off points in Buon Ma Thuot and Da Lat are agreed directly with your guide. Main bags are strapped securely to the rear rack with waterproof covers.',
                ],
                'vi' => [
                    'question' => 'Điểm đón trả và hành lý được sắp xếp ra sao?',
                    'answer' => 'Điểm đón và trả khách tại Buôn Ma Thuột và Đà Lạt được thống nhất trực tiếp với hướng dẫn viên. Hành lý chính được chằng chắc chắn ở baga sau kèm áo bọc chống nước.',
                ],
            ],
        ];

        foreach ($items as $item) {
            $faq = Faq::query()->firstOrNew([
                'group' => $item['group'],
                'sort_order' => $item['sort_order'],
            ]);
            $faq->forceFill(['is_visible' => true, 'tour_id' => $item['tour_id'] ?? null])->save();

            foreach (Locale::cases() as $locale) {
                $faq->translations()->updateOrCreate(
                    ['locale' => $locale->value],
                    $item[$locale->value],
                );
            }
        }

        return count($items);
    }

    /** @param array<string, Media> $media */
    private function syncArticle(User $owner, array $media, ArticleCategory $category, Tour $daLatTour): Article
    {
        $enSlug = 'planning-buon-ma-thuot-to-da-lat-motorbike-ride';
        $article = Article::query()
            ->whereHas('translations', fn ($q) => $q->where('locale', Locale::English->value)->where('slug', $enSlug))
            ->first() ?? new Article;

        $article->fill([
            'article_category_id' => $category->id,
            'author_display_name' => 'Vietnam Easy Rider Team',
            'is_featured' => true,
        ]);
        $article->author_id = $owner->id;
        $article->cover_media_id = $media['overlook_riders']->id;
        $article->save();

        $article->translations()->updateOrCreate(
            ['locale' => Locale::English->value],
            [
                'slug' => $enSlug,
                'title' => 'How to prepare for an Easy Rider tour from Buon Ma Thuot',
                'excerpt' => 'Choose your finish, pack light and confirm the details for your Easy Rider tour from Buon Ma Thuot.',
                'body' => <<<'HTML'
                    <h2>Choose where you want to finish</h2>
                    <p>If you’re staying in Buon Ma Thuot, choose a loop that brings you back to town. If you’re continuing to Da Lat, Nha Trang or Hoi An, check where the tour ends before booking your next stay.</p>
                    <h2>Pack a small bag</h2>
                    <p>Bring a light rain jacket, a warm layer, closed-toe shoes, sunscreen and water. For an overnight ride, keep a change of clothes and any medication you need within easy reach. Ask us about luggage space if you’re travelling with a large bag.</p>
                    <h2>Agree on the details before departure</h2>
                    <p>Tell us your travel dates, group size and preferred stops, whether that’s a coffee farm, a waterfall or more time by the lake. Check the forecast and confirm the pickup time, drop-off point and what your tour price includes with your guide.</p>
                    HTML,
                'meta_title' => 'How to prepare for an Easy Rider tour from Buon Ma Thuot',
                'meta_description' => 'Choose a route from Buon Ma Thuot, decide what to pack and confirm pickup, drop-off and inclusions with your Easy Rider guide.',
            ],
        );

        $article->translations()->updateOrCreate(
            ['locale' => Locale::Vietnamese->value],
            [
                'slug' => 'kinh-nghiem-di-xe-may-buon-ma-thuot-da-lat',
                'title' => 'Cách chuẩn bị cho chuyến Easy Rider khởi hành từ Buôn Ma Thuột',
                'excerpt' => 'Chọn điểm kết thúc, chuẩn bị hành lý và thống nhất lịch trình cho chuyến Easy Rider từ Buôn Ma Thuột.',
                'body' => <<<'HTML'
                    <h2>Chọn điểm kết thúc</h2>
                    <p>Nếu bạn tiếp tục lưu trú ở Buôn Ma Thuột, hãy chọn hành trình vòng để quay lại thành phố. Nếu bạn đi tiếp đến Đà Lạt, Nha Trang hoặc Hội An, hãy xác nhận điểm kết thúc tour trước khi đặt chỗ nghỉ tiếp theo.</p>
                    <h2>Mang hành lý gọn nhẹ</h2>
                    <p>Chuẩn bị áo mưa nhẹ, áo khoác giữ ấm, giày kín mũi, kem chống nắng và nước uống. Nếu đi qua đêm, hãy để sẵn một bộ đồ thay và thuốc cá nhân ở chỗ dễ lấy. Nếu mang túi lớn, hãy hỏi trước về chỗ để hành lý.</p>
                    <h2>Thống nhất các chi tiết trước khi khởi hành</h2>
                    <p>Cho chúng tôi biết ngày đi, số người và những nơi bạn muốn ghé, như vườn cà phê, thác nước hoặc một điểm dừng bên hồ. Xem dự báo thời tiết và xác nhận với hướng dẫn viên về giờ đón, điểm trả khách và các khoản đã bao gồm trong giá tour.</p>
                    HTML,
                'meta_title' => 'Cách chuẩn bị cho chuyến Easy Rider từ Buôn Ma Thuột',
                'meta_description' => 'Gợi ý chọn tuyến từ Buôn Ma Thuột, chuẩn bị đồ mang theo và xác nhận điểm đón, trả khách cùng hướng dẫn viên Easy Rider.',
            ],
        );

        $article->relatedTours()->syncWithoutDetaching([$daLatTour->id]);

        if ($article->status === PublishStatus::Draft) {
            $this->articlePublication->publish($owner, $article);
        }

        return $article->fresh();
    }

    public function loadDaLatReviews(User $owner): int
    {
        if (! $owner->isOwner()) {
            throw new RuntimeException('Loading guest reviews requires an active Owner.');
        }

        return DB::transaction(function () use ($owner): int {
            $count = 0;
            foreach (require database_path('content/da-lat-guest-reviews.php') as $data) {
                if (Review::query()->where('source_url', $data['source_url'])->exists()) {
                    continue;
                }

                $this->manageReview->save($owner, [
                    ...$data,
                    'branch' => 'da_lat',
                    'source_label' => 'Vietnam Original Dalat Easy Rider',
                    'sort_order' => 20,
                    'is_visible' => true,
                ]);
                $count++;
            }

            return $count;
        });
    }

    private function syncReview(User $owner): Review
    {
        $source = Review::DA_LAT_MAP;
        $name = 'Tim Kusche';
        $existing = Review::query()->where('source_url', $source)->where('display_name', $name)->first();

        return $existing ?? $this->manageReview->save($owner, [
            'display_name' => $name,
            'rating' => 5,
            'source_label' => 'Google Maps · Vietnam Easy Rider (Đà Lạt)',
            'source_url' => $source,
            'sort_order' => 10,
            'is_visible' => true,
            'en' => ['quote' => 'I had a personalized Easy Rider Tour with Xuan yesterday.'],
            'vi' => ['quote' => 'Hôm qua tôi đã đi một chuyến Easy Rider được thiết kế riêng cùng Xuân.'],
        ]);
    }

    private function invalidateAllCaches(): void
    {
        foreach (['settings', 'pages', 'tours', 'rentals', 'lessons', 'articles', 'faqs', 'reviews', 'sitemap'] as $scope) {
            $this->cache->bump($scope);
        }
    }
}
