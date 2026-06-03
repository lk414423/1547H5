<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class Franchisee extends Validate
{
    protected $rule = [
        'name'     => 'require|max:100',
        'username' => 'require|regex:\w{3,30}|unique:franchisee',
        'password' => 'require|regex:\S{6,30}',
        'contact'  => 'require|max:50',
        'mobile'   => 'require|regex:1[3-9]\d{9}',
    ];

    protected $scene = [
        'add'  => ['name', 'username', 'password', 'contact', 'mobile'],
        'edit' => ['name', 'username', 'password', 'contact', 'mobile'],
    ];

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'name'     => __('Name'),
            'username' => __('Username'),
            'password' => __('Password'),
            'contact'  => __('Contact'),
            'mobile'   => __('Mobile'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
