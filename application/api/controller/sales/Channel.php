<?php

declare(strict_types=1);

namespace app\api\controller\sales;

use app\common\controller\SalesApi;
use app\common\library\SalesService;

/**
 * 销售 H5 - 渠道管理
 */
class Channel extends SalesApi
{
    /**
     * 渠道列表
     *
     * @ApiTitle (销售-渠道列表)
     * @ApiSummary  (渠道管理页，含顶部汇总与卡片列表)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales.channel/index)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="page", type="integer", required=false, description="页码，默认1")
     * @ApiParams (name="limit", type="integer", required=false, description="每页条数，默认10，最大50")
     * @ApiParams (name="keyword", type="string", required=false, description="搜索渠道名称/账号/工号")
     * @ApiReturnParams (name="data.summary.channel_count", type="integer", description="渠道总数")
     * @ApiReturnParams (name="data.summary.total_commission", type="string", description="总佣金")
     * @ApiReturnParams (name="data.total", type="integer", description="分页总记录数")
     * @ApiReturnParams (name="data.list[].name", type="string", description="渠道名称")
     * @ApiReturnParams (name="data.list[].username", type="string", description="渠道账号")
     * @ApiReturnParams (name="data.list[].commission_amount", type="string", description="渠道总获得佣金")
     * @ApiReturnParams (name="data.list[].order_count", type="integer", description="总成交订单")
     * @ApiReturnParams (name="data.list[].sales_amount", type="string", description="销售额")
     * @ApiReturn ({
     *   "code": 1,
     *   "data": {
     *     "summary": {"channel_count": 4, "total_commission": "10902.00"},
     *     "total": 4,
     *     "list": [{"id": 1, "name": "渠道名称", "username": "channel001", "commission_amount": "2989.00", "order_count": 10, "sales_amount": "22930.00"}]
     *   }
     * })
     */
    public function index()
    {
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = min(50, max(1, (int)$this->request->param('limit', 10)));
        $keyword = trim($this->request->param('keyword', ''));
        $salesId = $this->getSalesId();

        $query = SalesService::buildSalesChannelQuery($salesId, $keyword);
        $list = $query->order('id desc')->paginate($limit, false, ['page' => $page]);

        $items = [];
        foreach ($list as $row) {
            $items[] = SalesService::formatChannelListItem($row);
        }

        $this->success('', [
            'summary' => SalesService::getChannelListSummary($salesId, $keyword),
            'total'   => $list->total(),
            'list'    => $items,
        ]);
    }

    /**
     * 渠道详情
     *
     * @ApiTitle (销售-渠道详情)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales.channel/detail)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="渠道ID")
     * @ApiReturnParams (name="data.detail", type="object", description="渠道详情")
     * @ApiReturn ({
     *   "code": 1,
     *   "data": {"detail": {"id": 1, "name": "渠道A", "username": "c001", "order_count": 10, "total_commission": "2989.00"}}
     * })
     */
    public function detail()
    {
        $id = (int)$this->request->param('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            $channel = SalesService::getOwnedChannel($id, $this->getSalesId());
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', [
            'detail' => SalesService::formatChannelDetail($channel),
        ]);
    }
}
