<?php

namespace App\Models;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticlePublicSlug extends Model
{
    public $timestamps = false;

    protected $fillable = ['article_id', 'locale', 'slug'];

    protected function casts(): array
    {
        return ['locale' => Locale::class];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
