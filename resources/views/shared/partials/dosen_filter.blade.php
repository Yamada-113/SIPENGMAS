{{-- H-08: Filter rekap per dosen (ketua) --}}
<label for="recap-dosen" class="form-label mb-0 text-nowrap">Dosen</label>
<select id="recap-dosen" name="dosen_id" class="form-select @error('dosen_id') is-invalid @enderror"
    style="min-width: 220px;" onchange="this.form.submit()">
    <option value="">Semua dosen</option>
    {{-- Jaga pilihan tetap terkirim selagi daftar dosen dimuat --}}
    @if ($filters['dosen_id'] !== null)
        <option value="{{ $filters['dosen_id'] }}" selected>Memuat...</option>
    @endif
</select>
@error('dosen_id')
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const select = document.getElementById('recap-dosen');
            const selected = @json((string) ($filters['dosen_id'] ?? ''));

            try {
                const response = await fetch(@json(route('api.agregat_kinerja.index')), {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const { data } = await response.json();

                const options = data.map((dosen) => new Option(dosen.nama, dosen.user_id));
                select.replaceChildren(new Option('Semua dosen', ''), ...options);
                select.value = selected;
            } catch (error) {
                console.error(error);
                select.options[0].textContent = 'Daftar dosen gagal dimuat';
            }
        });
    </script>
@endpush
