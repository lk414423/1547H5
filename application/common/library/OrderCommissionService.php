<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Channel;
use app\common\model\ChannelCommissionLog;
use app\common\model\Order;
use app\common\model\Sales;
use app\common\model\SalesCommissionLog;
use think\Db;

/**
 * 订单佣金结算（财务确认收款后）
 */
class OrderCommissionService
{
    /**
     * 财务确认收款并结算佣金
     *
     * @throws \Exception
     */
    public static function confirmPayment($orderId, $paymentPlatform, $arrivalDate)
    {
        $paymentPlatform = trim((string)$paymentPlatform);
        $arrivalDate = trim((string)$arrivalDate);
        if ($paymentPlatform === '') {
            throw new \Exception('请填写收款平台');
        }
        if ($arrivalDate === '') {
            throw new \Exception('请选择到账日期');
        }
        $arrivalTimestamp = strtotime($arrivalDate . ' 00:00:00');
        if (!$arrivalTimestamp) {
            throw new \Exception('到账日期格式无效');
        }

        Db::startTrans();
        try {
            $order = Order::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            if ($order->status !== 'approved') {
                throw new \Exception('仅「已通过」状态的订单可确认收款');
            }
            if (self::isCommissionSettled($order)) {
                throw new \Exception('该订单佣金已结算');
            }

            $amount = round((float)$order->amount, 2);
            if ($amount <= 0) {
                throw new \Exception('订单金额无效');
            }

            $salesCommission = self::calcCommissionAmount(
                $amount,
                ProductService::getCommissionRate((int)$order->product_id, 'sales', (int)$order->sales_id)
            );

            self::settleSalesCommission($order, $salesCommission);

            if ((int)$order->channel_id > 0) {
                $channelCommission = self::calcCommissionAmount(
                    $amount,
                    ProductService::getCommissionRate((int)$order->product_id, 'channel', (int)$order->channel_id)
                );
                self::settleChannelCommission($order, $channelCommission);
            }

            $now = time();
            $order->save([
                'status'                 => 'payment_confirmed',
                'commission'             => $salesCommission,
                'payment_platform'       => $paymentPlatform,
                'payment_arrival_date'   => date('Y-m-d', $arrivalTimestamp),
                'payment_confirm_time'   => $now,
                'paytime'                => $arrivalTimestamp,
                'completetime'           => $now,
                'updatetime'             => $now,
            ]);

            Db::commit();
            return $order;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function isCommissionSettled(Order $order)
    {
        return SalesCommissionLog::where('order_id', (int)$order->id)
            ->where('type', 'earn')
            ->count() > 0;
    }

    protected static function calcCommissionAmount($amount, $rate)
    {
        return round((float)$amount * (float)$rate / 100, 2);
    }

    protected static function settleSalesCommission(Order $order, $commission)
    {
        if ($commission <= 0) {
            return;
        }

        $exists = SalesCommissionLog::where('order_id', (int)$order->id)
            ->where('sales_id', (int)$order->sales_id)
            ->where('type', 'earn')
            ->count();
        if ($exists > 0) {
            return;
        }

        $sales = Sales::lock(true)->find($order->sales_id);
        if (!$sales) {
            throw new \Exception('销售不存在');
        }

        $before = round((float)$sales->remain_commission, 2);
        $after = round($before + $commission, 2);
        $amount = round((float)$order->amount, 2);

        $sales->remain_commission = number_format($after, 2, '.', '');
        $sales->total_commission = number_format(
            round((float)$sales->total_commission + $commission, 2),
            2,
            '.',
            ''
        );
        $sales->order_count = (int)$sales->order_count + 1;
        $sales->sales_amount = number_format(
            round((float)$sales->sales_amount + $amount, 2),
            2,
            '.',
            ''
        );
        $sales->save();

        SalesCommissionLog::create([
            'sales_id'    => (int)$order->sales_id,
            'product_id'  => (int)$order->product_id,
            'type'        => 'earn',
            'money'       => $commission,
            'before'      => $before,
            'after'       => $after,
            'reason'      => '订单佣金 ' . $order->order_sn,
            'order_id'    => (int)$order->id,
            'createtime'  => time(),
        ]);
    }

    protected static function settleChannelCommission(Order $order, $commission)
    {
        if ($commission <= 0 || (int)$order->channel_id <= 0) {
            return;
        }

        $exists = ChannelCommissionLog::where('order_id', (int)$order->id)
            ->where('channel_id', (int)$order->channel_id)
            ->where('type', 'earn')
            ->count();
        if ($exists > 0) {
            return;
        }

        $channel = Channel::lock(true)->find($order->channel_id);
        if (!$channel) {
            throw new \Exception('渠道不存在');
        }

        $before = round((float)$channel->remain_commission, 2);
        $after = round($before + $commission, 2);
        $amount = round((float)$order->amount, 2);

        $channel->remain_commission = number_format($after, 2, '.', '');
        $channel->total_commission = number_format(
            round((float)$channel->total_commission + $commission, 2),
            2,
            '.',
            ''
        );
        $channel->order_count = (int)$channel->order_count + 1;
        $channel->sales_amount = number_format(
            round((float)$channel->sales_amount + $amount, 2),
            2,
            '.',
            ''
        );
        $channel->save();

        ChannelCommissionLog::create([
            'channel_id'   => (int)$order->channel_id,
            'type'         => 'earn',
            'money'        => $commission,
            'before'       => $before,
            'after'        => $after,
            'reason'       => '订单佣金 ' . $order->order_sn,
            'order_id'     => (int)$order->id,
            'createtime'   => time(),
        ]);
    }
}
