<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Order;

/**
 * 订单业务审核
 */
class OrderAuditService
{
    /**
     * @throws \Exception
     */
    public static function approve($orderId, $adminId)
    {
        $order = Order::lock(true)->find((int)$orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }
        if ($order->status !== 'pending') {
            throw new \Exception('仅「待审核」状态的订单可通过审核');
        }

        $now = time();
        $order->save([
            'status'       => 'approved',
            'approve_time' => $now,
            'updatetime'   => $now,
        ]);

        return $order;
    }

    /**
     * @throws \Exception
     */
    public static function reject($orderId, $adminId, $remark = '')
    {
        $order = Order::lock(true)->find((int)$orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }
        if ($order->status !== 'pending') {
            throw new \Exception('仅「待审核」状态的订单可驳回');
        }

        $remark = trim((string)$remark);
        $now = time();
        $order->save([
            'status'     => 'rejected',
            'remark'     => $remark !== '' ? $remark : (string)$order->remark,
            'updatetime' => $now,
        ]);

        return $order;
    }
}
