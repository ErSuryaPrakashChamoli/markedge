{{-- Article skeleton (architecture §14.2): readable width, table of contents, body, related capabilities, author, CTA. --}}
@use('App\Cms\RichTextSanitizer')
@use('App\Cms\TableOfContents')
@use('App\Enums\BannerButtonPosition')
@php
    $image = $entity->getFirstMedia('featured');
    $avatar = $entity->author?->getFirstMedia('avatar');
    $buttonAt = $entity->hasBannerButton() ? $entity->banner_button_position : null;
    $toc = TableOfContents::fromHtml(app(RichTextSanitizer::class)->sanitize($entity->body));
    $showToc = $entity->show_table_of_contents && $toc->isWorthShowing();
    $wasUpdated = $entity->updated_at && $entity->published_at && $entity->updated_at->gt($entity->published_at->addDay());
    // With a featured image the header keeps extra room at the bottom: the image is pulled up to straddle the dark/light edge.
    $headerPadding = $image ? 'pb-28 sm:pb-36 lg:pb-48' : 'pb-12 lg:pb-16';
@endphp
<x-layouts.app :meta="$meta" :preview="$preview">
    <article>
        <x-ui.section theme="dark" pattern="mesh" spacing="none" as="header" class="pt-6 lg:pt-8 {{ $headerPadding }}">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4 lg:mb-10">
                <x-layout.breadcrumbs :items="$breadcrumbs" />
                @if ($buttonAt === BannerButtonPosition::TopRight)<x-cta.banner-button :article="$entity" size="md" />@endif
            </div>
            <div @class(['lg:flex lg:items-center lg:justify-between lg:gap-10' => $buttonAt === BannerButtonPosition::MiddleRight])>
                <div class="max-w-3xl">
                    @if ($buttonAt === BannerButtonPosition::TopLeft)<div class="mb-6"><x-cta.banner-button :article="$entity" size="md" /></div>@endif
                    @if ($entity->category)<x-ui.badge tone="brand">{{ $entity->category->name }}</x-ui.badge>@endif
                    <h1 @class(['text-h1 text-balance', 'mt-5' => $entity->category])>{{ $entity->title }}</h1>
                    @if ($entity->excerpt)<p class="mt-6 max-w-2xl text-body-lg text-pretty text-fg-secondary">{{ $entity->excerpt }}</p>@endif
                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4 border-t border-line pt-6 text-body-sm text-fg-secondary">
                        @if ($entity->author)
                            <a href="{{ url('/insights/author/'.$entity->author->slug) }}" class="group inline-flex items-center gap-3">
                                @if ($avatar)
                                    <img src="{{ $avatar->hasGeneratedConversion('thumb') ? $avatar->getUrl('thumb') : $avatar->getUrl() }}" alt="" class="size-10 rounded-full object-cover ring-2 ring-white/15" width="40" height="40">
                                @else
                                    <span class="grid size-10 place-items-center rounded-full bg-brand-soft text-body-sm font-bold text-brand ring-2 ring-white/10" aria-hidden="true">{{ mb_strtoupper(mb_substr($entity->author->name, 0, 1)) }}</span>
                                @endif
                                <span class="leading-tight">
                                    <span class="block font-semibold text-fg transition-colors group-hover:text-brand">{{ $entity->author->name }}</span>
                                    @if ($entity->author->role_title)<span class="mt-0.5 block text-caption text-fg-muted">{{ $entity->author->role_title }}</span>@endif
                                </span>
                            </a>
                            <span class="hidden h-8 w-px bg-line sm:block" aria-hidden="true"></span>
                        @endif
                        @if ($entity->published_at)
                            <span class="inline-flex items-center gap-2">
                                <x-ui.icon name="heroicon-o-calendar-days" class="size-4.5 text-brand" />
                                <time datetime="{{ $entity->published_at->toDateString() }}">{{ $entity->published_at->format('d F Y') }}</time>
                            </span>
                        @endif
                        @if ($wasUpdated)
                            <span class="inline-flex items-center gap-2">
                                <x-ui.icon name="heroicon-o-arrow-path" class="size-4.5 text-brand" />
                                <span>Updated <time datetime="{{ $entity->updated_at->toDateString() }}">{{ $entity->updated_at->format('d F Y') }}</time></span>
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-2">
                            <x-ui.icon name="heroicon-o-clock" class="size-4.5 text-brand" />
                            <span>{{ $entity->reading_time_minutes }} min read</span>
                        </span>
                    </div>
                </div>
                @if ($buttonAt === BannerButtonPosition::MiddleRight)
                    <div class="mt-8 lg:mt-0 lg:shrink-0"><x-cta.banner-button :article="$entity" /></div>
                @elseif ($buttonAt?->isBottom())
                    <div @class(['mt-8 flex', 'justify-center' => $buttonAt === BannerButtonPosition::BottomCenter, 'justify-end' => $buttonAt === BannerButtonPosition::BottomRight])><x-cta.banner-button :article="$entity" /></div>
                @endif
            </div>
        </x-ui.section>

        {{-- Pulled up over the header's bottom padding; z-10 keeps its glow above the body section. --}}
        @if ($image)
            <div class="relative z-10 -mt-20 sm:-mt-28 lg:-mt-40">
                <x-ui.container>
                    <figure class="relative">
                        <div class="absolute -inset-x-6 -inset-y-4 rounded-[2.5rem] bg-brand/20 blur-3xl" aria-hidden="true"></div>
                        <div class="relative overflow-hidden rounded-card shadow-lift">
                            <x-ui.picture :media="$image" conversion="hero" priority sizes="(min-width: 80rem) 76rem, 100vw" />
                            <div class="pointer-events-none absolute inset-0 rounded-card ring-1 ring-white/10 ring-inset" aria-hidden="true"></div>
                        </div>
                    </figure>
                </x-ui.container>
            </div>
        @endif

        {{-- A table of contents sits above the body, or in a sticky column beside it on wide screens
             (overflow stays visible so the column can stick). --}}
        <x-ui.section :container="$showToc ? 'default' : 'prose'" as="div" :class="$showToc ? 'overflow-visible!' : ''">
            <div @class(['xl:grid xl:grid-cols-[16rem_minmax(0,1fr)] xl:gap-x-16' => $showToc])>
                @if ($showToc)
                    <x-navigation.table-of-contents :entries="$toc->entries" class="mx-auto mb-10 max-w-3xl xl:sticky xl:top-24 xl:mx-0 xl:mb-0 xl:max-h-[calc(100vh-8rem)] xl:self-start xl:overflow-y-auto" />
                @endif
                <div @class(['mx-auto max-w-3xl xl:mx-0 xl:max-w-none' => $showToc])>
                    <x-ui.prose>{!! $toc->html !!}</x-ui.prose>
                    @if ($entity->tags->isNotEmpty())
                        <div class="mt-12 flex flex-wrap items-center gap-3 border-t border-line pt-6">
                            <span class="text-eyebrow text-fg-muted">Topics</span>
                            <ul class="flex flex-wrap gap-2" aria-label="Tags">
                                @foreach ($entity->tags as $tag)<li><a href="{{ url('/insights/tag/'.$tag->slug) }}" class="inline-flex h-8 items-center rounded-pill border border-line bg-surface px-3 text-caption text-fg-secondary transition-colors hover:border-brand hover:text-brand" rel="tag">{{ $tag->name }}</a></li>@endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </x-ui.section>

        @if ($entity->author && filled(strip_tags((string) $entity->author->bio)))
            <x-ui.section theme="neutral" spacing="sm" container="prose" as="aside">
                <div class="flex items-start gap-5">
                    @if ($avatar)<img src="{{ $avatar->hasGeneratedConversion('thumb') ? $avatar->getUrl('thumb') : $avatar->getUrl() }}" alt="" class="size-16 rounded-full object-cover" width="64" height="64" loading="lazy">@endif
                    <div>
                        <p class="text-eyebrow text-fg-muted">Written by</p>
                        <p class="mt-1 text-h4"><a href="{{ url('/insights/author/'.$entity->author->slug) }}" class="hover:text-brand">{{ $entity->author->name }}</a></p>
                        @if ($entity->author->role_title)<p class="text-body-sm text-fg-secondary">{{ $entity->author->role_title }}</p>@endif
                        <x-ui.prose :html="$entity->author->bio" class="mt-3 text-body-sm" />
                    </div>
                </div>
            </x-ui.section>
        @endif
    </article>

    <x-sections.faq-list :faqs="$entity->faqs" />

    @if ($related['services']->isNotEmpty() || $related['products']->isNotEmpty() || $related['solutions']->isNotEmpty() || $related['industries']->isNotEmpty())
        <x-ui.section theme="neutral">
            <x-ui.section-header title="Related capabilities" class="mb-10" />
            <x-ui.grid :cols="3">
                @foreach ($related['services'] as $service)<x-cards.service :service="$service" show-category />@endforeach
                @foreach ($related['products'] as $product)<x-cards.product :product="$product" />@endforeach
                @foreach ($related['solutions'] as $solution)<x-cards.solution :solution="$solution" />@endforeach
                @foreach ($related['industries'] as $industry)<x-cards.industry :industry="$industry" />@endforeach
            </x-ui.grid>
        </x-ui.section>
    @endif

    <x-sections.related-grid :items="$related['articles']" heading="Keep reading" card="article" />

    @if ($cta)
        <x-cta.band :cta="$cta" />
    @endif
</x-layouts.app>
