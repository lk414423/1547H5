<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Sales;
use app\common\model\SalesCommissionLog;
use app\common\model\Order;
use app\common\model\SalesWithdraw;
use think\Db;

/**
 * 销售佣金明细业务
 */
class SalesCommissionService
{
    /**
     * 解析筛选参数
     */
    public static function parseFilters(array $params)
    {
        $productId = (int)($params['product_id'] ?? 0);
        $startTime = self::parseDateStart($params['start_date'] ?? '');
        $endTime = self::parseDateEnd($params['end_date'] ?? '');

        return [
            'product_id' => $productId,
            'start_time' => $startTime,
            'end_time'   => $endTime,
        ];
    }

    /**
     * 佣金页顶部汇总
     */
    public static function getSummary(Sales $sales, array $filters = [])
    {
        $salesId = (int)$sales->id;
        $pendingWithdraw = SalesWithdraw::where('sales_id', $salesId)
            ->where('status', 'pending')
            ->sum('amount');

        $orderCount = (int)self::buildOrderQuery($salesId, $filters)->count();
        $salesAmount = self::buildOrderQuery($salesId, $filters)->sum('amount') ?: '0.00';

        $earnQuery = self::buildLogQuery($salesId, $filters)->where('type', 'earn');
        $periodCommission = $earnQuery->sum('money') ?: '0.00';

        $hasFilter = self::hasFilter($filters);

        return [
            'order_count'          => $orderCount,
            'sales_amount'         => $salesAmount,
            'remain_commission'    => $sales->remain_commission,
            'total_commission'     => $hasFilter ? $periodCommission : $sales->total_commission,
            'withdrawn_commission' => $sales->withdrawn_commission,
            'frozen_commission'    => $sales->frozen_commission ?? '0.00',
            'pending_withdraw'     => $pendingWithdraw ?: '0.00',
            'available_withdraw'   => self::calcAvailableWithdraw($sales, $pendingWithdraw),
            'commission_rate'      => $sales->commission_rate,
            'filters'              => [
                'product_id' => $filters['product_id'] ?? 0,
                'start_date' => self::formatDateOut($filters['start_time'] ?? 0),
                'end_date'   => self::formatDateOut($filters['end_time'] ?? 0),
            ],
        ];
    }

    /**
     * 可筛选产品列表
     */
    public static function getProductOptions($salesId)
    {
        $productIds = Order::where('sales_id', (int)$salesId)
            ->where('product_id', '>', 0)
            ->group('product_id')
            ->column('product_id');

        if (!$productIds) {
            $productIds = SalesCommissionLog::where('sales_id', (int)$salesId)
                ->where('product_id', '>', 0)
                ->group('product_id')
                ->column('product_id');
        }

        if (!$productIds) {
            return [];
        }

        $products = Db::name('product')
            ->where('id', 'in', $productIds)
            ->where('status', 'normal')
            ->column('name', 'id');

        $options = [['id' => 0, 'name' => '全部产品']];
        foreach ($products as $id => $name) {
            $options[] = ['id' => (int)$id, 'name' => $name];
        }
        return $options;
    }

    /**
     * 构建佣金明细查询
     */
    public static function buildLogQuery($salesId, array $filters = [])
    {
        $query = SalesCommissionLog::where('sales_id', (int)$salesId);
        if (!empty($filters['product_id'])) {
            $query->where('product_id', (int)$filters['product_id']);
        }
        if (!empty($filters['start_time'])) {
            $query->where('createtime', '>=', (int)$filters['start_time']);
        }
        if (!empty($filters['end_time'])) {
            $query->where('createtime', '<=', (int)$filters['end_time']);
        }
        return $query;
    }

    /**
     * 格式化佣金明细项
     */
    public static function formatLogItem($log)
    {
        $money = (float)$log->money;
        $type = (string)$log->type;
        $title = (string)$log->reason;
        $orderSn = '';

        if ($type === 'earn' && (int)$log->order_id > 0) {
            $order = Order::where('id', (int)$log->order_id)->field('order_sn')->find();
            $orderSn = $order ? (string)$order->order_sn : '';
            $title = $orderSn !== '' ? '订单号: ' . $orderSn : '获得佣金';
        } elseif ($type === 'withdraw') {
            $title = '提现';
        } elseif ($type === 'refund') {
            $title = '提现失败';
        } elseif ($type === 'deduct') {
            $title = $title !== '' ? $title : '佣金扣减';
        } elseif ($title === '') {
            $title = $log->type_text ?? '佣金变动';
        }

        $isPositive = in_array($type, ['earn', 'refund'], true);
        if ($type === 'withdraw' || $type === 'deduct') {
            $isPositive = false;
        }

        $absMoney = number_format(abs($money), 2, '.', '');

        return [
            'id'              => (int)$log->id,
            'type'            => $type,
            'type_text'       => $log->type_text ?? '',
            'title'           => $title,
            'order_sn'        => $orderSn,
            'money'           => $log->money,
            'money_display'   => ($isPositive ? '+' : '-') . $absMoney,
            'createtime'      => (int)$log->createtime,
            'createtime_text' => $log->createtime ? date('Y-m-d H:i:s', (int)$log->createtime) : '',
        ];
    }

    /**
     * 可提现余额（扣除冻结与待审核）
     */
    public static function calcAvailableWithdraw(Sales $sales, $pendingWithdraw = null)
    {
        if ($pendingWithdraw === null) {
            $pendingWithdraw = SalesWithdraw::where('sales_id', (int)$sales->id)
                ->where('status', 'pending')
                ->sum('amount');
        }
        $frozen = (float)($sales->frozen_commission ?? 0);
        $remain = (float)$sales->remain_commission;
        $pending = (float)$pendingWithdraw;
        $available = $remain - $frozen - $pending;
        return number_format(max(0, $available), 2, '.', '');
    }

    protected static function buildOrderQuery($salesId, array $filters = [])
    {
        $query = Order::where('sales_id', (int)$salesId)
            ->where('status', 'in', Order::getApprovedStatuses());
        if (!empty($filters['product_id'])) {
            $query->where('product_id', (int)$filters['product_id']);
        }
        if (!empty($filters['start_time'])) {
            $query->where('paytime', '>=', (int)$filters['start_time']);
        }
        if (!empty($filters['end_time'])) {
            $query->where('paytime', '<=', (int)$filters['end_time']);
        }
        return $query;
    }

    protected static function hasFilter(array $filters)
    {
        return !empty($filters['product_id'])
            || !empty($filters['start_time'])
            || !empty($filters['end_time']);
    }

    protected static function parseDateStart($date)
    {
        $date = trim((string)$date);
        if ($date === '') {
            return 0;
        }
        $time = strtotime($date . ' 00:00:00');
        return $time ?: 0;
    }

    protected static function parseDateEnd($date)
    {
        $date = trim((string)$date);
        if ($date === '') {
            return 0;
        }
        $time = strtotime($date . ' 23:59:59');
        return $time ?: 0;
    }

    protected static function formatDateOut($timestamp)
    {
        return $timestamp > 0 ? date('Y-m-d', (int)$timestamp) : '';
    }
}
