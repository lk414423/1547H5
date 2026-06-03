<?php

declare(strict_types=1);

namespace app\api\controller;

use app\common\controller\H5Api;
use app\common\library\OrderRemarkService;
use app\common\library\OrderService;
use app\common\model\Order as OrderModel;

/**
 * 销售/渠道 H5 - 订单（统一接口）
 */
class Order extends H5Api
{
    /**
     * 创建订单页配置
     *
     * @ApiTitle (创建订单页配置)
     * @ApiSummary  (销售：渠道可选；渠道：固定当前账号)
     * @ApiMethod (GET)
     * @ApiRoute (/api/order/createForm)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     * @ApiReturnParams (name="data.operator_type", type="string", description="sales|channel")
     * @ApiReturnParams (name="data.channel_selectable", type="boolean", description="是否可选择渠道")
     */
    public function createForm()
    {
        if ($this->operatorType === 'sales') {
            $config = OrderService::getCreateFormConfig('sales', $this->getSalesId());
        } else {
            $config = OrderService::getCreateFormConfig('channel', 0, $this->getChannel());
        }
        $this->success('', $config);
    }

    /**
     * 渠道信息（销售选择渠道后带出地址）
     *
     * @ApiTitle (开单渠道信息)
     * @ApiMethod (GET)
     * @ApiRoute (/api/order/channelInfo)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="channel_id", type="integer", required=true, description="渠道ID")
     */
    public function channelInfo()
    {
        $this->requireSales();
        $channelId = (int)$this->request->param('channel_id');
        if ($channelId <= 0) {
            $this->error(__('Invalid parameters'));
        }
        $channel = OrderService::getChannelInfo($channelId, $this->getSalesId());
        if (!$channel) {
            $this->error('渠道不存在或不属于当前销售');
        }
        $this->success('', ['channel' => $channel]);
    }

    /**
     * 创建订单
     *
     * @ApiTitle (创建订单)
     * @ApiSummary  (销售：channel_id选填；渠道：自动绑定当前渠道)
     * @ApiMethod (POST)
     * @ApiRoute (/api/order/create)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     * @ApiParams (name="channel_id", type="integer", required=false, description="渠道ID，仅销售端选填，须属当前销售")
     * @ApiParams (name="channel_address", type="string", required=false, description="渠道地址，不传则取渠道默认地址")
     * @ApiParams (name="owner_name", type="string", required=true, description="车主姓名")
     * @ApiParams (name="id_number", type="string", required=true, description="车主证件号码")
     * @ApiParams (name="phone", type="string", required=true, description="联系电话")
     * @ApiParams (name="plate_no", type="string", required=true, description="车牌号")
     * @ApiParams (name="vehicle_brand", type="string", required=true, description="车辆品牌")
     * @ApiParams (name="vehicle_model", type="string", required=true, description="车辆型号")
     * @ApiParams (name="usage_type", type="string", required=false, description="使用性质:commercial(营运)/non_commercial(非营运)，默认commercial")
     * @ApiParams (name="vin", type="string", required=true, description="车架号")
     * @ApiParams (name="engine_no", type="string", required=true, description="发动机号")
     * @ApiParams (name="register_date", type="string", required=true, description="注册日期，格式 Y-m-d")
     * @ApiParams (name="invoice_amount", type="float", required=false, description="购车发票金额")
     * @ApiParams (name="tax_amount", type="float", required=false, description="购置税金额")
     * @ApiParams (name="product_id", type="integer", required=true, description="产品ID")
     * @ApiParams (name="insurance_company_id", type="integer", required=false, description="保险公司ID，不传则取产品关联")
     * @ApiParams (name="need_invoice", type="integer", required=false, description="是否开票:0否/1是")
     * @ApiParams (name="service_fee", type="float", required=true, description="合同服务费用，须大于0")
     * @ApiParams (name="contract_start_time", type="string", required=true, description="合同生效时间，时间戳或日期时间字符串")
     * @ApiParams (name="images", type="string", required=false, description="影像资料，多张用英文逗号分隔，也可传数组")
     * @ApiParams (name="remark", type="string", required=false, description="备注")
     */
    public function create()
    {
        try {
            if ($this->operatorType === 'sales') {
                $order = OrderService::createByOperator('sales', $this->getSalesId(), null, $this->request->post());
            } else {
                $order = OrderService::createByOperator('channel', 0, $this->getChannel(), $this->request->post());
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $order = OrderModel::with(['channel', 'product'])->find($order->id);
        $this->success('订单创建成功', ['order' => $order]);
    }

    /**
     * 订单列表
     *
     * @ApiTitle (订单列表)
     * @ApiMethod (GET)
     * @ApiRoute (/api/order/index)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     * @ApiParams (name="page", type="integer", required=false, description="页码")
     * @ApiParams (name="limit", type="integer", required=false, description="每页条数")
     * @ApiParams (name="status", type="string", required=false, description="订单状态:pending/approved/payment_confirmed/rejected/refunded")
     * @ApiParams (name="channel_id", type="integer", required=false, description="渠道ID，仅销售端筛选")
     */
    public function index()
    {
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = min(50, max(1, (int)$this->request->param('limit', 10)));
        $filters = [
            'status'     => $this->request->param('status', ''),
            'channel_id' => (int)$this->request->param('channel_id', 0),
        ];

        $salesId = $this->operatorType === 'sales' ? $this->getSalesId() : 0;
        $channelId = $this->operatorType === 'channel' ? $this->getChannelId() : 0;

        $query = OrderService::buildListQuery($this->operatorType, $salesId, $channelId, $filters);
        $list = $query->order('id desc')->paginate($limit, false, ['page' => $page]);

        $this->success('', [
            'operator_type' => $this->operatorType,
            'total'         => $list->total(),
            'list'          => $list->items(),
        ]);
    }

    /**
     * 订单详情
     *
     * @ApiTitle (订单详情)
     * @ApiMethod (GET)
     * @ApiRoute (/api/order/detail)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="订单ID")
     */
    public function detail()
    {
        $id = (int)$this->request->param('id');
        try {
            $order = OrderService::getDetail(
                $this->operatorType,
                $this->operatorType === 'sales' ? $this->getSalesId() : 0,
                $this->operatorType === 'channel' ? $this->getChannelId() : 0,
                $id
            );
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', ['detail' => $order]);
    }

    /**
     * 订单状态统计
     *
     * @ApiTitle (订单统计)
     * @ApiMethod (GET)
     * @ApiRoute (/api/order/stat)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     */
    public function stat()
    {
        $stat = OrderService::getStat(
            $this->operatorType,
            $this->operatorType === 'sales' ? $this->getSalesId() : 0,
            $this->operatorType === 'channel' ? $this->getChannelId() : 0
        );
        $this->success('', [
            'operator_type' => $this->operatorType,
            'stat'          => $stat,
        ]);
    }

    /**
     * 订单备注列表
     *
     * @ApiTitle (订单备注列表)
     * @ApiMethod (GET)
     * @ApiRoute (/api/order/remarkList)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="订单ID")
     */
    public function remarkList()
    {
        $orderId = (int)$this->request->param('id');
        if ($orderId <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            OrderService::getDetail(
                $this->operatorType,
                $this->operatorType === 'sales' ? $this->getSalesId() : 0,
                $this->operatorType === 'channel' ? $this->getChannelId() : 0,
                $orderId
            );
            $list = OrderRemarkService::getListByOrderId($orderId);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', [
            'order_id' => $orderId,
            'list'     => $list,
        ]);
    }

    /**
     * 添加订单备注
     *
     * @ApiTitle (添加订单备注)
     * @ApiMethod (POST)
     * @ApiRoute (/api/order/addRemark)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售或渠道登录Token")
     * @ApiParams (name="id", type="integer", required=true, description="订单ID")
     * @ApiParams (name="content", type="string", required=true, description="备注内容，最多500字")
     */
    public function addRemark()
    {
        $orderId = (int)$this->request->post('id', 0);
        $content = $this->request->post('content', '');
        if ($orderId <= 0) {
            $this->error(__('Invalid parameters'));
        }
        try {
            $remark = OrderRemarkService::addByH5(
                $this->operatorType,
                $this->operatorType === 'sales' ? $this->getSalesId() : 0,
                $this->operatorType === 'channel' ? $this->getChannelId() : 0,
                $orderId,
                $this->operatorType === 'sales' ? $this->getSalesId() : $this->getChannelId(),
                $this->getOperatorName(),
                $content
            );
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('备注添加成功', ['remark' => $remark]);
    }

    /**
     * 当前操作人姓名
     */
    protected function getOperatorName()
    {
        if ($this->operatorType === 'sales') {
            $sales = $this->salesAuth->getSales();
            return (string)($sales->name ?: $sales->username);
        }
        $channel = $this->channelAuth->getChannel();
        return (string)($channel->name ?: $channel->username);
    }
}
