@props(['data', 'host' => null, 'preview' => false])
<x-sections.newsletter :heading="$data['heading'] ?? null" :heading-tag="$data['heading_tag'] ?? null" :intro="$data['intro'] ?? null" :intro-tag="$data['intro_tag'] ?? null" :button-label="$data['button_label'] ?? null" :theme="$data['theme'] ?? 'light'" :id="$data['anchor'] ?? null" />
