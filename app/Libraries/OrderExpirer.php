<?php

namespace App\Libraries;

/**
 * Melepas stok dari pesanan "pending" yang sudah lewat batas bayar (15 menit).
 * Dipanggil otomatis dari BaseController, paling sering sekali per 30 detik,
 * jadi tidak perlu cron untuk demo.
 */
class OrderExpirer
{
    public static function run(bool $force = false): int
    {
        try {
            if (! $force) {
                $last = cache('order_expirer_last');
                if ($last !== null && time() - (int) $last < 30) {
                    return 0;
                }
                cache()->save('order_expirer_last', time(), 120);
            }
        } catch (\Throwable $e) {
            // cache bermasalah: tetap jalan tanpa pembatasan
        }

        $db  = \Config\Database::connect();
        $ids = $db->table('orders')
            ->select('id')
            ->where('status', 'pending')
            ->where('expires_at <', date('Y-m-d H:i:s'))
            ->limit(100)
            ->get()->getResultArray();

        $n = 0;
        foreach ($ids as $row) {
            $db->transBegin();
            try {
                // Atomic: hanya satu proses yang berhasil mengubah pending -> expired
                $db->table('orders')->set('status', 'expired')
                    ->where('id', $row['id'])->where('status', 'pending')->update();

                if ($db->affectedRows() === 1) {
                    $items = $db->table('order_items')->where('order_id', $row['id'])->get()->getResultArray();
                    foreach ($items as $it) {
                        $db->table('ticket_types')
                            ->set('reserved_count', 'reserved_count - ' . (int) $it['quantity'], false)
                            ->where('id', $it['ticket_type_id'])
                            ->update();
                    }
                    $n++;
                }
                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
                log_message('error', 'OrderExpirer gagal: ' . $e->getMessage());
            }
        }

        return $n;
    }
}
