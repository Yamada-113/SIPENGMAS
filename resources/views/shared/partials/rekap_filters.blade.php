{{-- Filter acuan akreditasi dan dosen untuk halaman bertab --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form id="rekap-filter-form" method="GET" action="{{ url()->current() }}" class="row g-3">
            <input type="hidden" name="tab" value="{{ request('tab') }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            @foreach (['search', 'sort_by', 'sort_dir', 'per_page'] as $param)
                @if (request()->filled($param))
                    <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
                @endif
            @endforeach
            <div class="col-12 col-md-4">
                @include('shared.partials.acuan_filter')
            </div>
            <div class="col-12 col-md-8">
                @include('shared.partials.dosen_filter')
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        // Tab berpindah tanpa muat ulang, jadi catat tab aktif supaya tidak balik ke tab awal.
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.querySelector('#rekap-filter-form input[name="tab"]');
            document.querySelectorAll('[data-bs-toggle="tab"]').forEach((button) => {
                button.addEventListener('click', () => { input.value = button.id.replace('-tab', ''); });
            });
        });
    </script>
@endpush
