<?php

declare(strict_types=1);

namespace app\api\controller\channel;

use app\admin\library\ChannelAdminService;
use app\common\controller\ChannelApi;
use app\common\library\ChannelService;
use app\common\library\WithdrawConfigService;
use app\common\model\ChannelCommissionLog;
use app\common\model\ChannelWithdraw;

/**
 * 渠道 H5 - 佣金与提现
 */
class Commission extends ChannelApi
{
    /**
     * 佣金概览
     *
     * @ApiTitle (渠道-佣金概览)
     * @ApiSummary  (需后台开启佣金模块，show_commission为1时可访问)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.commission/summary)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiReturnParams (name="data.remain_commission", type="string", description="剩余佣金")
     * @ApiReturnParams (name="data.total_commission", type="string", description="总获得佣金")
     * @ApiReturnParams (name="data.show_commission", type="integer", description="佣金模块开关")
     * @ApiReturn ({
     *   "code": 1,
     *   "data": {"remain_commission": "800.00", "total_commission": "2000.00", "show_commission": 1}
     * })
     */
    public function summary()
    {
        $channel = $this->channelAuth->getChannel();
        try {
            ChannelService::ensureCommissionEnabled($channel);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $channelId = $this->getChannelId();
        $pendingWithdraw = ChannelWithdraw::where('channel_id', $channelId)->where('status', 'pending')->sum('amount');

        $this->success('', [
            'remain_commission'    => $channel->remain_commission,
            'total_commission'     => $channel->total_commission,
            'withdrawn_commission' => $channel->withdrawn_commission,
            'pending_withdraw'     => $pendingWithdraw ?: '0.00',
            'available_withdraw'   => ChannelService::calcAvailableWithdraw($channel, $pendingWithdraw),
            'commission_rate'      => $channel->commission_rate,
            'show_commission'      => (int)$channel->show_commission,
        ]);
    }

    /**
     * 提现配置
     *
     * @ApiTitle (渠道-提现配置)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.commission/withdrawConfig)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     */
    public function withdrawConfig()
    {
        $channel = $this->channelAuth->getChannel();
        try {
            ChannelService::ensureCommissionEnabled($channel);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $pendingWithdraw = ChannelWithdraw::where('channel_id', $this->getChannelId())->where('status', 'pending')->sum('amount');
        $this->success('', array_merge(WithdrawConfigService::getConfig(), [
            'available_withdraw' => ChannelService::calcAvailableWithdraw($channel, $pendingWithdraw),
            'remain_commission'  => $channel->remain_commission,
            'pending_withdraw'   => $pendingWithdraw ?: '0.00',
        ]));
    }

    /**
     * 提现手续费试算
     *
     * @ApiTitle (渠道-提现手续费试算)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.commission/calcWithdrawFee)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="amount", type="float", required=true, description="提现金额")
     */
    public function calcWithdrawFee()
    {
        $channel = $this->channelAuth->getChannel();
        try {
            ChannelService::ensureCommissionEnabled($channel);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $amount = $this->request->param('amount');
        if ($amount === null || $amount === '') {
            $this->error(__('Invalid parameters'));
        }
        try {
            $result = WithdrawConfigService::calculate($amount);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $result);
    }

    /**
     * 佣金明细
     *
     * @ApiTitle (渠道-佣金明细)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.commission/log)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="page", type="integer", required=false, description="页码")
     * @ApiParams (name="limit", type="integer", required=false, description="每页条数")
     * @ApiParams (name="type", type="string", required=false, description="类型:earn/withdraw/deduct/refund")
     * @ApiReturnParams (name="data.total", type="integer", description="总记录数")
     * @ApiReturnParams (name="data.list", type="array", description="佣金明细列表")
     * @ApiReturn ({"code": 1, "data": {"total": 3, "list": []}})
     */
    public function log()
    {
        $channel = $this->channelAuth->getChannel();
        try {
            ChannelService::ensureCommissionEnabled($channel);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $page = max(1, (int)$this->request->param('page', 1));
        $limit = min(50, max(1, (int)$this->request->param('limit', 10)));
        $type = $this->request->param('type', '');

        $query = ChannelCommissionLog::where('channel_id', $this->getChannelId());
        if ($type !== '' && in_array($type, ['earn', 'withdraw', 'deduct', 'refund'], true)) {
            $query->where('type', $type);
        }

        $list = $query->order('id desc')->paginate($limit, false, ['page' => $page]);
        $this->success('', [
            'total' => $list->total(),
            'list'  => $list->items(),
        ]);
    }

    /**
     * 申请提现
     *
     * @ApiTitle (渠道-申请提现)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel.commission/withdraw)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="amount", type="float", required=true, description="提现金额")
     * @ApiParams (name="bank_card_id", type="integer", required=false, description="银行卡ID，不传则使用默认银行卡")
     * @ApiParams (name="remark", type="string", required=false, description="申请备注")
     * @ApiReturnParams (name="data.withdraw", type="object", description="提现申请记录")
     * @ApiReturn ({"code": 1, "msg": "提现申请已提交", "data": {"withdraw": {"id": 1, "status": "pending"}}})
     */
    public function withdraw()
    {
        $amount = $this->request->post('amount');
        $remark = trim($this->request->post('remark', ''));
        $bankCardId = (int)$this->request->post('bank_card_id', 0);
        if ($amount === null || $amount === '') {
            $this->error(__('Invalid parameters'));
        }
        ChannelAdminService::ensureSchema();
        try {
            $record = ChannelService::applyWithdraw($this->getChannelId(), $amount, $remark, $bankCardId);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Withdraw apply submitted'), ['withdraw' => $record]);
    }

    /**
     * 提现记录
     *
     * @ApiTitle (渠道-提现记录)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.commission/withdrawList)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="page", type="integer", required=false, description="页码")
     * @ApiParams (name="limit", type="integer", required=false, description="每页条数")
     * @ApiParams (name="status", type="string", required=false, description="状态:pending/approved/rejected")
     * @ApiReturnParams (name="data.total", type="integer", description="总记录数")
     * @ApiReturnParams (name="data.list", type="array", description="提现记录列表")
     * @ApiReturn ({"code": 1, "data": {"total": 1, "list": []}})
     */
    public function withdrawList()
    {
        $channel = $this->channelAuth->getChannel();
        try {
            ChannelService::ensureCommissionEnabled($channel);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $page = max(1, (int)$this->request->param('page', 1));
        $limit = min(50, max(1, (int)$this->request->param('limit', 10)));
        $status = $this->request->param('status', '');

        $query = ChannelWithdraw::where('channel_id', $this->getChannelId());
        if ($status !== '' && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $list = $query->order('id desc')->paginate($limit, false, ['page' => $page]);
        $this->success('', [
            'total' => $list->total(),
            'list'  => $list->items(),
        ]);
    }

    /**
     * 提现详情
     *
     * @ApiTitle (渠道-提现详情)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.commission/withdrawDetail)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="提现记录ID")
     * @ApiReturnParams (name="data.detail", type="object", description="提现详情")
     * @ApiReturn ({"code": 1, "data": {"detail": {"id": 1, "amount": "300.00"}}})
     */
    public function withdrawDetail()
    {
        $channel = $this->channelAuth->getChannel();
        try {
            ChannelService::ensureCommissionEnabled($channel);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $id = (int)$this->request->param('id');
        $record = ChannelWithdraw::where('id', $id)->where('channel_id', $this->getChannelId())->find();
        if (!$record) {
            $this->error(__('No results were found'));
        }
        $this->success('', ['detail' => $record]);
    }
}
