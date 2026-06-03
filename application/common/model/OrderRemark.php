<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

/**
 * 订单备注
 */
class OrderRemark extends Model
{
    protected $name = 'order_remark';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = false;

    protected $append = [
        'operator_type_text',
    ];

    public function getOperatorTypeList()
    {
        return [
            'admin'   => '后台',
            'sales'   => '销售',
            'channel' => '渠道',
        ];
    }

    public function getOperatorTypeTextAttr($value, $data)
    {
        $value = $value ?: ($data['operator_type'] ?? '');
        $list = $this->getOperatorTypeList();
        return $list[$value] ?? '';
    }

    public function order()
    {
        return $this->belongsTo('Order', 'order_id', 'id', [], 'LEFT')->setEagerlyType(1);
    }
}
