<?php

namespace App\Services;

use App\Models\Promotion;
use App\Models\TenantSetting;
use Illuminate\Support\Collection;

class PromotionService
{
    public function resolveDiscount(
        int $tenantId,
        int $branchId,
        Collection $items,
        float $subtotal,
        TenantSetting $settings,
        ?string $promoCode = null,
        float $manualDiscount = 0
    ): array {
        $promoCode = trim((string) $promoCode);
        $manualDiscount = max(0, $manualDiscount);

        if (!$settings->enable_discount) {
            if ($promoCode !== '' || $manualDiscount > 0) {
                abort(422, 'Diskon sedang dinonaktifkan untuk tenant ini.');
            }

            return ['amount' => 0, 'label' => null];
        }

        $manualAmount = min($manualDiscount, $subtotal);
        $promo = $this->bestPromotion($tenantId, $branchId, $items, $subtotal, $promoCode);
        $promoAmount = $promo ? $this->calculateDiscount($promo, $subtotal) : 0;

        if ($manualAmount >= $promoAmount) {
            return [
                'amount' => round($manualAmount, 2),
                'label' => $manualAmount > 0 ? 'Manual discount' : null,
            ];
        }

        return [
            'amount' => round($promoAmount, 2),
            'label' => $promo->code ? 'Promo '.$promo->code : 'Promo '.$promo->name,
        ];
    }

    private function bestPromotion(int $tenantId, int $branchId, Collection $items, float $subtotal, string $promoCode): ?Promotion
    {
        $query = Promotion::query()
            ->with('rules')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where('minimum_purchase', '<=', $subtotal)
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhereDate('starts_at', '<=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', now()->toDateString());
            });

        if ($promoCode !== '') {
            $query->where('code', $promoCode);
        } else {
            $query->whereNull('code');
        }

        return $query
            ->get()
            ->filter(fn (Promotion $promotion) => $this->rulesMatch($promotion, $branchId, $items))
            ->sortByDesc(fn (Promotion $promotion) => $this->calculateDiscount($promotion, $subtotal))
            ->first();
    }

    private function rulesMatch(Promotion $promotion, int $branchId, Collection $items): bool
    {
        if ($promotion->rules->isEmpty()) {
            return true;
        }

        return $promotion->rules->contains(function ($rule) use ($branchId, $items) {
            return match ($rule->rule_type) {
                'branch' => (int) $rule->rule_value === $branchId,
                'product' => $items->contains(fn ($item) => (int) $item['product']->id === (int) $rule->rule_value),
                'category' => $items->contains(fn ($item) => (int) $item['product']->category_id === (int) $rule->rule_value),
                default => false,
            };
        });
    }

    private function calculateDiscount(Promotion $promotion, float $subtotal): float
    {
        $value = (float) $promotion->discount_value;

        if ($promotion->discount_type === 'percent') {
            return min($subtotal, $subtotal * (min($value, 100) / 100));
        }

        return min($subtotal, $value);
    }
}
