<?php

declare(strict_types=1);

/**
 * 静的テンプレート テストアプリ: デモデータ投入（顧客 24 件・注文 60 件）。
 */
final class M261217120002_seed_demo_data extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $names = [
            '佐藤 太郎', '鈴木 花子', '高橋 一郎', '田中 美咲', '伊藤 健', '渡辺 直子',
            '山本 大輔', '中村 さくら', '小林 誠', '加藤 由美', '吉田 翔', '山田 恵子',
        ];
        $cities = ['Tokyo', 'Osaka', 'Nagoya', 'Fukuoka'];

        $customers = [];
        for ($i = 1; $i <= 24; $i++) {
            $customers[] = [
                'name' => $names[($i - 1) % \count($names)],
                'email' => sprintf('customer%02d@example.test', $i),
                'city' => $cities[$i % \count($cities)],
                'age' => 20 + (($i * 3) % 30),
                'created_at' => sprintf('2026-01-%02d 10:00:00', $i),
            ];
        }
        $this->batchInsert('customers', $customers);

        $items = ['ノートPC', 'マウス', 'キーボード', 'ディスプレイ', 'ヘッドセット', 'ケーブル'];
        $orders = [];
        for ($i = 1; $i <= 60; $i++) {
            $orders[] = [
                'customer_id' => (($i * 7) % 24) + 1,
                'item' => $items[$i % \count($items)],
                'point' => (($i * 13) % 8) * 100,
                'ordered_at' => sprintf('2026-02-%02d %02d:00:00', ($i % 28) + 1, ($i % 12) + 8),
            ];
        }
        $this->batchInsert('orders', $orders);
    }

    public function down(): void
    {
        $this->execute('DELETE FROM orders');
        $this->execute('DELETE FROM customers');
    }
}
