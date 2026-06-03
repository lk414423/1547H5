<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Order;
use app\common\model\OrderRemark;

/**
 * 订单备注业务
 */
class OrderRemarkService
{
    /**
     * 获取订单备注列表
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getListByOrderId($orderId)
    {
        SalesSchemaService::ensureSchema();
        $list = OrderRemark::where('order_id', (int)$orderId)
            ->order('id desc')
            ->select();
        $items = [];
        foreach ($list as $item) {
            $items[] = self::formatItem($item);
        }
        return $items;
    }

    /**
     * 添加订单备注
     */
    public static function addRemark($orderId, $operatorType, $operatorId, $operatorName, $content)
    {
        SalesSchemaService::ensureSchema();
        $orderId = (int)$orderId;
        $content = trim((string)$content);
        if ($content === '') {
            throw new \Exception('请输入备注内容');
        }
        if (mb_strlen($content) > 500) {
            throw new \Exception('备注内容不能超过500字');
        }
        $types = ['admin', 'sales', 'channel'];
        if (!in_array($operatorType, $types, true)) {
            throw new \Exception('操作身份无效');
        }
        $order = Order::get($orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        $operatorName = trim((string)$operatorName);
        if ($operatorName === '') {
            $operatorName = $operatorType === 'admin' ? '管理员' : '未知';
        }

        $remark = OrderRemark::create([
            'order_id'      => $orderId,
            'operator_type' => $operatorType,
            'operator_id'   => (int)$operatorId,
            'operator_name' => $operatorName,
            'content'       => $content,
            'createtime'    => time(),
        ]);

        return self::formatItem($remark);
    }

    /**
     * H5 端校验订单归属后添加备注
     */
    public static function addByH5($operatorType, $salesId, $channelId, $orderId, $operatorId, $operatorName, $content)
    {
        OrderService::getDetail($operatorType, (int)$salesId, (int)$channelId, (int)$orderId);
        return self::addRemark($orderId, $operatorType, $operatorId, $operatorName, $content);
    }

    public static function formatItem(OrderRemark $item)
    {
        return [
            'id'                 => (int)$item->id,
            'order_id'           => (int)$item->order_id,
            'operator_type'      => (string)$item->operator_type,
            'operator_type_text' => (string)$item->operator_type_text,
            'operator_id'        => (int)$item->operator_id,
            'operator_name'      => (string)$item->operator_name,
            'content'            => (string)$item->content,
            'createtime'         => (int)$item->createtime,
            'createtime_text'    => $item->createtime ? date('Y-m-d H:i:s', (int)$item->createtime) : '',
        ];
    }
}
