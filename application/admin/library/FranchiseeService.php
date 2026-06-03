<?php

declare(strict_types=1);

namespace app\admin\library;

use app\admin\model\Admin;
use app\admin\model\AuthGroup;
use app\admin\model\AuthGroupAccess;
use app\admin\model\AuthRule;
use fast\Random;
use think\Db;

/**
 * 加盟商后台账号同步
 */
class FranchiseeService
{
    const GROUP_NAME = '加盟商';

    /**
     * 加盟商可访问的权限节点
     */
    protected static $allowedRules = [
        'index',
        'index/index',
        'index/logout',
        'dashboard',
        'dashboard/index',
        'franchisee',
        'franchisee/franchisee',
        'franchisee/franchisee/index',
        'franchisee/franchisee/edit',
        'franchisee/balance_log',
        'franchisee/balance_log/index',
        'general/profile',
        'general/profile/index',
        'general/profile/update',
    ];

    /**
     * 确保关联字段存在
     */
    public static function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $franchiseeTable = Db::name('franchisee')->getTable();
        $adminTable = Db::name('admin')->getTable();

        if (!self::columnExists($franchiseeTable, 'admin_id')) {
            Db::execute("ALTER TABLE `{$franchiseeTable}` ADD COLUMN `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联后台管理员ID' AFTER `status`");
        }
        if (!self::columnExists($adminTable, 'franchisee_id')) {
            Db::execute("ALTER TABLE `{$adminTable}` ADD COLUMN `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联加盟商ID' AFTER `status`");
        }
    }

    /**
     * 获取加盟商关联的管理员ID
     */
    public static function getLinkedAdminId($franchiseeId)
    {
        self::ensureSchema();
        return (int)Db::name('franchisee')->where('id', $franchiseeId)->value('admin_id');
    }

    /**
     * 更新加盟商关联的管理员ID
     */
    public static function setLinkedAdminId($franchiseeId, $adminId)
    {
        self::ensureSchema();
        Db::name('franchisee')->where('id', $franchiseeId)->update([
            'admin_id'   => (int)$adminId,
            'updatetime' => time(),
        ]);
    }

    /**
     * 判断数据表字段是否存在
     */
    protected static function columnExists($table, $column)
    {
        $columns = Db::query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        return !empty($columns);
    }

    /**
     * 获取或创建加盟商角色组
     */
    public static function getGroupId()
    {
        $group = AuthGroup::where('name', self::GROUP_NAME)->find();
        if ($group) {
            self::syncGroupRules($group);
            return (int)$group->id;
        }
        return self::createGroup();
    }

    /**
     * 创建加盟商角色组
     */
    protected static function createGroup()
    {
        $ruleIds = self::getAllowedRuleIds();
        $group = AuthGroup::create([
            'pid'        => 0,
            'name'       => self::GROUP_NAME,
            'rules'      => implode(',', $ruleIds),
            'status'     => 'normal',
            'createtime' => time(),
            'updatetime' => time(),
        ]);
        return (int)$group->id;
    }

    /**
     * 同步加盟商角色组权限
     */
    protected static function syncGroupRules($group)
    {
        $ruleIds = self::getAllowedRuleIds();
        $rules = implode(',', $ruleIds);
        if ($group->rules !== $rules) {
            $group->save(['rules' => $rules, 'updatetime' => time()]);
        }
    }

    /**
     * 获取允许的权限节点ID
     */
    protected static function getAllowedRuleIds()
    {
        $ids = AuthRule::where('name', 'in', self::$allowedRules)->column('id');
        return $ids ?: [];
    }

    /**
     * 同步加盟商后台登录账号
     *
     * @param \app\admin\model\Franchisee $franchisee
     * @param string|null                 $plainPassword 明文密码（新增或修改密码时传入）
     * @return int 管理员ID
     * @throws \Exception
     */
    public static function syncAdmin($franchisee, $plainPassword = null)
    {
        self::ensureSchema();

        $auth = Auth::instance();
        $franchiseeId = (int)$franchisee->id;
        $linkedAdminId = self::getLinkedAdminId($franchiseeId);

        $data = [
            'username'      => $franchisee->username,
            'nickname'      => $franchisee->name,
            'mobile'        => $franchisee->mobile,
            'franchisee_id' => $franchiseeId,
            'status'        => $franchisee->status,
            'avatar'        => '/assets/img/avatar.png',
        ];

        if ($plainPassword !== null && $plainPassword !== '') {
            $salt = Random::alnum();
            $data['salt'] = $salt;
            $data['password'] = $auth->getEncryptPassword($plainPassword, $salt);
        } elseif ($franchisee->password && $franchisee->salt) {
            $data['salt'] = $franchisee->salt;
            $data['password'] = $franchisee->password;
        }

        Db::startTrans();
        try {
            if ($linkedAdminId > 0) {
                $admin = Admin::get($linkedAdminId);
                if (!$admin) {
                    throw new \Exception('关联管理员不存在');
                }
                if (Admin::where('username', $data['username'])->where('id', '<>', $admin->id)->find()) {
                    throw new \Exception('账号已被其他管理员占用');
                }
                $admin->allowField(true)->save($data);
                $adminId = (int)$admin->id;
            } else {
                if (Admin::where('username', $data['username'])->find()) {
                    throw new \Exception('账号已被管理员占用');
                }
                if (empty($data['password'])) {
                    throw new \Exception('请设置登录密码');
                }
                $admin = Admin::create($data);
                $adminId = (int)$admin->id;
                AuthGroupAccess::create(['uid' => $adminId, 'group_id' => self::getGroupId()]);
                self::setLinkedAdminId($franchiseeId, $adminId);
            }
            Db::commit();
            return $adminId;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 删除加盟商关联的后台账号
     */
    public static function deleteAdmin($franchisee)
    {
        self::ensureSchema();
        $adminId = self::getLinkedAdminId((int)$franchisee->id);
        if ($adminId <= 0) {
            return;
        }
        Db::startTrans();
        try {
            AuthGroupAccess::where('uid', $adminId)->delete();
            Admin::destroy($adminId);
            self::setLinkedAdminId((int)$franchisee->id, 0);
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 检查账号是否可用
     */
    public static function checkUsernameAvailable($username, $excludeAdminId = 0, $excludeFranchiseeId = 0)
    {
        self::ensureSchema();
        $adminQuery = Admin::where('username', $username);
        if ($excludeAdminId > 0) {
            $adminQuery->where('id', '<>', $excludeAdminId);
        }
        if ($adminQuery->find()) {
            return false;
        }
        $franchiseeQuery = \app\admin\model\Franchisee::where('username', $username);
        if ($excludeFranchiseeId > 0) {
            $franchiseeQuery->where('id', '<>', $excludeFranchiseeId);
        }
        return !$franchiseeQuery->find();
    }
}
