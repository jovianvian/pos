@include('errors.layout', [
    'code' => 500,
    'eyebrow' => 'Server Error',
    'title' => 'Ada masalah internal pada aplikasi.',
    'message' => 'Coba ulangi beberapa saat lagi. Jika masih terjadi, cek log Laravel untuk detail teknis.',
])
