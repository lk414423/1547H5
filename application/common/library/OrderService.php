<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\model\Product as ProductModel;
use app\common\model\Channel;
use app\common\model\Order;
use fast\Random;
use think\Db;

/**
 * 订单业务（销售/渠道统一）
 */
class OrderService
{
    public static function getCreateFormForSales($salesId)
    {
        return [
            'channel_selectable' => true,
            'channel_required'   => false,
            'default_channel'    => null,
            'channels'           => self::getChannelOptions((int)$salesId),
        ];
    }

    public static function getCreateFormForChannel(Channel $channel)
    {
        return [
            'channel_selectable' => false,
            'channel_required'   => false,
            'default_channel'    => self::formatChannelOption($channel),
            'channels'           => [],
        ];
    }

    public static function getChannelOptions($salesId)
    {
        $list = Channel::where('sales_id', (int)$salesId)
            ->where('status', 'normal')
            ->order('id desc')
            ->select();
        $items = [];
        foreach ($list as $row) {
            $items[] = self::formatChannelOption($row);
        }
        return $items;
    }

    public static function getChannelInfo($channelId, $salesId = 0)
    {
        $channelId = (int)$channelId;
        if ($channelId <= 0) {
            return null;
        }
        $query = Channel::where('id', $channelId)->where('status', 'normal');
        if ($salesId > 0) {
            $query->where('sales_id', (int)$salesId);
        }
        $channel = $query->find();
        return $channel ? self::formatChannelOption($channel) : null;
    }

    public static function createBySales($salesId, array $params)
    {
        $channelId = (int)($params['channel_id'] ?? 0);
        $channelAddress = trim((string)($params['channel_address'] ?? ''));

        if ($channelId > 0) {
            $channel = self::resolveSalesChannel($salesId, $channelId);
            if ($channelAddress === '') {
                $channelAddress = (string)$channel->address;
            }
        } else {
            $channelId = 0;
        }

        return self::createOrder([
            'sales_id'        => (int)$salesId,
            'channel_id'      => $channelId,
            'channel_address' => $channelAddress,
        ], $params);
    }

    public static function createByChannel(Channel $channel, array $params)
    {
        $salesId = (int)$channel->sales_id;
        if ($salesId <= 0) {
            throw new \Exception('渠道未关联销售，无法开单');
        }

        $channelAddress = trim((string)($params['channel_address'] ?? ''));
        if ($channelAddress === '') {
            $channelAddress = (string)$channel->address;
        }

        return self::createOrder([
            'sales_id'        => $salesId,
            'channel_id'      => (int)$channel->id,
            'channel_address' => $channelAddress,
        ], $params);
    }

    public static function getCreateFormConfig($operatorType, $salesId = 0, $channel = null)
    {
        if ($operatorType === 'sales') {
            $config = self::getCreateFormForSales((int)$salesId);
        } else {
            if (!$channel instanceof Channel) {
                throw new \Exception('渠道信息无效');
            }
            $config = self::getCreateFormForChannel($channel);
        }
        $config['operator_type'] = $operatorType;
        return $config;
    }

    public static function createByOperator($operatorType, $salesId, $channel, array $params)
    {
        if ($operatorType === 'sales') {
            return self::createBySales((int)$salesId, $params);
        }
        if (!$channel instanceof Channel) {
            throw new \Exception('渠道信息无效');
        }
        return self::createByChannel($channel, $params);
    }

    public static function buildListQuery($operatorType, $salesId, $channelId, array $filters = [])
    {
        $query = Order::with(['channel', 'product']);
        if ($operatorType === 'sales') {
            $query->where('sales_id', (int)$salesId);
            $filterChannelId = (int)($filters['channel_id'] ?? 0);
            if ($filterChannelId > 0) {
                $query->where('channel_id', $filterChannelId);
            }
        } else {
            $query->where('channel_id', (int)$channelId);
        }

        $status = (string)($filters['status'] ?? '');
        $validStatuses = array_keys((new Order())->getStatusList());
        if ($status !== '' && in_array($status, $validStatuses, true)) {
            $query->where('status', $status);
        }
        return $query;
    }

    public static function getDetail($operatorType, $salesId, $channelId, $orderId)
    {
        $query = Order::with(['channel', 'product'])->where('id', (int)$orderId);
        if ($operatorType === 'sales') {
            $query->where('sales_id', (int)$salesId);
        } else {
            $query->where('channel_id', (int)$channelId);
        }
        $order = $query->find();
        if (!$order) {
            throw new \Exception('订单不存在');
        }
        return $order;
    }

    public static function getStat($operatorType, $salesId, $channelId)
    {
        $stat = [];
        foreach (array_keys((new Order())->getStatusList()) as $status) {
            $query = Order::where('status', $status);
            if ($operatorType === 'sales') {
                $query->where('sales_id', (int)$salesId);
            } else {
                $query->where('channel_id', (int)$channelId);
            }
            $stat[$status] = $query->count();
        }
        return $stat;
    }

    public static function getOwnedBySales($orderId, $salesId)
    {
        $order = Order::get($orderId);
        if (!$order || (int)$order->sales_id !== (int)$salesId) {
            throw new \Exception('订单不存在');
        }
        return $order;
    }

    protected static function createOrder(array $identity, array $params)
    {
        SalesSchemaService::ensureSchema();
        self::validateParams($params);

        $productId = (int)$params['product_id'];
        $product = ProductModel::with(['insuranceCompany'])
            ->where('status', 'normal')
            ->find($productId);
        if (!$product) {
            throw new \Exception('产品不存在或已下架');
        }

        $serviceFee = round((float)$params['service_fee'], 2);
        if ($serviceFee <= 0) {
            throw new \Exception('合同服务费用必须大于0');
        }

        $insuranceCompanyId = (int)($params['insurance_company_id'] ?? 0);
        if ($insuranceCompanyId <= 0 && $product->insurance_company_id) {
            $insuranceCompanyId = (int)$product->insurance_company_id;
        }

        $contractStartTime = self::parseDateTime($params['contract_start_time'] ?? '');
        $contractTerm = (int)($params['contract_term'] ?? 0);
        if (!in_array($contractTerm, [1, 2, 3], true)) {
            throw new \Exception('请选择合同期限');
        }

        $registerDate = self::parseDate($params['register_date'] ?? '');

        Db::startTrans();
        try {
            $order = Order::create([
                'order_sn'             => self::generateOrderSn(),
                'sales_id'             => $identity['sales_id'],
                'channel_id'           => $identity['channel_id'],
                'channel_address'      => $identity['channel_address'],
                'product_id'           => $productId,
                'amount'               => $serviceFee,
                'commission'           => 0,
                'status'               => 'pending',
                'owner_name'           => trim((string)$params['owner_name']),
                'id_number'            => trim((string)$params['id_number']),
                'phone'                => trim((string)$params['phone']),
                'plate_no'             => trim((string)$params['plate_no']),
                'vehicle_brand'        => trim((string)$params['vehicle_brand']),
                'vehicle_model'        => trim((string)$params['vehicle_model']),
                'usage_type'           => $params['usage_type'] === 'non_commercial' ? 'non_commercial' : 'commercial',
                'vin'                  => trim((string)$params['vin']),
                'engine_no'            => trim((string)$params['engine_no']),
                'register_date'        => $registerDate,
                'invoice_amount'       => round((float)$params['invoice_amount'], 2),
                'tax_amount'           => round((float)$params['tax_amount'], 2),
                'insurance_company_id' => $insuranceCompanyId,
                'need_invoice'         => !empty($params['need_invoice']) ? 1 : 0,
                'service_fee'          => $serviceFee,
                'contract_start_time'  => $contractStartTime,
                'contract_term'        => $contractTerm,
                'images'               => self::normalizeImages($params['images'] ?? ''),
                'remark'               => trim((string)($params['remark'] ?? '')),
                'createtime'           => time(),
                'updatetime'           => time(),
            ]);
            Db::commit();
            return $order;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    protected static function validateParams(array $params)
    {
        $required = [
            'owner_name'          => '请输入车主名称',
            'id_number'           => '请输入车主证件号码',
            'phone'               => '请输入电话号码',
            'plate_no'            => '请输入车牌',
            'vehicle_brand'       => '请输入车辆品牌',
            'vehicle_model'       => '请输入车辆型号',
            'vin'                 => '请输入车架号',
            'engine_no'           => '请输入发动机号',
            'register_date'       => '请选择注册日期',
            'product_id'          => '请选择产品',
            'service_fee'         => '请输入合同服务费用',
            'contract_start_time' => '请选择合同生效时间',
        ];
        foreach ($required as $field => $message) {
            $value = $params[$field] ?? '';
            if ($value === '' || $value === null) {
                throw new \Exception($message);
            }
        }
    }

    protected static function resolveSalesChannel($salesId, $channelId)
    {
        $channel = Channel::where('id', (int)$channelId)
            ->where('sales_id', (int)$salesId)
            ->where('status', 'normal')
            ->find();
        if (!$channel) {
            throw new \Exception('渠道不存在或不属于当前销售');
        }
        return $channel;
    }

    protected static function formatChannelOption(Channel $channel)
    {
        return [
            'id'       => (int)$channel->id,
            'name'     => (string)$channel->name,
            'username' => (string)$channel->username,
            'address'  => (string)$channel->address,
        ];
    }

    protected static function generateOrderSn()
    {
        do {
            $sn = 'SO' . date('YmdHis') . Random::numeric(4);
        } while (Order::where('order_sn', $sn)->count() > 0);
        return $sn;
    }

    protected static function parseDateTime($value)
    {
        $timestamp = is_numeric($value) ? (int)$value : strtotime((string)$value);
        if (!$timestamp) {
            throw new \Exception('合同生效时间格式无效');
        }
        return $timestamp;
    }

    protected static function parseDate($value)
    {
        $timestamp = strtotime((string)$value);
        if (!$timestamp) {
            throw new \Exception('注册日期格式无效');
        }
        return date('Y-m-d', $timestamp);
    }

    protected static function normalizeImages($images)
    {
        if (is_array($images)) {
            $images = implode(',', $images);
        }
        $urls = array_filter(array_map('trim', explode(',', (string)$images)));
        return implode(',', $urls);
    }
}
