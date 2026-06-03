<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Claim;
use app\common\model\Order;
use think\Db;

/**
 * 订单财务退单
 */
class OrderRefundService
{
    /**
     * 财务退单（已通过且未关联售后单）
     *
     * @throws \Exception
     */
    public static function refund($orderId, array $params, $adminId)
    {
        $refundAmount = round((float)($params['refund_amount'] ?? 0), 2);

        if ($refundAmount <= 0) {
            throw new \Exception('请填写退单金额');
        }

        Db::startTrans();
        try {
            $order = Order::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            if ($order->status !== 'approved') {
                throw new \Exception('仅「已通过」状态的订单可退单');
            }
            if (self::hasClaim((int)$order->id)) {
                throw new \Exception('该订单已关联售后单，无法退单');
            }

            $serviceFee = round((float)($order->service_fee > 0 ? $order->service_fee : $order->amount), 2);
            if ($refundAmount > $serviceFee) {
                throw new \Exception('退单金额不能大于合同服务费用（¥' . number_format($serviceFee, 2, '.', '') . '）');
            }

            $now = time();
            $order->save([
                'status'          => 'refunded',
                'refund_amount'   => $refundAmount,
                'refund_time'     => $now,
                'refund_admin_id' => (int)$adminId,
                'contract_voided' => 1,
                'updatetime'      => $now,
            ]);

            Db::commit();
            return $order;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function hasClaim($orderId)
    {
        return Claim::where('order_id', (int)$orderId)->count() > 0;
    }

    public static function getMaxRefundAmount(Order $order)
    {
        return round((float)($order->service_fee > 0 ? $order->service_fee : $order->amount), 2);
    }
}
