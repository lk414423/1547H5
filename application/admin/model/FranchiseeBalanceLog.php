<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class FranchiseeBalanceLog extends Model
{
    protected $name = 'franchisee_balance_log';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';

    protected $append = [
        'type_text',
        'createtime_text',
    ];

    public function getTypeList()
    {
        return ['recharge' => __('Recharge'), 'deduct' => __('Deduct')];
    }

    public function getTypeTextAttr($value, $data)
    {
        $value = $value ?: ($data['type'] ?? '');
        $list = $this->getTypeList();
        return $list[$value] ?? '';
    }

    public function getCreatetimeTextAttr($value, $data)
    {
        $value = $value ?: ($data['createtime'] ?? '');
        return is_numeric($value) ? date('Y-m-d H:i:s', (int)$value) : $value;
    }

    public function franchisee()
    {
        return $this->belongsTo('Franchisee', 'franchisee_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
