<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Channel;
use app\common\model\ChannelWithdraw;
use app\common\model\Order;
use think\Db;

/**
 * 渠道业务服务
 */
class ChannelService
{
    /**
     * 获取渠道完整资料（含统计）
     */
    public static function getFullProfile(Channel $channel)
    {
        $channelId = (int)$channel->id;
        $pendingWithdraw = ChannelWithdraw::where('channel_id', $channelId)
            ->where('status', 'pending')
            ->sum('amount');

        $sales = $channel->sales;
        $salesInfo = null;
        if ($sales) {
            $salesInfo = [
                'id'       => (int)$sales->id,
                'username' => $sales->username,
                'name'     => $sales->name,
            ];
        }

        return [
            'id'                   => $channelId,
            'username'             => $channel->username,
            'name'                 => $channel->name,
            'job_no'               => $channel->job_no,
            'commission_rate'      => $channel->commission_rate,
            'address'              => $channel->address,
            'owner_type'           => $channel->owner_type,
            'franchisee_id'        => (int)$channel->franchisee_id,
            'sales_id'             => (int)$channel->sales_id,
            'sales'                => $salesInfo,
            'status'               => $channel->status,
            'show_commission'      => (int)$channel->show_commission,
            'order_count'          => (int)$channel->order_count,
            'sales_amount'         => $channel->sales_amount,
            'remain_commission'    => $channel->remain_commission,
            'total_commission'     => $channel->total_commission,
            'withdrawn_commission' => $channel->withdrawn_commission,
            'pending_withdraw'     => $pendingWithdraw ?: '0.00',
            'available_withdraw'   => self::calcAvailableWithdraw($channel, $pendingWithdraw),
        ];
    }

    /**
     * 工作台统计
     */
    public static function getDashboard(Channel $channel)
    {
        $channelId = (int)$channel->id;
        $todayStart = strtotime(date('Y-m-d 00:00:00'));

        return [
            'profile'        => self::getFullProfile($channel),
            'today_orders'   => Order::where('channel_id', $channelId)
                ->where('createtime', '>=', $todayStart)
                ->where('status', 'in', Order::getApprovedStatuses())
                ->count(),
            'today_amount'   => Order::where('channel_id', $channelId)
                ->where('createtime', '>=', $todayStart)
                ->where('status', 'in', Order::getApprovedStatuses())
                ->sum('amount') ?: '0.00',
            'pending_orders' => Order::where('channel_id', $channelId)->where('status', 'pending')->count(),
        ];
    }

    /**
     * 申请提现
     */
    public static function applyWithdraw($channelId, $amount, $remark = '', $bankCardId = 0)
    {
        $feeInfo = WithdrawConfigService::calculate($amount);
        $amount = $feeInfo['amount'];

        Db::startTrans();
        try {
            $channel = Channel::lock(true)->find($channelId);
            if (!$channel) {
                throw new \Exception('渠道不存在');
            }
            if (!(int)$channel->show_commission) {
                throw new \Exception(__('Commission module disabled'));
            }
            $pending = ChannelWithdraw::where('channel_id', $channelId)->where('status', 'pending')->sum('amount');
            $available = self::calcAvailableWithdraw($channel, $pending, false);

            if ($amount > $available) {
                throw new \Exception('可提现余额不足');
            }

            $bankCard = ChannelBankCardService::resolveWithdrawCard($channelId, (int)$bankCardId);

            $withdraw = ChannelWithdraw::create(array_merge([
                'channel_id'    => $channelId,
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
     * 可提现余额
     */
    public static function calcAvailableWithdraw(Channel $channel, $pendingWithdraw = null, $formatted = true)
    {
        if ($pendingWithdraw === null) {
            $pendingWithdraw = ChannelWithdraw::where('channel_id', (int)$channel->id)
                ->where('status', 'pending')
                ->sum('amount');
        }
        $remain = (float)$channel->remain_commission;
        $pending = (float)$pendingWithdraw;
        $available = max(0, $remain - $pending);
        return $formatted ? number_format($available, 2, '.', '') : $available;
    }

    /**
     * 渠道是否可删除
     */
    public static function canDeleteChannel($channelId)
    {
        $channel = Channel::get($channelId);
        if (!$channel) {
            return false;
        }
        if ((int)$channel->order_count > 0) {
            return false;
        }
        return Order::where('channel_id', $channelId)->count() === 0;
    }

    /**
     * 校验佣金模块是否开放
     */
    public static function ensureCommissionEnabled(Channel $channel)
    {
        if (!(int)$channel->show_commission) {
            throw new \Exception(__('Commission module disabled'));
        }
    }
}
