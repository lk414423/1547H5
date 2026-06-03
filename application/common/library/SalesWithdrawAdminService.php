<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Sales;
use app\common\model\SalesCommissionLog;
use app\common\model\SalesWithdraw;
use think\Db;

/**
 * 销售提现后台审核
 */
class SalesWithdrawAdminService
{
    /**
     * 审核通过（同时完成佣金扣减）
     */
    public static function approve($withdrawId, $adminRemark = '')
    {
        $withdraw = self::getWithdraw($withdrawId);
        if ($withdraw->status !== 'pending') {
            throw new \Exception('当前状态不可审核通过');
        }

        Db::startTrans();
        try {
            self::settleWithdrawCommission($withdraw);
            $withdraw->status = 'approved';
            if (trim($adminRemark) !== '') {
                $withdraw->admin_remark = trim($adminRemark);
            }
            $withdraw->save();
            Db::commit();
            return $withdraw;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 审核拒绝
     */
    public static function reject($withdrawId, $adminRemark = '')
    {
        $withdraw = self::getWithdraw($withdrawId);
        if ($withdraw->status !== 'pending') {
            throw new \Exception('当前状态不可拒绝');
        }

        Db::startTrans();
        try {
            $withdraw->status = 'rejected';
            $withdraw->admin_remark = trim($adminRemark);
            $withdraw->save();

            self::createRefundLog($withdraw);
            Db::commit();
            return $withdraw;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 审核通过时扣减销售佣金
     */
    protected static function settleWithdrawCommission(SalesWithdraw $withdraw)
    {
        $exists = SalesCommissionLog::where('withdraw_id', (int)$withdraw->id)
            ->where('type', 'withdraw')
            ->count();
        if ($exists > 0) {
            return;
        }

        $sales = Sales::lock(true)->find($withdraw->sales_id);
        if (!$sales) {
            throw new \Exception('销售不存在');
        }

        $amount = round((float)$withdraw->amount, 2);
        $before = round((float)$sales->remain_commission, 2);
        if ($amount > $before) {
            throw new \Exception('销售剩余佣金不足，无法通过提现');
        }

        $after = round($before - $amount, 2);
        $sales->remain_commission = number_format($after, 2, '.', '');
        $sales->withdrawn_commission = number_format(
            round((float)$sales->withdrawn_commission + $amount, 2),
            2,
            '.',
            ''
        );
        $sales->save();

        SalesCommissionLog::create([
            'sales_id'    => (int)$withdraw->sales_id,
            'type'        => 'withdraw',
            'money'       => -$amount,
            'before'      => $before,
            'after'       => $after,
            'reason'      => '提现',
            'withdraw_id' => (int)$withdraw->id,
            'createtime'  => time(),
        ]);
    }

    protected static function getWithdraw($withdrawId)
    {
        $withdraw = SalesWithdraw::get($withdrawId);
        if (!$withdraw) {
            throw new \Exception('提现记录不存在');
        }
        return $withdraw;
    }

    protected static function createRefundLog(SalesWithdraw $withdraw)
    {
        $exists = SalesCommissionLog::where('withdraw_id', (int)$withdraw->id)
            ->where('type', 'refund')
            ->count();
        if ($exists > 0) {
            return;
        }

        $sales = Sales::get($withdraw->sales_id);
        if (!$sales) {
            return;
        }

        $amount = round((float)$withdraw->amount, 2);
        $before = round((float)$sales->remain_commission, 2);
        $after = $before;

        SalesCommissionLog::create([
            'sales_id'    => (int)$withdraw->sales_id,
            'type'        => 'refund',
            'money'       => $amount,
            'before'      => $before,
            'after'       => $after,
            'reason'      => '提现失败',
            'withdraw_id' => (int)$withdraw->id,
            'createtime'  => time(),
        ]);
    }
}
