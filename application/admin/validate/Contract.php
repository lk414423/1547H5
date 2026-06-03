<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class Contract extends Validate
{
    protected $rule = [
        'name'        => 'require|max:100|unique:contract',
        'service_fee' => 'require|float|egt:0',
    ];

    protected $scene = [
        'add'  => ['name', 'service_fee'],
        'edit' => ['name', 'service_fee'],
    ];

    protected function sceneEdit()
    {
        $id = (int)request()->param('ids');
        return $this->remove('name', 'unique')
            ->append('name', 'require|max:100|unique:contract,name,' . $id);
    }

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'name'        => __('Name'),
            'service_fee' => __('Service_fee'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
