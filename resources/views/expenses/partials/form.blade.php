<div class="form-grid">
    <div class="form-group">
        <label for="{{ $prefix }}_branch_id">Cabang</label>
        <select id="{{ $prefix }}_branch_id" name="branch_id">
            <option value="">Semua Cabang / Pusat</option>
            @foreach($branches as $branch)
                <option value="{{ $branch->id }}" @selected(old('branch_id', $expense?->branch_id) == $branch->id)>
                    {{ $branch->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="{{ $prefix }}_category">Kategori Beban</label>
        <select id="{{ $prefix }}_category" name="category" required>
            @foreach($categories as $key => $label)
                <option value="{{ $key }}" @selected(old('category', $expense?->category ?? 'other') === $key)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="{{ $prefix }}_expense_date">Tanggal</label>
        <input id="{{ $prefix }}_expense_date" type="date" name="expense_date" value="{{ old('expense_date', optional($expense?->expense_date)->format('Y-m-d') ?? now()->toDateString()) }}" required>
    </div>

    <div class="form-group">
        <label for="{{ $prefix }}_amount">Jumlah</label>
        <input id="{{ $prefix }}_amount" type="number" name="amount" min="1" step="0.01" value="{{ old('amount', $expense?->amount) }}" placeholder="Contoh: 2500000" required>
    </div>

    <div class="form-group">
        <label for="{{ $prefix }}_payment_method">Metode Pembayaran</label>
        <select id="{{ $prefix }}_payment_method" name="payment_method" required>
            @foreach($paymentMethods as $key => $label)
                <option value="{{ $key }}" @selected(old('payment_method', $expense?->payment_method ?? 'cash') === $key)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="{{ $prefix }}_payee">Dibayar Kepada</label>
        <input id="{{ $prefix }}_payee" type="text" name="payee" value="{{ old('payee', $expense?->payee) }}" placeholder="Nama staff/vendor/pemilik sewa">
    </div>

    <div class="form-group span-2">
        <label for="{{ $prefix }}_description">Deskripsi</label>
        <input id="{{ $prefix }}_description" type="text" name="description" value="{{ old('description', $expense?->description) }}" placeholder="Contoh: Gaji kasir bulan Juni" required>
    </div>

    <div class="form-group">
        <label for="{{ $prefix }}_reference_number">Nomor Referensi</label>
        <input id="{{ $prefix }}_reference_number" type="text" name="reference_number" value="{{ old('reference_number', $expense?->reference_number) }}" placeholder="Nomor transfer/invoice">
    </div>

    <div class="form-group span-2">
        <label for="{{ $prefix }}_notes">Catatan</label>
        <textarea id="{{ $prefix }}_notes" name="notes" rows="3" placeholder="Catatan tambahan jika ada">{{ old('notes', $expense?->notes) }}</textarea>
    </div>
</div>
