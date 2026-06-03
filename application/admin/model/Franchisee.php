<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class Franchisee extends Model
{
    protected $name = 'franchisee';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $hidden = [
        'password',
        'salt',
    ];

    protected static function init()
    {
        self::beforeInsert(function ($row) {
            if (isset($row->password) && $row->password) {
                $salt = \fast\Random::alnum();
                $row->salt = $salt;
                $row->password = \app\common\library\Auth::instance()->getEncryptPassword($row->password, $salt);
            }
        });

        self::beforeUpdate(function ($row) {
            $changed = $row->getChangedData();
            if (isset($changed['password'])) {
                if ($changed['password']) {
                    $salt = \fast\Random::alnum();
                    $row->salt = $salt;
                    $row->password = \app\common\library\Auth::instance()->getEncryptPassword($changed['password'], $salt);
                } else {
                    unset($row->password);
                }
            }
        });
    }

    public function getStatusList()
    {
        return ['normal' => __('Normal'), 'hidden' => __('Hidden')];
    }
}
