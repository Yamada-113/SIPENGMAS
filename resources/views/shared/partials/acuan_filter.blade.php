{{-- H-09: Filter tahun acuan akreditasi --}}
<label for="recap-acuan" class="form-label small fw-semibold">Acuan</label>
<select id="recap-acuan" name="acuan_akreditasi" class="form-select @error('acuan_akreditasi') is-invalid @enderror"
    onchange="this.form.year.value = ''; this.form.submit()">
    <option value="">Tanpa acuan</option>
    @foreach (['TS', 'TS-1', 'TS-2'] as $acuan)
        @php
            $kode = \App\Support\AkreditasiFilter::normalize($acuan);
        @endphp
        <option value="{{ $acuan }}" @selected($filters['acuan_akreditasi'] === $kode)>
            {{ $acuan }} ({{ \App\Support\AkreditasiFilter::yearFor($kode) }})
        </option>
    @endforeach
</select>
@error('acuan_akreditasi')
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror
