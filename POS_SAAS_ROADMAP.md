# POS SaaS Roadmap (Tahap Implementasi)

Dokumen ini menyesuaikan pola coding dari aplikasi `perpustakaan`:
- Blade-based (non-SPA)
- CSS/JS terpusat di `public/css` dan `public/js`
- Interaksi UI via vanilla JS ringan

## Sudah Dikerjakan (Tahap 1 Fondasi)

1. Struktur Laravel project baru: `pos-saas-core`
2. Fondasi multi-tenant:
   - `tenants`
   - `tenant_settings`
   - `subscription_plans`
   - `tenant_subscriptions`
3. Fondasi role-permission custom:
   - `roles`
   - `permissions`
   - `role_user`
   - `permission_role`
4. Fondasi cabang, produk, stok, order, payment, shift:
   - `branches`, `customers`
   - `categories`, `units`, `products`, `product_variants`, `product_branch_prices`
   - `stocks`, `stock_movements`, `suppliers`
   - `shifts`, `cash_movements`
   - `orders`, `order_items`, `payment_methods`, `payments`
5. Middleware tenant/subscription:
   - `tenant.context`
   - `tenant.active`
   - `tenant.subscription`
6. Service awal:
   - `TenantContextService`
   - `InvoiceNumberService`
   - `SubscriptionLimitService`
   - `POSCheckoutService` (transaksional)
7. UI skeleton:
   - login page
   - dashboard page
   - POS page (cart JS dasar)
8. Asset policy:
   - `public/css/style.css`
   - `public/js/app.js`
   - `public/js/pages/pos.js`
9. Seeder demo akun:
   - `superadmin@example.com / password`
   - `owner@example.com / password`
   - `admin@example.com / password`
   - `cashier@example.com / password`

## Tahap Berikutnya (Tahap 2)

1. Modul tenant management full CRUD (super admin)
2. Modul branches/users/roles/permissions UI lengkap
3. Modul product + variant + price per branch UI lengkap
4. Modul inventory movement + supplier + PO basic
5. POS checkout endpoint + receipt printable
6. Shift open/close + cash movement
7. Reporting dashboard per role
8. Policy + request validation per modul
9. Test fitur kritikal tenant isolation + checkout + stock

