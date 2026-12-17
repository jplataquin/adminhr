@props([
    'tab_scope' => '',
])

<div {{ $attributes->merge(['data-controller' => '/js/controllers/tabs.js', 'tab-scope' => $tab_scope]) }}>
    {{$slot}}
</div>
