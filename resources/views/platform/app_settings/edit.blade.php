@extends('layouts.app')

@section('content')
    <section class="card form-card">
        <div class="row-head">
            <div>
                <h1>Platform App Settings</h1>
                <p class="muted">Khusus super admin. Setting global aplikasi, bukan setting tenant restoran.</p>
            </div>
        </div>

        <form method="post" action="{{ route('platform.app-settings.update') }}" class="form-stack">
            @csrf
            @method('put')

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-left">Key</th>
                            <th>Type</th>
                            <th class="text-left">Value</th>
                            <th class="text-left">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody id="appSettingsRows">
                        @forelse($settings as $index => $setting)
                            <tr>
                                <td class="text-left"><input name="settings[{{ $index }}][key]" value="{{ $setting->key }}" required></td>
                                <td>
                                    <select name="settings[{{ $index }}][type]">
                                        @foreach(['string', 'boolean', 'integer', 'json'] as $type)
                                            <option value="{{ $type }}" @selected($setting->type === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-left"><input name="settings[{{ $index }}][value]" value="{{ $setting->value }}"></td>
                                <td class="text-left"><input name="settings[{{ $index }}][description]" value="{{ $setting->description }}"></td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-left"><input name="settings[0][key]" value="portfolio_landing_enabled" required></td>
                                <td>
                                    <select name="settings[0][type]">
                                        <option value="boolean">boolean</option>
                                        <option value="string">string</option>
                                        <option value="integer">integer</option>
                                        <option value="json">json</option>
                                    </select>
                                </td>
                                <td class="text-left"><input name="settings[0][value]" value="true"></td>
                                <td class="text-left"><input name="settings[0][description]" value="Aktifkan landing portfolio root domain."></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan Settings</button>
            </div>
        </form>
    </section>
@endsection
