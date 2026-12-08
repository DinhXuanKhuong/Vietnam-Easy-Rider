<?php

namespace Tests\Feature;

use App\Enums\Locale;
use App\Enums\PriceUnit;
use App\Enums\PublishStatus;
use App\Models\Region;
use App\Models\Tour;
use App\Models\TourCategoryTranslation;
use App\Models\TourDay;
use App\Models\TourDayTranslation;
use App\Models\TourStop;
use App\Models\TourStopTranslation;
use App\Models\TourTranslation;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TourDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_day_tour_can_be_saved_as_a_draft_without_a_quoted_price(): void
    {
        $tour = Tour::factory()->create(['price_vnd' => null]);
        TourDay::factory()->for($tour)->create();
        TourTranslation::factory()->for($tour)->create(['title' => 'Countryside ride']);

        $tour = $tour->fresh(['translations', 'days']);

        $this->assertSame(PublishStatus::Draft, $tour->status);
        $this->assertSame(PriceUnit::Person, $tour->price_unit);
        $this->assertNull($tour->price_vnd);
        $this->assertSame(1, $tour->duration_days);
        $this->assertSame(0, $tour->duration_nights);
        $this->assertSame(1, $tour->days->sole()->day_number);
        $this->assertSame('Countryside ride', $tour->translation(Locale::English)?->title);
        $this->assertNull($tour->translation(Locale::Vietnamese));
    }

    public function test_multiday_tour_has_ordered_itinerary_and_its_own_bilingual_text(): void
    {
        $tour = Tour::factory()->create([
            'duration_days' => 2,
            'duration_nights' => 1,
            'price_vnd' => 2000000,
            'price_unit' => PriceUnit::Group,
        ]);
        TourCategoryTranslation::factory()->for($tour->category, 'category')->create(['name' => 'Highland rides']);
        TourTranslation::factory()->for($tour)->create([
            'slug' => 'fixture-highlands',
            'included' => [' <strong>Hotel stay</strong> '],
            'excluded' => ['Personal expenses'],
        ]);
        TourTranslation::factory()->for($tour)->create([
            'locale' => Locale::Vietnamese,
            'slug' => 'fixture-highlands',
            'title' => 'Hành trình Tây Nguyên',
        ]);
        TourDay::factory()->for($tour)->create(['day_number' => 2]);
        $firstDay = TourDay::factory()->for($tour)->create();
        TourDayTranslation::factory()->for($firstDay, 'day')->create(['destination' => 'Lak Lake']);
        TourStop::factory()->for($tour)->create(['position' => 2]);
        $firstStop = TourStop::factory()->for($tour)->create(['latitude' => '12.123456']);
        TourStopTranslation::factory()->for($firstStop, 'stop')->create(['name' => 'Lak Lake']);

        $tour = $tour->fresh(['days.translations', 'stops.translations', 'translations', 'category.translations']);

        $this->assertSame(2000000, $tour->price_vnd);
        $this->assertSame(PriceUnit::Group, $tour->price_unit);
        $this->assertTrue($tour->region->tours()->sole()->is($tour));
        $this->assertSame('Highland rides', $tour->category->translations->sole()->name);
        $this->assertSame('Hành trình Tây Nguyên', $tour->translation(Locale::Vietnamese)?->title);
        $this->assertSame(['Hotel stay'], $tour->translation(Locale::English)?->included);
        $this->assertSame(['Personal expenses'], $tour->translation(Locale::English)?->excluded);
        $this->assertSame([1, 2], $tour->days->pluck('day_number')->all());
        $this->assertSame('Lak Lake', $tour->days->first()->translations->sole()->destination);
        $this->assertSame([1, 2], $tour->stops->pluck('position')->all());
        $this->assertSame('12.123456', $tour->stops->first()->latitude);
        $this->assertSame('Lak Lake', $tour->stops->first()->translations->sole()->name);
    }

    public function test_tour_foreign_keys_prevent_orphans_and_removing_a_referenced_region(): void
    {
        $tour = Tour::factory()->create();

        try {
            $tour->update(['region_id' => $tour->region_id + 100]);
            $this->fail('An unknown region must be rejected.');
        } catch (QueryException $error) {
            $this->assertSame('23000', (string) $error->getCode());
        }

        $this->expectException(QueryException::class);
        $this->expectExceptionCode(23000);
        Region::query()->findOrFail($tour->getOriginal('region_id'))->delete();
    }

    #[DataProvider('duplicates')]
    public function test_unique_tour_children_are_rejected(string $model, array $keys): void
    {
        $first = $model::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        $model::factory()->create($first->only($keys));
    }

    public static function duplicates(): array
    {
        return [
            'category locale' => [TourCategoryTranslation::class, ['tour_category_id', 'locale']],
            'category slug' => [TourCategoryTranslation::class, ['locale', 'slug']],
            'tour locale' => [TourTranslation::class, ['tour_id', 'locale']],
            'tour slug' => [TourTranslation::class, ['locale', 'slug']],
            'day sequence' => [TourDay::class, ['tour_id', 'day_number']],
            'day locale' => [TourDayTranslation::class, ['tour_day_id', 'locale']],
            'stop position' => [TourStop::class, ['tour_id', 'position']],
            'stop locale' => [TourStopTranslation::class, ['tour_stop_id', 'locale']],
        ];
    }

    #[DataProvider('invalidAttributes')]
    public function test_invalid_domain_values_are_rejected(string $model, string $field, mixed $value): void
    {
        try {
            $model::factory()->create([$field => $value]);
            $this->fail('An invalid value must be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey($field, $error->errors());
        }
    }

    public static function invalidAttributes(): array
    {
        return [
            'fractional VND' => [Tour::class, 'price_vnd', 1000.5],
            'negative VND' => [Tour::class, 'price_vnd', -1],
            'nights beyond duration' => [Tour::class, 'duration_nights', 2],
            'zero day number' => [TourDay::class, 'day_number', 0],
            'zero stop position' => [TourStop::class, 'position', 0],
            'latitude above 90' => [TourStop::class, 'latitude', '90.000001'],
            'longitude below -180' => [TourStop::class, 'longitude', '-180.000001'],
            'surplus map precision' => [TourStop::class, 'latitude', '12.1234567'],
            'invalid translation slug' => [TourTranslation::class, 'slug', 'Tây Nguyên/'],
        ];
    }
}
