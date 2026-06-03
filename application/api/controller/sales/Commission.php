<?php



declare(strict_types=1);



namespace app\api\controller\sales;



use app\common\controller\SalesApi;

use app\common\library\SalesCommissionService;

use app\common\library\SalesService;

use app\common\library\WithdrawConfigService;

use app\common\model\SalesCommissionLog;

use app\common\model\SalesWithdraw;



/**

 * 销售 H5 - 佣金与提现

 */

class Commission extends SalesApi

{

    /**

     * 佣金概览（佣金明细页顶部汇总）

     *

     * @ApiTitle (销售-佣金概览)

     * @ApiSummary  (佣金明细页顶部汇总，支持按产品与付款日期筛选订单统计)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/summary)

     * @ApiWeigh (10)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiParams (name="product_id", type="integer", required=false, description="产品ID，0为全部")

     * @ApiParams (name="start_date", type="string", required=false, description="开始日期 Y-m-d，按订单付款时间")

     * @ApiParams (name="end_date", type="string", required=false, description="结束日期 Y-m-d，按订单付款时间")

     * @ApiReturnParams (name="data.order_count", type="integer", description="订单数")

     * @ApiReturnParams (name="data.sales_amount", type="string", description="销售额")

     * @ApiReturnParams (name="data.remain_commission", type="string", description="剩余佣金")

     * @ApiReturnParams (name="data.total_commission", type="string", description="总佣金")

     * @ApiReturnParams (name="data.withdrawn_commission", type="string", description="已提现佣金")

     * @ApiReturnParams (name="data.frozen_commission", type="string", description="冻结佣金")

     * @ApiReturnParams (name="data.pending_withdraw", type="string", description="待审核提现金额")

     * @ApiReturnParams (name="data.available_withdraw", type="string", description="可提现金额")

     * @ApiReturnParams (name="data.commission_rate", type="string", description="默认佣金比例(%)")

     * @ApiReturn ({

     *   "code": 1,

     *   "data": {

     *     "order_count": 12,

     *     "sales_amount": "1221.00",

     *     "remain_commission": "1221.00",

     *     "total_commission": "1221.00",

     *     "withdrawn_commission": "1221.00",

     *     "frozen_commission": "200.00",

     *     "available_withdraw": "1021.00"

     *   }

     * })

     */

    public function summary()

    {

        $sales = $this->salesAuth->getSales();

        $filters = SalesCommissionService::parseFilters($this->request->param());

        $this->success('', SalesCommissionService::getSummary($sales, $filters));
    }



    /**

     * 佣金明细列表

     *

     * @ApiTitle (销售-佣金明细)

     * @ApiSummary  (佣金变动流水，含订单号、提现及提现失败展示)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/log)

     * @ApiWeigh (10)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiParams (name="page", type="integer", required=false, description="页码")

     * @ApiParams (name="limit", type="integer", required=false, description="每页条数")

     * @ApiParams (name="type", type="string", required=false, description="类型:earn/withdraw/deduct/refund")

     * @ApiParams (name="product_id", type="integer", required=false, description="产品ID，0为全部")

     * @ApiParams (name="start_date", type="string", required=false, description="开始日期 Y-m-d")

     * @ApiParams (name="end_date", type="string", required=false, description="结束日期 Y-m-d")

     * @ApiReturnParams (name="data.total", type="integer", description="总记录数")

     * @ApiReturnParams (name="data.list", type="array", description="佣金明细列表")

     * @ApiReturn ({

     *   "code": 1,

     *   "data": {

     *     "total": 2,

     *     "list": [

     *       {"title": "订单号: 2392302302", "money_display": "+100.00", "type": "earn"},

     *       {"title": "提现", "money_display": "-100.00", "type": "withdraw"}

     *     ]

     *   }

     * })

     */

    public function log()

    {

        $page = max(1, (int)$this->request->param('page', 1));

        $limit = min(50, max(1, (int)$this->request->param('limit', 10)));

        $type = $this->request->param('type', '');

        $filters = SalesCommissionService::parseFilters($this->request->param());



        $query = SalesCommissionService::buildLogQuery($this->getSalesId(), $filters);

        if ($type !== '' && in_array($type, ['earn', 'withdraw', 'deduct', 'refund'], true)) {

            $query->where('type', $type);
        }



        $list = $query->order('id desc')->paginate($limit, false, ['page' => $page]);

        $items = [];

        foreach ($list->items() as $row) {

            $items[] = SalesCommissionService::formatLogItem($row);
        }



        $this->success('', [

            'total' => $list->total(),

            'list'  => $items,

        ]);
    }



    /**

     * 佣金页产品筛选项

     *

     * @ApiTitle (销售-佣金产品筛选)

     * @ApiSummary  (返回当前销售有订单或佣金记录的产品列表)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/products)

     * @ApiWeigh (10)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiReturnParams (name="data.list", type="array", description="产品选项，首项为全部产品")

     * @ApiReturn ({"code": 1, "data": {"list": [{"id": 0, "name": "全部产品"}, {"id": 1, "name": "产品A"}]}})

     */

    public function products()

    {

        $this->success('', [

            'list' => SalesCommissionService::getProductOptions($this->getSalesId()),

        ]);
    }



    /**

     * 提现配置

     *

     * @ApiTitle (销售-提现配置)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/withdrawConfig)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     */

    public function withdrawConfig()

    {

        $sales = $this->salesAuth->getSales();

        $pendingWithdraw = SalesWithdraw::where('sales_id', $this->getSalesId())->where('status', 'pending')->sum('amount');

        $this->success('', array_merge(WithdrawConfigService::getConfig(), [

            'available_withdraw' => SalesCommissionService::calcAvailableWithdraw($sales, $pendingWithdraw),

            'remain_commission'  => $sales->remain_commission,

            'frozen_commission'  => $sales->frozen_commission ?? '0.00',

            'pending_withdraw'   => $pendingWithdraw ?: '0.00',

        ]));

    }



    /**

     * 提现手续费试算

     *

     * @ApiTitle (销售-提现手续费试算)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/calcWithdrawFee)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiParams (name="amount", type="float", required=true, description="提现金额")

     */

    public function calcWithdrawFee()

    {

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

     * 申请提现

     *

     * @ApiTitle (销售-申请提现)

     * @ApiSummary  (可提现余额扣除冻结佣金与待审核提现)

     * @ApiMethod (POST)

     * @ApiRoute (/api/sales.commission/withdraw)

     * @ApiWeigh (10)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiParams (name="amount", type="float", required=true, description="提现金额")

     * @ApiParams (name="bank_card_id", type="integer", required=false, description="银行卡ID，不传则使用默认银行卡")

     * @ApiParams (name="remark", type="string", required=false, description="申请备注")

     * @ApiReturnParams (name="data.withdraw", type="object", description="提现申请记录")

     * @ApiReturn ({"code": 1, "msg": "提现申请已提交", "data": {"withdraw": {"id": 1, "amount": "500.00", "status": "pending"}}})

     */

    public function withdraw()

    {

        $amount = $this->request->post('amount');

        $remark = trim($this->request->post('remark', ''));

        $bankCardId = (int)$this->request->post('bank_card_id', 0);

        if ($amount === null || $amount === '') {

            $this->error(__('Invalid parameters'));
        }

        try {

            $record = SalesService::applyWithdraw($this->getSalesId(), $amount, $remark, $bankCardId);
        } catch (\Exception $e) {

            $this->error($e->getMessage());
        }

        $this->success(__('Withdraw apply submitted'), ['withdraw' => $record]);
    }



    /**

     * 提现记录

     *

     * @ApiTitle (销售-提现记录)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/withdrawList)

     * @ApiWeigh (10)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiParams (name="page", type="integer", required=false, description="页码")

     * @ApiParams (name="limit", type="integer", required=false, description="每页条数")

     * @ApiParams (name="status", type="string", required=false, description="状态:pending/approved/rejected")

     * @ApiReturnParams (name="data.total", type="integer", description="总记录数")

     * @ApiReturnParams (name="data.list", type="array", description="提现记录列表")

     * @ApiReturn ({"code": 1, "data": {"total": 2, "list": [{"id": 1, "amount": "500.00", "status": "pending"}]}})

     */

    public function withdrawList()

    {

        $page = max(1, (int)$this->request->param('page', 1));
        $limit = min(50, (int)$this->request->param('limit', 10));

        $status = $this->request->param('status', '');


        $query = SalesWithdraw::where('sales_id', $this->getSalesId());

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

     * @ApiTitle (销售-提现详情)

     * @ApiMethod (GET)

     * @ApiRoute (/api/sales.commission/withdrawDetail)

     * @ApiWeigh (10)

     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")

     * @ApiParams (name="id", type="integer", required=true, description="提现记录ID")

     * @ApiReturnParams (name="data.detail", type="object", description="提现详情")

     * @ApiReturn ({"code": 1, "data": {"detail": {"id": 1, "amount": "500.00", "status": "pending"}}})

     */

    public function withdrawDetail()

    {

        $id = (int)$this->request->param('id');

        $record = SalesWithdraw::where('id', $id)->where('sales_id', $this->getSalesId())->find();

        if (!$record) {

            $this->error(__('No results were found'));
        }

        $this->success('', ['detail' => $record]);
    }
}
