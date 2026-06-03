<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

/**
 * 订单（销售/渠道统一）
 */
class Order extends Model
{
    protected $name = 'order';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $append = [
        'status_text',
    ];

    public function getStatusList()
    {
        return [
            'pending'            => '待审核',
            'approved'           => '已通过',
            'payment_confirmed'  => '财务确认收款',
            'rejected'           => '未通过',
            'refunded'           => '已退单',
        ];
    }

    /**
     * 计入成交/业绩的有效状态（财务确认收款后）
     */
    public static function getApprovedStatuses()
    {
        return ['payment_confirmed'];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ?: ($data['status'] ?? '');
        $list = $this->getStatusList();
        return $list[$value] ?? '';
    }

    public function sales()
    {
        return $this->belongsTo('Sales', 'sales_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function channel()
    {
        return $this->belongsTo('Channel', 'channel_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function product()
    {
        return $this->belongsTo('app\admin\model\Product', 'product_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function remarks()
    {
        return $this->hasMany('OrderRemark', 'order_id', 'id');
    }
}
