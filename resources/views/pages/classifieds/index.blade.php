@php($heading = \App\Support\Categories\ClassifiedPageHeading::forSlug(request('category')))

<x-layout.app :title="$heading['title']" :description="__('site.classifieds.subtitle')" :seo="['page' => 'classifieds', 'vars' => ['title' => $heading['title']]]">
    <livewire:listings.classified-index />
</x-layout.app>
