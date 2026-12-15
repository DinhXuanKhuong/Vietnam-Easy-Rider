<?php

namespace Tests\Feature;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Region;
use App\Models\RegionTranslation;
use Database\Seeders\DemoRegionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RegionTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_can_have_one_translation_without_falling_back(): void
    {
        $region = Region::factory()->create();
        $this->assertSame(PublishStatus::Draft, $region->status);
        $this->assertNull($region->translation(Locale::English));

        RegionTranslation::factory()->for($region)->create([
            'locale' => Locale::Vietnamese,
            'name' => 'Tây Nguyên',
        ]);

        $persisted = $region->fresh();
        $this->assertSame('Tây Nguyên', $persisted->translation(Locale::Vietnamese)?->name);
        $this->assertNull($persisted->translation(Locale::English));
        $this->assertFalse(Region::published()->exists());
    }

    public function test_published_query_requires_current_publication_and_both_languages(): void
    {
        $published = Region::factory()->create([
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        RegionTranslation::factory()->for($published)->create();
        RegionTranslation::factory()->for($published)->create(['locale' => Locale::Vietnamese]);
        RegionTranslation::factory()->for(Region::factory()->state([
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]))->create();
        Region::factory()->create(['status' => PublishStatus::Published]);
        Region::factory()->create([
            'status' => PublishStatus::Archived,
            'published_at' => now()->subDay(),
        ]);

        $this->assertSame([$published->id], Region::published()->pluck('id')->all());
    }

    public function test_parent_can_have_only_one_translation_per_locale(): void
    {
        $translation = RegionTranslation::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        RegionTranslation::factory()->for($translation->region)->create();
    }

    public function test_slug_collision_is_rejected_in_the_same_locale_only(): void
    {
        $slug = 'central-highlands';
        RegionTranslation::factory()->create(['slug' => $slug]);
        RegionTranslation::factory()->create(['slug' => $slug, 'locale' => Locale::Vietnamese]);

        $this->expectException(UniqueConstraintViolationException::class);
        RegionTranslation::factory()->create(['slug' => $slug]);
    }

    public function test_parent_with_translations_cannot_be_deleted_directly(): void
    {
        $region = RegionTranslation::factory()->create()->region;

        $this->expectException(QueryException::class);
        $this->expectExceptionCode(23000);
        $region->delete();
    }

    public function test_translation_saves_plain_text_and_rejects_invalid_slugs(): void
    {
        $translation = RegionTranslation::factory()->create([
            'name' => ' <b>Tây Nguyên</b> ',
            'description' => ' <a href="https://example.test">Cao nguyên</a> ',
        ])->fresh();

        $this->assertSame('Tây Nguyên', $translation->name);
        $this->assertSame('Cao nguyên', $translation->description);

        $this->expectException(ValidationException::class);
        $translation->update(['slug' => 'Tây Nguyên/']);
    }

    public function test_fixtures_are_opt_in_and_repeatable(): void
    {
        $this->seed();
        $this->assertDatabaseEmpty('regions');

        $this->seed(DemoRegionSeeder::class);
        $this->seed(DemoRegionSeeder::class);

        $this->assertDatabaseCount('regions', 1);
        $this->assertDatabaseCount('region_translations', 2);
        $this->assertFalse(Region::published()->exists());
    }

    public function test_demo_seeder_does_not_write_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->seed(DemoRegionSeeder::class);

        $this->assertDatabaseEmpty('regions');
    }
}
