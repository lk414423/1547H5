<?php

declare(strict_types=1);

namespace app\api\controller\sales;

use app\common\controller\SalesApi;
use app\common\library\SalesBankCardService;
use app\common\model\SalesBankCard;

/**
 * 销售 H5 - 银行卡管理
 *
 * 路由 sales.bankcard 对应类名 Bankcard（ThinkPHP 驼峰解析规则）
 */
class Bankcard extends SalesApi
{
    /**
     * 银行卡列表
     *
     * @ApiTitle (销售-银行卡列表)
     * @ApiSummary  (银行卡管理页列表)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales.bankcard/index)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiReturnParams (name="data.list", type="array", description="银行卡列表")
     * @ApiReturn ({"code": 1, "data": {"list": [{"id": 1, "real_name": "张三", "bank_display": "中国银行成都支行", "card_no": "6222...", "is_default": 1}]}})
     */
    public function index()
    {
        $list = SalesBankCard::where('sales_id', $this->getSalesId())
            ->order('is_default desc,id desc')
            ->select();

        $items = [];
        foreach ($list as $row) {
            $items[] = SalesBankCardService::formatCardItem($row);
        }

        $this->success('', ['list' => $items]);
    }

    /**
     * 银行卡详情
     *
     * @ApiTitle (销售-银行卡详情)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales.bankcard/detail)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="银行卡ID")
     * @ApiReturnParams (name="data.detail", type="object", description="银行卡详情")
     * @ApiReturn ({"code": 1, "data": {"detail": {"id": 1, "real_name": "张三", "bank_name": "中国银行", "branch_name": "成都支行", "card_no": "6222...", "is_default": 1}}})
     */
    public function detail()
    {
        $id = (int)$this->request->param('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            $card = SalesBankCardService::getOwnedCard($id, $this->getSalesId());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', ['detail' => SalesBankCardService::formatCardItem($card)]);
    }

    /**
     * 添加银行卡
     *
     * @ApiTitle (销售-添加银行卡)
     * @ApiMethod (POST)
     * @ApiRoute (/api/sales.bankcard/add)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="real_name", type="string", required=true, description="姓名")
     * @ApiParams (name="bank_name", type="string", required=true, description="开户行")
     * @ApiParams (name="branch_name", type="string", required=true, description="支行")
     * @ApiParams (name="card_no", type="string", required=true, description="银行卡号")
     * @ApiParams (name="is_default", type="integer", required=false, description="是否默认:0/1")
     * @ApiReturnParams (name="data.detail", type="object", description="新增银行卡")
     * @ApiReturn ({"code": 1, "msg": "添加成功", "data": {"detail": {"id": 1, "is_default": 1}}})
     */
    public function add()
    {
        try {
            $card = SalesBankCardService::saveCard($this->getSalesId(), $this->request->post());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Added successfully'), [
            'detail' => SalesBankCardService::formatCardItem($card),
        ]);
    }

    /**
     * 编辑银行卡
     *
     * @ApiTitle (销售-编辑银行卡)
     * @ApiMethod (POST)
     * @ApiRoute (/api/sales.bankcard/edit)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="银行卡ID")
     * @ApiParams (name="real_name", type="string", required=true, description="姓名")
     * @ApiParams (name="bank_name", type="string", required=true, description="开户行")
     * @ApiParams (name="branch_name", type="string", required=true, description="支行")
     * @ApiParams (name="card_no", type="string", required=true, description="银行卡号")
     * @ApiParams (name="is_default", type="integer", required=false, description="是否默认:0/1")
     * @ApiReturnParams (name="data.detail", type="object", description="更新后银行卡")
     * @ApiReturn ({"code": 1, "msg": "更新成功", "data": {"detail": {"id": 1}}})
     */
    public function edit()
    {
        $id = (int)$this->request->post('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            $card = SalesBankCardService::saveCard($this->getSalesId(), $this->request->post(), $id);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Updated successfully'), [
            'detail' => SalesBankCardService::formatCardItem($card),
        ]);
    }

    /**
     * 删除银行卡
     *
     * @ApiTitle (销售-删除银行卡)
     * @ApiMethod (POST)
     * @ApiRoute (/api/sales.bankcard/del)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="银行卡ID")
     * @ApiReturn ({"code": 1, "msg": "删除成功"})
     */
    public function del()
    {
        $id = (int)$this->request->post('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            SalesBankCardService::deleteCard($id, $this->getSalesId());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Deleted successfully'));
    }
}
