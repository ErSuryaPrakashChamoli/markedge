{{-- Solution skeleton (architecture §11). --}}
<x-layouts.app :meta="$meta" :preview="$preview">
    <x-sections.entity-hero eyebrow="Solution" :title="$entity->name" :intro="$entity->tagline ?: $entity->short_description" :breadcrumbs="$breadcrumbs" :media="$entity->getFirstMedia('hero')" :cta="$cta" :entity-name="$entity->name" />

    <x-cms.section-layout :order="$entity->section_order">
        <x-slot:problem>
            <x-sections.rich-content :html="$entity->problem_statement" heading="The problem" />
        </x-slot:problem>

        <x-slot:approach>
            <x-sections.rich-content :html="$entity->approach" heading="How Markedge solves it" theme="neutral" />
        </x-slot:approach>

        <x-slot:services>
            <x-sections.related-grid :items="$entity->services" heading="Services that deliver this solution" card="service" :cols="min(max($entity->services->count(), 2), 3)" />
        </x-slot:services>

        <x-slot:products>
            <x-sections.related-grid :items="$entity->products" heading="Products that accelerate it" card="product" :cols="min(max($entity->products->count(), 2), 3)" theme="neutral" />
        </x-slot:products>

        <x-slot:outcomes>
            <x-sections.feature-list :items="collect($entity->outcomes ?? [])->map(fn ($o) => ['title' => $o['label'] ?? null, 'text' => $o['text'] ?? null])->all()" heading="What changes" :columns="2" id="outcomes" />
        </x-slot:outcomes>

        <x-slot:technologies>
            <x-sections.technology-strip :technologies="$entity->technologies" />
        </x-slot:technologies>

        <x-slot:blocks>
            <x-cms.blocks :blocks="$blocks" :host="$entity" :preview="$preview" />
        </x-slot:blocks>

        <x-slot:industries>
            <x-sections.related-grid :items="$entity->industries" heading="Where this applies" card="industry" :cols="4" />
        </x-slot:industries>

        <x-slot:case_studies>
            <x-sections.related-grid :items="$related['caseStudies']" heading="Related work" card="case-study" theme="neutral" />
        </x-slot:case_studies>

        <x-slot:insights>
            <x-sections.related-grid :items="$related['articles']" heading="Insights" card="article" />
        </x-slot:insights>

        <x-slot:faqs>
            <x-sections.faq-list :faqs="$entity->faqs" theme="neutral" />
        </x-slot:faqs>

        <x-slot:cta>
            @if ($cta)
                <x-cta.band :cta="$cta" :entity="$entity->name" />
            @endif
        </x-slot:cta>
    </x-cms.section-layout>
</x-layouts.app>
