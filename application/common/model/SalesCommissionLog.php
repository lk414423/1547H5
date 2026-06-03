<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class SalesCommissionLog extends Model
{
    protected $name = 'sales_commission_log';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';

    protected $append = [
        'type_text',
    ];

    public function getTypeList()
    {
        return [
            'earn'     => '获得佣金',
            'withdraw' => '提现',
            'deduct'   => '扣减',
            'refund'   => '退回',
        ];
    }

    public function getTypeTextAttr($value, $data)
    {
        $value = $value ?: ($data['type'] ?? '');
        $list = $this->getTypeList();
        return $list[$value] ?? '';
    }
}
