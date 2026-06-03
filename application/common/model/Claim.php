<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

/**
 * 事故理赔/售后单
 */
class Claim extends Model
{
    protected $name = 'claim';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $append = [
        'status_text',
    ];

    public function getStatusList()
    {
        return [
            'pending'   => '待处理',
            'following' => '跟进中',
            'completed' => '已完成',
            'closed'    => '已关闭',
        ];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ?: ($data['status'] ?? '');
        $list = $this->getStatusList();
        return $list[$value] ?? '';
    }

    public function followers()
    {
        return $this->hasMany('ClaimFollower', 'claim_id', 'id');
    }

    public function order()
    {
        return $this->belongsTo('Order', 'order_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
