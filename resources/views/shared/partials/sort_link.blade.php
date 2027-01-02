@php
    $active = request('sort_by') === $column;
    $asc = $active && request('sort_dir') === 'asc';
@endphp
<a class="text-reset text-decoration-none text-nowrap"
    href="{{ request()->fullUrlWithQuery(['sort_by' => $column, 'sort_dir' => $asc ? 'desc' : 'asc', 'tab' => $tab, 'page_p' => null, 'page_m' => null, 'page_d' => null, 'page_t' => null]) }}">
    {{ $label }}
    <i class="bi {{ $active ? ($asc ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up opacity-50' }}"></i>
</a>
