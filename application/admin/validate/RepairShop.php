<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class RepairShop extends Validate
{
    protected $rule = [
        'name' => 'require|max:100|unique:repair_shop',
    ];

    protected $scene = [
        'add'  => ['name'],
        'edit' => ['name'],
    ];

    protected function sceneEdit()
    {
        $id = (int)request()->param('ids');
        return $this->remove('name', 'unique')
            ->append('name', 'require|max:100|unique:repair_shop,name,' . $id);
    }

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'name' => __('Name'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
