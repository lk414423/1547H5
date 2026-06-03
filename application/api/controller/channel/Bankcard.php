<?php

declare(strict_types=1);

namespace app\api\controller\channel;

use app\admin\library\ChannelAdminService;
use app\common\controller\ChannelApi;
use app\common\library\ChannelBankCardService;
use app\common\model\ChannelBankCard;

/**
 * 渠道 H5 - 银行卡管理
 */
class Bankcard extends ChannelApi
{
    /**
     * 银行卡列表
     *
     * @ApiTitle (渠道-银行卡列表)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.bankcard/index)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     */
    public function index()
    {
        $list = ChannelBankCard::where('channel_id', $this->getChannelId())
            ->order('is_default desc,id desc')
            ->select();

        $items = [];
        foreach ($list as $row) {
            $items[] = ChannelBankCardService::formatCardItem($row);
        }

        $this->success('', ['list' => $items]);
    }

    /**
     * 银行卡详情
     *
     * @ApiTitle (渠道-银行卡详情)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel.bankcard/detail)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="银行卡ID")
     */
    public function detail()
    {
        $id = (int)$this->request->param('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            $card = ChannelBankCardService::getOwnedCard($id, $this->getChannelId());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', ['detail' => ChannelBankCardService::formatCardItem($card)]);
    }

    /**
     * 添加银行卡
     *
     * @ApiTitle (渠道-添加银行卡)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel.bankcard/add)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="real_name", type="string", required=true, description="姓名")
     * @ApiParams (name="bank_name", type="string", required=true, description="开户行")
     * @ApiParams (name="branch_name", type="string", required=true, description="支行")
     * @ApiParams (name="card_no", type="string", required=true, description="银行卡号")
     * @ApiParams (name="is_default", type="integer", required=false, description="是否默认:0/1")
     */
    public function add()
    {
        ChannelAdminService::ensureSchema();
        try {
            $card = ChannelBankCardService::saveCard($this->getChannelId(), $this->request->post());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Added successfully'), [
            'detail' => ChannelBankCardService::formatCardItem($card),
        ]);
    }

    /**
     * 编辑银行卡
     *
     * @ApiTitle (渠道-编辑银行卡)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel.bankcard/edit)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="银行卡ID")
     * @ApiParams (name="real_name", type="string", required=true, description="姓名")
     * @ApiParams (name="bank_name", type="string", required=true, description="开户行")
     * @ApiParams (name="branch_name", type="string", required=true, description="支行")
     * @ApiParams (name="card_no", type="string", required=true, description="银行卡号")
     * @ApiParams (name="is_default", type="integer", required=false, description="是否默认:0/1")
     */
    public function edit()
    {
        $id = (int)$this->request->post('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            $card = ChannelBankCardService::saveCard($this->getChannelId(), $this->request->post(), $id);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Updated successfully'), [
            'detail' => ChannelBankCardService::formatCardItem($card),
        ]);
    }

    /**
     * 删除银行卡
     *
     * @ApiTitle (渠道-删除银行卡)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel.bankcard/del)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="银行卡ID")
     */
    public function del()
    {
        $id = (int)$this->request->post('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            ChannelBankCardService::deleteCard($id, $this->getChannelId());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Deleted successfully'));
    }
}
