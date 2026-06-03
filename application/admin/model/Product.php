<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class Product extends Model
{
    protected $name = 'product';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $append = [
        'status_text',
    ];

    public function getStatusList()
    {
        return ['normal' => __('Normal'), 'hidden' => __('Hidden')];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ?: ($data['status'] ?? '');
        $list = $this->getStatusList();
        return $list[$value] ?? '';
    }

    public function contract()
    {
        return $this->belongsTo('Contract', 'contract_id', 'id', [], 'LEFT')->setEagerlyType(1);
    }

    public function insuranceCompany()
    {
        return $this->belongsTo('InsuranceCompany', 'insurance_company_id', 'id', [], 'LEFT')->setEagerlyType(1);
    }

    public function commissions()
    {
        return $this->hasMany('ProductCommission', 'product_id', 'id');
    }
}
