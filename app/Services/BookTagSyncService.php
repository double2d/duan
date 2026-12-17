<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Tag;

class BookTagSyncService
{
    public const AUTO_TAG_SLUGS = ['ban-chay', 'giam-gia', 'sach-moi'];

    /**
     * Tự động đồng bộ 3 thẻ hệ thống:
     * - ban-chay: Top 6 sách có lượt mua > 0 cao nhất (không tính đơn hủy)
     * - giam-gia: Sách có sale_price < price
     * - sach-moi: Top 10% sách có năm xuất bản mới nhất
     */
    public static function syncAll(): void
    {
        $bestsellerTag = Tag::where('slug', 'ban-chay')->first();
        if ($bestsellerTag) {
            $bestsellerIds = Book::withSum([
                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled')),
            ], 'quantity')
                ->where('is_active', true)
                ->get()
                ->filter(fn ($b) => (int) ($b->sold_count ?? 0) > 0)
                ->sortByDesc('sold_count')
                ->take(6)
                ->pluck('id')
                ->all();

            $bestsellerTag->books()->sync($bestsellerIds);
        }

        $saleTag = Tag::where('slug', 'giam-gia')->first();
        if ($saleTag) {
            $saleIds = Book::whereNotNull('sale_price')
                ->whereColumn('sale_price', '<', 'price')
                ->pluck('id')
                ->all();

            $saleTag->books()->sync($saleIds);
        }

        $newTag = Tag::where('slug', 'sach-moi')->first();
        if ($newTag) {
            $totalActive = Book::where('is_active', true)->count();
            $limit = $totalActive > 0 ? (int) max(1, ceil($totalActive * 0.10)) : 0;

            $newIds = $limit > 0
                ? Book::where('is_active', true)
                    ->orderByDesc('published_year')
                    ->latest()
                    ->take($limit)
                    ->pluck('id')
                    ->all()
                : [];

            $newTag->books()->sync($newIds);
        }
    }
}
