<?php

use App\Enums\PublishStatus;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Author;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->actingAs(adminUser('Super Admin'));
});

it('shows an article published with the header action on insights and in the sitemap', function () {
    $article = Article::factory()->create(['title' => 'Header Action Post', 'slug' => 'header-action-post']);
    $this->get('/sitemap.xml')->assertDontSee('/insights/header-action-post');

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->callAction('publish')
        ->assertHasNoActionErrors();

    $this->get('/insights')->assertOk()->assertSee('Header Action Post');
    $this->get('/insights/header-action-post')->assertOk();
    $this->get('/sitemap.xml')->assertSee('/insights/header-action-post');
});

it('fills the publish date when an article is saved as published from the edit form without one', function () {
    $article = Article::factory()->create(['title' => 'Edit Form Post', 'slug' => 'edit-form-post']);
    $this->get('/sitemap.xml')->assertDontSee('/insights/edit-form-post');

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value, 'published_at' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->published_at)->not->toBeNull()
        ->and($article->fresh()->isPublished())->toBeTrue();

    $this->get('/insights')->assertOk()->assertSee('Edit Form Post');
    $this->get('/insights/edit-form-post')->assertOk();
    $this->get('/sitemap.xml')->assertSee('/insights/edit-form-post');
});

it('schedules a future-dated published article so the scheduler takes it live and refreshes the sitemap', function () {
    $article = Article::factory()->create(['title' => 'Future Post', 'slug' => 'future-post']);

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value, 'published_at' => now()->addMinutes(5)->startOfMinute()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->status)->toBe(PublishStatus::Scheduled);
    $this->get('/insights')->assertDontSee('Future Post');
    $this->get('/sitemap.xml')->assertDontSee('/insights/future-post');

    $this->travel(10)->minutes();
    $this->artisan('content:publish-scheduled')->expectsOutputToContain('Published 1')->run();

    expect($article->fresh()->status)->toBe(PublishStatus::Published);
    $this->get('/insights')->assertSee('Future Post');
    $this->get('/sitemap.xml')->assertSee('/insights/future-post');
});

it('fills the publish date when an article is created as published without one', function () {
    $this->get('/sitemap.xml')->assertOk();

    Livewire::test(CreateArticle::class)
        ->fillForm([
            'title' => 'Create Form Post',
            'slug' => 'create-form-post',
            'type' => 'blog',
            'excerpt' => 'A short summary.',
            'body' => '<p>Body text.</p>',
            'author_id' => Author::factory()->create()->id,
            'article_category_id' => ArticleCategory::factory()->create()->id,
            'status' => PublishStatus::Published->value,
            'published_at' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $article = Article::query()->where('slug', 'create-form-post')->firstOrFail();

    expect($article->published_at)->not->toBeNull()
        ->and($article->isPublished())->toBeTrue();

    $this->get('/insights')->assertOk()->assertSee('Create Form Post');
    $this->get('/sitemap.xml')->assertSee('/insights/create-form-post');
});
