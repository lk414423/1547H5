<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class Channel extends Validate
{
    protected $rule = [
        'sales_id'        => 'require|number|gt:0',
        'username'        => 'require|regex:\w{3,30}|unique:channel',
        'password'        => 'require|regex:\S{6,30}',
        'name'            => 'require|max:100',
        'job_no'          => 'require|max:50|unique:channel',
        'commission_rate' => 'require|float|between:0,100',
        'address'         => 'require|max:255',
        'show_commission' => 'in:0,1',
    ];

    protected $scene = [
        'add'  => ['sales_id', 'username', 'password', 'name', 'job_no', 'commission_rate', 'address', 'show_commission'],
        'edit' => ['username', 'name', 'job_no', 'commission_rate', 'address', 'show_commission'],
    ];

    protected function sceneEdit()
    {
        $id = (int)request()->param('ids');
        return $this->remove('username', 'unique')
            ->remove('job_no', 'unique')
            ->append('username', 'require|regex:\w{3,30}|unique:channel,username,' . $id)
            ->append('job_no', 'require|max:50|unique:channel,job_no,' . $id);
    }

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'sales_id'        => __('Sales_id'),
            'username'        => __('Username'),
            'password'        => __('Password'),
            'name'            => __('Name'),
            'job_no'          => __('Job_no'),
            'commission_rate' => __('Commission_rate'),
            'address'         => __('Address'),
            'show_commission' => __('Show_commission'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
