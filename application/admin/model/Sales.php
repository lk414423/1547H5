<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class Sales extends Model
{
    protected $name = 'sales';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $hidden = [
        'password',
        'salt',
    ];

    protected $append = [
        'owner_type_text',
        'status_text',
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

        self::afterUpdate(function ($row) {
            $changed = $row->getChangedData();
            if (isset($changed['status']) && $changed['status'] === 'hidden') {
                \app\common\model\SalesToken::where('sales_id', $row->id)->delete();
            }
        });
    }

    public function getOwnerTypeList()
    {
        return ['platform' => __('Platform'), 'franchisee' => __('Franchisee')];
    }

    public function getStatusList()
    {
        return ['normal' => __('Normal'), 'hidden' => __('Hidden')];
    }

    public function getOwnerTypeTextAttr($value, $data)
    {
        $value = $value ?: ($data['owner_type'] ?? '');
        $list = $this->getOwnerTypeList();
        return $list[$value] ?? '';
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ?: ($data['status'] ?? '');
        $list = $this->getStatusList();
        return $list[$value] ?? '';
    }

    public function franchisee()
    {
        return $this->belongsTo('Franchisee', 'franchisee_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function channels()
    {
        return $this->hasMany('Channel', 'sales_id', 'id');
    }
}
