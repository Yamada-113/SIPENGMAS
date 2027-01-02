<form action="{{ url()->current() }}" method="GET" class="d-flex">
    @if (request('tab'))
        <input type="hidden" name="tab" value="{{ request('tab') }}">
    @endif
    @if (request('year'))
        <input type="hidden" name="year" value="{{ request('year') }}">
    @endif
    @foreach (['acuan_akreditasi', 'dosen_id', 'sort_by', 'sort_dir'] as $param)
        @if (request()->filled($param))
            <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
        @endif
    @endforeach
    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
    <div class="input-group shadow-sm">
        <input type="text" name="search" class="form-control border-0 px-3" placeholder="Cari judul..."
            value="{{ request('search') }}" style="min-width: 250px;">
        <button class="btn btn-primary px-3" type="submit">
            <i class="bi bi-search"></i>
        </button>
    </div>
</form>

@if (isset($years) && count($years) > 0)
    @php $allowAllYears = $allowAllYears ?? false; @endphp
    <div class="dropdown shadow-sm ms-2">
        <button class="btn btn-white border dropdown-toggle bg-white text-dark" type="button" id="dropdownYear"
            data-bs-toggle="dropdown" aria-expanded="false">
            Tahun: <strong>{{ $allowAllYears && $selectedYear === null ? 'Semua tahun' : ($selectedYear ?? date('Y')) }}</strong>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            @if ($allowAllYears)
                <li>
                    <a href="{{ request()->fullUrlWithQuery(['year' => '']) }}"
                        class="dropdown-item {{ $selectedYear === null ? 'active' : '' }}"
                        onclick="if(typeof changeYear === 'function') { changeYear(''); return false; }">
                        Semua tahun
                    </a>
                </li>
            @endif
            @foreach ($years as $y)
                <li>
                    <a href="{{ request()->fullUrlWithQuery(['year' => $y]) }}"
                        class="dropdown-item {{ $selectedYear == $y ? 'active' : '' }}"
                        onclick="if(typeof changeYear === 'function') { changeYear({{ $y }}); return false; }">
                        {{ $y }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
