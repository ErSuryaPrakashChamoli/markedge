<?php

namespace App\Cms;

/**
 * The sections each public template renders below its hero, in their default order.
 * Editors reorder them per record (the `section_order` column); the hero always stays first.
 * Keys double as the named slots of <x-cms.section-layout> in the templates, so a key here
 * must match a slot there. "blocks" is the record's own list of custom sections.
 */
class SectionLayout
{
    public const string CUSTOM_SECTIONS = 'blocks';

    /**
     * Section labels keyed by section key, per host (morph alias), in default page order.
     *
     * @var array<string, array<string, string>>
     */
    private const array SECTIONS = [
        'page' => [
            'blocks' => 'Custom sections',
            'form' => 'Form (form and contact templates)',
            'faqs' => 'FAQs',
            'cta' => 'Call to action',
        ],
        'landing_page' => [
            'blocks' => 'Custom sections',
            'form' => 'Form',
            'faqs' => 'FAQs',
            'cta' => 'Call to action',
        ],
        'product' => [
            'overview' => 'Overview',
            'features' => 'Features',
            'modules' => 'Modules',
            'benefits' => 'Benefits',
            'use_cases' => 'Use cases',
            'screenshots' => 'Screenshots',
            'integrations' => 'Integrations',
            'deployment' => 'Deployment options',
            'security' => 'Security',
            'documentation' => 'Documentation link',
            'technologies' => 'Technologies',
            'blocks' => 'Custom sections',
            'industries' => 'Built for (industries)',
            'testimonials' => 'Testimonials',
            'case_studies' => 'Case studies',
            'faqs' => 'FAQs',
            'solutions' => 'Solutions',
            'related_services' => 'Related services',
            'insights' => 'Insights',
            'cta' => 'Demo form / call to action',
        ],
        'service' => [
            'overview' => 'Overview',
            'benefits' => 'Benefits',
            'features' => 'What we deliver',
            'process' => 'How we work',
            'deliverables' => 'Deliverables',
            'technologies' => 'Technologies',
            'blocks' => 'Custom sections',
            'industries' => 'Industries',
            'solutions' => 'Solutions',
            'products' => 'Products',
            'case_studies' => 'Related work',
            'insights' => 'Insights',
            'faqs' => 'FAQs',
            'related_services' => 'Related services',
            'cta' => 'Call to action',
        ],
        'service_category' => [
            'description' => 'Description',
            'services' => 'Services in this category',
            'blocks' => 'Custom sections',
            'products' => 'Products',
            'faqs' => 'FAQs',
            'cta' => 'Call to action',
        ],
        'solution' => [
            'problem' => 'The problem',
            'approach' => 'How Markedge solves it',
            'services' => 'Services',
            'products' => 'Products',
            'outcomes' => 'What changes (outcomes)',
            'technologies' => 'Technologies',
            'blocks' => 'Custom sections',
            'industries' => 'Where this applies (industries)',
            'case_studies' => 'Related work',
            'insights' => 'Insights',
            'faqs' => 'FAQs',
            'cta' => 'Call to action',
        ],
        'industry' => [
            'description' => 'Description',
            'challenges' => 'Business challenges',
            'solutions' => 'Solutions',
            'services' => 'Services',
            'products' => 'Products',
            'technologies' => 'Technologies',
            'blocks' => 'Custom sections',
            'case_studies' => 'Work in this industry',
            'insights' => 'Insights',
            'faqs' => 'FAQs',
            'cta' => 'Call to action',
        ],
        'case_study' => [
            'outcomes' => 'Outcomes',
            'challenge' => 'The challenge',
            'solution' => 'The approach and solution',
            'implementation' => 'Implementation',
            'results' => 'Results',
            'gallery' => 'Gallery',
            'technologies' => 'Technologies',
            'blocks' => 'Custom sections',
            'services' => 'Services delivered',
            'products' => 'Products used',
            'cta' => 'Call to action',
        ],
    ];

    /**
     * @return array<string, string>
     */
    public static function labels(string $host): array
    {
        return self::SECTIONS[$host] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public static function defaultOrder(string $host): array
    {
        return array_keys(self::labels($host));
    }

    /**
     * The order to render: the saved keys that still exist, then every section the saved
     * order does not mention, slotted in right after the section it follows by default.
     *
     * @return array<int, string>
     */
    public static function resolve(string $host, mixed $saved): array
    {
        $defaults = self::defaultOrder($host);

        if (! is_array($saved)) {
            return $defaults;
        }

        $order = array_values(array_unique(array_filter(
            $saved,
            fn (mixed $key): bool => is_string($key) && in_array($key, $defaults, true),
        )));

        foreach ($defaults as $index => $key) {
            if (in_array($key, $order, true)) {
                continue;
            }

            $position = $index === 0 ? 0 : array_search($defaults[$index - 1], $order, true) + 1;

            array_splice($order, $position, 0, [$key]);
        }

        return $order;
    }

    /**
     * The column value for a submitted order: null while it matches the default, so records
     * nobody has rearranged keep following the default order.
     */
    public static function toStoredValue(string $host, mixed $order): ?string
    {
        if (is_string($order)) {
            $order = json_decode($order, true);
        }

        $resolved = self::resolve($host, $order);

        return $resolved === self::defaultOrder($host) ? null : json_encode($resolved);
    }
}
