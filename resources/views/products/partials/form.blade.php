@php
    $product = $product ?? null;
    $selectedType = old('product_type', $product?->product_type ?? request('type', 'physical'));
    $selectedType = $selectedType === 'regular' ? 'physical' : $selectedType;
    $bundleRows = old('bundle_items', $product?->bundleItems?->map(fn($item) => [
        'product_id' => $item->component_product_id,
        'qty' => $item->qty,
    ])->toArray() ?? []);
    $modifierRows = old('modifiers', $product?->modifiers?->map(fn($modifier) => [
        'id' => $modifier->id,
        'name' => $modifier->name,
        'price_delta' => $modifier->price_delta,
        'cost_delta' => $modifier->cost_delta,
        'is_active' => $modifier->is_active,
    ])->toArray() ?? []);
@endphp

<div class="form-grid">
    <div class="field span-2">
        <label>Nama Produk</label>
        <input name="name" value="{{ old('name', $product?->name) }}" required>
    </div>

    <div class="field">
        <label>Kategori</label>
        <select name="category_id">
            <option value="">Pilih Kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label>Unit</label>
        <select name="unit_id">
            <option value="">Pilih Unit</option>
            @foreach($units as $unit)
                <option value="{{ $unit->id }}" @selected((string) old('unit_id', $product?->unit_id) === (string) $unit->id)>{{ $unit->name }} ({{ $unit->symbol }})</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label>SKU</label>
        <input name="sku" value="{{ old('sku', $product?->sku) }}">
    </div>

    <div class="field">
        <label>Barcode</label>
        <input name="barcode" value="{{ old('barcode', $product?->barcode) }}">
    </div>

    <div class="field">
        <label>Harga Jual</label>
        <input type="number" step="0.01" min="0" name="sell_price" value="{{ old('sell_price', $product?->sell_price ?? 0) }}" required>
    </div>

    <div class="field">
        <label>Harga Modal</label>
        <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product?->cost_price ?? 0) }}" required>
    </div>

    <div class="field">
        <label>Tipe Produk</label>
        <select name="product_type" data-product-type>
            <option value="physical" @selected($selectedType === 'physical')>Non Paket - Produk Fisik</option>
            <option value="service" @selected($selectedType === 'service')>Non Paket - Jasa</option>
            <option value="bundle" @selected($selectedType === 'bundle')>Paket / Bundle</option>
        </select>
    </div>

    <div class="field field-checks">
        <label><input type="checkbox" name="track_stock" value="1" @checked(old('track_stock', $product?->track_stock ?? true)) data-track-stock> Track Stock</label>
        <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))> Aktif</label>
    </div>

    <div class="field span-2">
        <label>Deskripsi</label>
        <textarea name="description" rows="3">{{ old('description', $product?->description) }}</textarea>
    </div>
</div>

<div class="modifier-panel">
    <div class="row-head">
        <div>
            <h4>Modifier / Add-on Menu</h4>
            <p class="muted">Contoh: Extra Cheese, Large, No Ice, atau pilihan lain yang menambah harga.</p>
        </div>
        <button class="btn" type="button" data-add-modifier-row>Tambah Modifier</button>
    </div>

    <div class="modifier-items" data-modifier-items>
        @forelse($modifierRows as $index => $row)
            <div class="modifier-row" data-modifier-row>
                <input type="hidden" name="modifiers[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
                <input name="modifiers[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="Nama modifier">
                <input type="number" step="0.01" min="0" name="modifiers[{{ $index }}][price_delta]" value="{{ $row['price_delta'] ?? 0 }}" placeholder="Tambah harga">
                <input type="number" step="0.01" min="0" name="modifiers[{{ $index }}][cost_delta]" value="{{ $row['cost_delta'] ?? 0 }}" placeholder="Tambah modal">
                <label class="inline-check">
                    <input type="checkbox" name="modifiers[{{ $index }}][is_active]" value="1" @checked($row['is_active'] ?? true)>
                    Aktif
                </label>
                <button class="btn btn-danger" type="button" data-remove-modifier-row>Hapus</button>
            </div>
        @empty
            <div class="modifier-row" data-modifier-row>
                <input type="hidden" name="modifiers[0][id]" value="">
                <input name="modifiers[0][name]" placeholder="Nama modifier">
                <input type="number" step="0.01" min="0" name="modifiers[0][price_delta]" value="0" placeholder="Tambah harga">
                <input type="number" step="0.01" min="0" name="modifiers[0][cost_delta]" value="0" placeholder="Tambah modal">
                <label class="inline-check">
                    <input type="checkbox" name="modifiers[0][is_active]" value="1" checked>
                    Aktif
                </label>
                <button class="btn btn-danger" type="button" data-remove-modifier-row>Hapus</button>
            </div>
        @endforelse
    </div>
</div>

<div class="bundle-panel" data-bundle-panel>
    <div class="row-head">
        <div>
            <h4>Isi Paket</h4>
            <p class="muted">Pilih produk non paket yang menjadi komponen paket.</p>
        </div>
        <button class="btn" type="button" data-add-bundle-item>Tambah Isi</button>
    </div>

    <div class="bundle-items" data-bundle-items>
        @forelse($bundleRows as $index => $row)
            <div class="bundle-row">
                <select name="bundle_items[{{ $index }}][product_id]">
                    <option value="">Pilih produk isi paket</option>
                    @foreach($componentProducts as $component)
                        <option value="{{ $component->id }}" @selected((string) ($row['product_id'] ?? '') === (string) $component->id)>{{ $component->name }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="0.01" name="bundle_items[{{ $index }}][qty]" value="{{ $row['qty'] ?? 1 }}" placeholder="Qty">
                <button class="btn btn-danger" type="button" data-remove-bundle-item>Hapus</button>
            </div>
        @empty
            <div class="bundle-row">
                <select name="bundle_items[0][product_id]">
                    <option value="">Pilih produk isi paket</option>
                    @foreach($componentProducts as $component)
                        <option value="{{ $component->id }}">{{ $component->name }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="0.01" name="bundle_items[0][qty]" value="1" placeholder="Qty">
                <button class="btn btn-danger" type="button" data-remove-bundle-item>Hapus</button>
            </div>
        @endforelse
    </div>
</div>
