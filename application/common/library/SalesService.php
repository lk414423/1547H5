<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Channel;
use app\common\model\Sales;
use app\common\model\SalesCommissionLog;
use app\common\model\Order;
use app\common\model\SalesWithdraw;
use think\Db;

/**
 * 销售业务服务
 */
class SalesService
{
    /**
     * 获取销售完整资料（含统计）
     */
    public static function getFullProfile(Sales $sales)
    {
        $salesId = (int)$sales->id;
        $pendingWithdraw = SalesWithdraw::where('sales_id', $salesId)
            ->where('status', 'pending')
            ->sum('amount');

        return [
            'id'                   => $salesId,
            'username'             => $sales->username,
            'name'                 => $sales->name,
            'job_no'               => $sales->job_no,
            'commission_rate'      => $sales->commission_rate,
            'owner_type'           => $sales->owner_type,
            'franchisee_id'        => (int)$sales->franchisee_id,
            'status'               => $sales->status,
            'channel_count'        => Channel::where('sales_id', $salesId)->count(),
            'order_count'          => (int)$sales->order_count,
            'sales_amount'         => $sales->sales_amount,
            'remain_commission'    => $sales->remain_commission,
            'total_commission'     => $sales->total_commission,
            'withdrawn_commission' => $sales->withdrawn_commission,
            'frozen_commission'    => $sales->frozen_commission ?? '0.00',
            'pending_withdraw'     => $pendingWithdraw ?: '0.00',
            'available_withdraw'   => SalesCommissionService::calcAvailableWithdraw($sales, $pendingWithdraw),
        ];
    }

    /**
     * 工作台统计
     */
    public static function getDashboard(Sales $sales)
    {
        $salesId = (int)$sales->id;
        $todayStart = strtotime(date('Y-m-d 00:00:00'));

        return [
            'profile'        => self::getFullProfile($sales),
            'today_orders'   => Order::where('sales_id', $salesId)
                ->where('createtime', '>=', $todayStart)
                ->where('status', 'in', Order::getApprovedStatuses())
                ->count(),
            'today_amount'   => Order::where('sales_id', $salesId)
                ->where('createtime', '>=', $todayStart)
                ->where('status', 'in', Order::getApprovedStatuses())
                ->sum('amount') ?: '0.00',
            'pending_orders' => Order::where('sales_id', $salesId)->where('status', 'pending')->count(),
        ];
    }

    /**
     * 修改密码
     *
     * @throws \Exception
     */
    public static function changePassword(Sales $sales, SalesAuth $auth, $oldPassword, $newPassword)
    {
        if ($oldPassword === $newPassword) {
            throw new \Exception(__('New password cannot be same as old password'));
        }
        if ($sales->password !== $auth->getEncryptPassword($oldPassword, $sales->salt)) {
            throw new \Exception(__('Password is incorrect'));
        }

        $salt = \fast\Random::alnum();
        $sales->save([
            'salt'     => $salt,
            'password' => $auth->getEncryptPassword($newPassword, $salt),
        ]);
    }

    /**
     * 申请提现
     */
    public static function applyWithdraw($salesId, $amount, $remark = '', $bankCardId = 0)
    {
        $feeInfo = WithdrawConfigService::calculate($amount);
        $amount = $feeInfo['amount'];

        Db::startTrans();
        try {
            $sales = Sales::lock(true)->find($salesId);
            if (!$sales) {
                throw new \Exception('销售不存在');
            }
            $pending = SalesWithdraw::where('sales_id', $salesId)->where('status', 'pending')->sum('amount');
            $available = (float)SalesCommissionService::calcAvailableWithdraw($sales, $pending);

            if ($amount > $available) {
                throw new \Exception('可提现余额不足');
            }

            $bankCard = SalesBankCardService::resolveWithdrawCard($salesId, (int)$bankCardId);

            $withdraw = SalesWithdraw::create(array_merge([
                'sales_id'      => $salesId,
                'amount'        => $amount,
                'fee'           => $feeInfo['fee'],
                'actual_amount' => $feeInfo['actual_amount'],
                'status'        => 'pending',
                'remark'        => $remark,
            ], $bankCard));

            Db::commit();
            return $withdraw;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 校验渠道归属
     */
    public static function getOwnedChannel($channelId, $salesId)
    {
        $channel = Channel::get($channelId);
        if (!$channel || (int)$channel->sales_id !== (int)$salesId) {
            throw new \Exception('渠道不存在');
        }
        return $channel;
    }

    /**
     * 校验订单归属
     */
    public static function getOwnedOrder($orderId, $salesId)
    {
        $order = Order::get($orderId);
        if (!$order || (int)$order->sales_id !== (int)$salesId) {
            throw new \Exception('订单不存在');
        }
        return $order;
    }

    /**
     * 渠道是否可删除
     */
    public static function canDeleteChannel($channelId)
    {
        return Order::where('channel_id', $channelId)->count() === 0;
    }

    /**
     * 销售旗下渠道列表项（H5 渠道管理）
     */
    public static function formatChannelListItem(Channel $channel)
    {
        return [
            'id'                => (int)$channel->id,
            'name'              => $channel->name,
            'username'          => $channel->username,
            'job_no'            => $channel->job_no,
            'commission_amount' => $channel->total_commission,
            'order_count'       => (int)$channel->order_count,
            'sales_amount'      => $channel->sales_amount,
            'commission_rate'   => $channel->commission_rate,
            'status'            => $channel->status,
        ];
    }

    /**
     * 销售旗下渠道详情（H5）
     */
    public static function formatChannelDetail(Channel $channel)
    {
        return [
            'id'                   => (int)$channel->id,
            'name'                 => $channel->name,
            'username'             => $channel->username,
            'job_no'               => $channel->job_no,
            'address'              => $channel->address,
            'commission_rate'      => $channel->commission_rate,
            'order_count'          => (int)$channel->order_count,
            'sales_amount'         => $channel->sales_amount,
            'remain_commission'    => $channel->remain_commission,
            'total_commission'     => $channel->total_commission,
            'withdrawn_commission' => $channel->withdrawn_commission,
            'show_commission'      => (int)$channel->show_commission,
            'status'               => $channel->status,
            'createtime'           => $channel->createtime,
        ];
    }

    /**
     * 构建销售旗下渠道查询
     */
    public static function buildSalesChannelQuery($salesId, $keyword = '')
    {
        $query = Channel::where('sales_id', (int)$salesId);
        if ($keyword !== '') {
            $query->where('name|username|job_no', 'like', '%' . $keyword . '%');
        }
        return $query;
    }

    /**
     * 渠道列表顶部汇总
     */
    public static function getChannelListSummary($salesId, $keyword = '')
    {
        $query = self::buildSalesChannelQuery($salesId, $keyword);
        return [
            'channel_count'     => (int)$query->count(),
            'total_commission'  => $query->sum('total_commission') ?: '0.00',
        ];
    }
}
