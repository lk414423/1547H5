<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class Product extends Validate
{
    protected $rule = [
        'name'                 => 'require|max:100',
        'thumb'                => 'require|max:255',
        'contract_id'          => 'require|number|gt:0',
        'service_fee'          => 'require|float|egt:0',
        'insurance_company_id' => 'require|number|gt:0',
        'insurance_commission_rate' => 'float|between:0,100',
        'content'              => 'require',
        'status'               => 'in:normal,hidden',
    ];

    protected $scene = [
        'add'  => ['name', 'thumb', 'contract_id', 'service_fee', 'insurance_company_id', 'insurance_commission_rate', 'content', 'status'],
        'edit' => ['name', 'thumb', 'contract_id', 'service_fee', 'insurance_company_id', 'insurance_commission_rate', 'content', 'status'],
    ];

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'name'                 => __('Name'),
            'thumb'                => __('Thumb'),
            'contract_id'          => __('Contract_id'),
            'service_fee'          => __('Service_fee'),
            'insurance_company_id' => __('Insurance_company_id'),
            'insurance_commission_rate' => __('Insurance_commission_rate'),
            'content'              => __('Content'),
            'status'               => __('Status'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
