<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class InsuranceCompany extends Validate
{
    protected $rule = [
        'name' => 'require|max:100|unique:insurance_company',
    ];

    protected $scene = [
        'add'  => ['name'],
        'edit' => ['name'],
    ];

    protected function sceneEdit()
    {
        $id = (int)request()->param('ids');
        return $this->remove('name', 'unique')
            ->append('name', 'require|max:100|unique:insurance_company,name,' . $id);
    }

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'name' => __('Name'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
