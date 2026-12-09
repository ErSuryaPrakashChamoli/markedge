{{-- Service skeleton (architecture §10.2). Every section hides itself when its data is empty; editors set their order (App\Cms\SectionLayout). --}}
<x-layouts.app :meta="$meta" :preview="$preview">
    <x-sections.entity-hero :eyebrow="$entity->category?->name" :title="$entity->name" :intro="$entity->tagline ?: $entity->short_description" :breadcrumbs="$breadcrumbs" :media="$entity->getFirstMedia('hero')" :cta="$cta" :entity-name="$entity->name" />

    <x-cms.section-layout :order="$entity->section_order">
        <x-slot:overview>
            <x-sections.rich-content :html="$entity->overview" heading="Overview" />
        </x-slot:overview>

        <x-slot:benefits>
            <x-sections.feature-list :items="$entity->benefits ?? []" heading="Benefits" theme="neutral" id="benefits" />
        </x-slot:benefits>

        <x-slot:features>
            <x-sections.feature-list :items="$entity->features ?? []" heading="What we deliver" id="capabilities" />
        </x-slot:features>

        <x-slot:process>
            <x-sections.process-steps :steps="$entity->process ?? []" heading="How we work" theme="neutral" id="process" />
        </x-slot:process>

        <x-slot:deliverables>
            @if (filled($entity->deliverables))
                <x-ui.section container="narrow" spacing="sm">
                    <h2 class="text-h3 mb-4">Deliverables</h2>
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ($entity->deliverables as $deliverable)
                            @if (filled($deliverable))<li class="flex items-start gap-2 text-body text-fg"><x-ui.icon name="heroicon-m-check" class="mt-1 size-4 text-brand" />{{ $deliverable }}</li>@endif
                        @endforeach
                    </ul>
                </x-ui.section>
            @endif
        </x-slot:deliverables>

        <x-slot:technologies>
            <x-sections.technology-strip :technologies="$entity->technologies" />
        </x-slot:technologies>

        <x-slot:blocks>
            <x-cms.blocks :blocks="$blocks" :host="$entity" :preview="$preview" />
        </x-slot:blocks>

        <x-slot:industries>
            <x-sections.related-grid :items="$related['industries']" heading="Industries" card="industry" :cols="4" />
        </x-slot:industries>

        <x-slot:solutions>
            <x-sections.related-grid :items="$related['solutions']" heading="Solutions this service supports" card="solution" theme="neutral" />
        </x-slot:solutions>

        <x-slot:products>
            <x-sections.related-grid :items="$related['products']" heading="Products that support this service" card="product" :cols="min(max($related['products']->count(), 2), 3)" />
        </x-slot:products>

        <x-slot:case_studies>
            <x-sections.related-grid :items="$related['caseStudies']" heading="Related work" card="case-study" theme="neutral" />
        </x-slot:case_studies>

        <x-slot:insights>
            <x-sections.related-grid :items="$related['articles']" heading="Insights" card="article" />
        </x-slot:insights>

        <x-slot:faqs>
            <x-sections.faq-list :faqs="$entity->faqs" theme="neutral" />
        </x-slot:faqs>

        <x-slot:related_services>
            <x-sections.related-grid :items="$related['services']" heading="Related services" card="service" :cols="min(max($related['services']->count(), 2), 4)" />
        </x-slot:related_services>

        <x-slot:cta>
            @if ($cta)
                <x-cta.band :cta="$cta" :entity="$entity->name" />
            @endif
        </x-slot:cta>
    </x-cms.section-layout>
</x-layouts.app>
