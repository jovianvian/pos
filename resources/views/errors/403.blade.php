@include('errors.layout', [
    'code' => 403,
    'eyebrow' => 'Akses Ditolak',
    'title' => 'Role kamu tidak punya akses ke halaman ini.',
    'message' => $exception->getMessage() ?: 'Hubungi owner atau super admin jika akses ini memang diperlukan.',
])
