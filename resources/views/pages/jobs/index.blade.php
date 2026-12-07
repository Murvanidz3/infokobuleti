<x-layout.app :title="__('site.jobs.title')" :description="__('site.jobs.subtitle')" :seo="['page' => 'jobs']">
    <x-page-header :title="__('site.jobs.title')" :subtitle="__('site.jobs.subtitle')"
                   :breadcrumbs="[['label' => __('nav.home'), 'url' => localized_route('home')], ['label' => __('nav.jobs')]]" />
    <x-ad-banner placement="listing_results" class="container-page" />
    <livewire:listings.vacancy-index />
</x-layout.app>
