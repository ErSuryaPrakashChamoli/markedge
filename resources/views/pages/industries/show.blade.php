{{-- Industry skeleton (architecture §12). No experience claims: only linked records render. --}}
<x-layouts.app :meta="$meta" :preview="$preview">
    <x-sections.entity-hero eyebrow="Industry" :title="$entity->name" :intro="$entity->tagline ?: $entity->short_description" :breadcrumbs="$breadcrumbs" :media="$entity->getFirstMedia('hero')" :cta="$cta" :entity-name="$entity->name" />

    <x-cms.section-layout :order="$entity->section_order">
        <x-slot:description>
            <x-sections.rich-content :html="$entity->description" />
        </x-slot:description>

        <x-slot:challenges>
            <x-sections.feature-list :items="$entity->challenges ?? []" heading="Business challenges" theme="neutral" :columns="2" id="challenges" />
        </x-slot:challenges>

        <x-slot:solutions>
            <x-sections.related-grid :items="$entity->solutions" heading="Solutions" card="solution" :cols="min(max($entity->solutions->count(), 2), 3)" />
        </x-slot:solutions>

        <x-slot:services>
            <x-sections.related-grid :items="$entity->services" heading="Services" card="service" :cols="3" theme="neutral" />
        </x-slot:services>

        <x-slot:products>
            <x-sections.related-grid :items="$entity->products" heading="Products" card="product" :cols="min(max($entity->products->count(), 2), 3)" />
        </x-slot:products>

        <x-slot:technologies>
            <x-sections.technology-strip :technologies="$entity->technologies" />
        </x-slot:technologies>

        <x-slot:blocks>
            <x-cms.blocks :blocks="$blocks" :host="$entity" :preview="$preview" />
        </x-slot:blocks>

        <x-slot:case_studies>
            <x-sections.related-grid :items="$entity->caseStudies" heading="Work in this industry" card="case-study" theme="neutral" />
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
