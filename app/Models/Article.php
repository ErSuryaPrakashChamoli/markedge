<?php

namespace App\Models;

use App\Enums\ArticleType;
use App\Enums\BannerButtonPosition;
use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasStandardImageConversions;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\TracksAuthorship;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

#[Fillable([
    'title', 'slug', 'type', 'excerpt', 'body', 'show_table_of_contents', 'banner_button_label', 'banner_button_url', 'banner_button_position',
    'author_id', 'article_category_id', 'is_featured', 'cta_id', 'status', 'published_at',
])]
class Article extends Model implements HasMedia
{
    /** @use HasFactory<ArticleFactory> */
    use BumpsContentVersion, HasEditorialWorkflow, HasFactory, HasFaqs, HasSeo, HasSlug, HasStandardImageConversions,
        Publishable, RecordsActivity, SoftDeletes, TracksAuthorship;

    public const int WORDS_PER_MINUTE = 200;

    /** @var array<string, mixed> */
    protected $attributes = ['type' => 'blog', 'show_table_of_contents' => true, 'banner_button_position' => 'bottom_left'];

    /** @var array<int, string> */
    protected array $activityLogAttributes = ['title', 'slug', 'type', 'status', 'published_at', 'author_id', 'article_category_id', 'is_featured'];

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            $article->reading_time_minutes = static::estimateReadingTime((string) $article->body);
        });
    }

    protected function casts(): array
    {
        return [
            'type' => ArticleType::class,
            'banner_button_position' => BannerButtonPosition::class,
            'show_table_of_contents' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    public static function estimateReadingTime(string $html): int
    {
        $words = str_word_count(strip_tags($html));

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * The banner button only renders when the editor has filled in both its label and its URL.
     */
    public function hasBannerButton(): bool
    {
        return filled($this->banner_button_label) && filled($this->banner_button_url);
    }

    /**
     * Full URLs pointing off-site open in a new tab; site paths stay in the same tab.
     */
    public function bannerButtonIsExternal(): bool
    {
        $url = (string) $this->banner_button_url;

        return str_starts_with($url, 'http') && ! str_starts_with($url, url('/'));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')->singleFile();
    }

    #[Scope]
    protected function featured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    #[Scope]
    protected function ofType(Builder $query, ArticleType|string|null $type): Builder
    {
        $type = is_string($type) ? ArticleType::tryFrom($type) : $type;

        return $type ? $query->where('type', $type) : $query;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    public function cta(): BelongsTo
    {
        return $this->belongsTo(Cta::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function services(): MorphToMany
    {
        return $this->linked(Service::class);
    }

    public function products(): MorphToMany
    {
        return $this->linked(Product::class);
    }

    public function industries(): MorphToMany
    {
        return $this->linked(Industry::class);
    }

    public function solutions(): MorphToMany
    {
        return $this->linked(Solution::class);
    }

    public function relatedArticles(): MorphToMany
    {
        return $this->linked(Article::class);
    }

    /**
     * @param  class-string<Model>  $related
     */
    protected function linked(string $related): MorphToMany
    {
        return $this->morphedByMany($related, 'linkable', 'article_links', 'article_id', 'linkable_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }
}
