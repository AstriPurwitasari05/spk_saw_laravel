<form action="{{ $rute }}" method="POST" class="row g-2 align-items-end mt-2 mb-3"
      onsubmit="return confirm('Kode seluruh data akan disusun ulang menurut urutan data. Lanjutkan?')">
    @csrf
    <div class="col-auto">
        <label class="form-label small fw-bold mb-1">Awalan kode</label>
        <input type="text" name="awalan" value="{{ old('awalan', $contoh) }}" maxlength="10"
               class="form-control form-control-sm @error('awalan') is-invalid @enderror" style="width:110px">
        @error('awalan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-auto">
        <label class="form-label small fw-bold mb-1">Jumlah digit</label>
        <input type="number" name="lebar" min="1" max="4" value="{{ old('lebar', 1) }}"
               class="form-control form-control-sm" style="width:90px">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-secondary">Susun Ulang Kode</button>
    </div>
    <div class="col-12 small text-muted">
        Contoh hasil: {{ $contoh }}1, {{ $contoh }}2, {{ $contoh }}3, dan seterusnya.
        Jumlah digit 2 menghasilkan {{ $contoh }}01, {{ $contoh }}02, dan seterusnya.
    </div>
</form>