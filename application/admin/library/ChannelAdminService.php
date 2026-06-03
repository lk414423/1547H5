<?php

declare(strict_types=1);

namespace app\admin\library;

use app\admin\model\Admin;
use app\admin\model\AuthGroup;
use app\admin\model\AuthGroupAccess;
use app\admin\model\AuthRule;
use app\admin\model\Channel;
use fast\Random;
use think\Db;

/**
 * 渠道后台账号同步
 */
class ChannelAdminService
{
    const GROUP_NAME = '渠道';

    protected static $allowedRules = [
        'index',
        'index/index',
        'index/logout',
        'dashboard',
        'dashboard/index',
        'general/profile',
        'general/profile/index',
        'general/profile/update',
        'channel',
        'channel/profile',
        'channel/profile/index',
        'channel/commission',
        'channel/commission/index',
        'channel/commission/log',
        'channel/commission/withdraw',
        'channel/commission/withdrawList',
    ];

    public static function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $adminTable = Db::name('admin')->getTable();
        self::addColumn($adminTable, 'channel_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '关联渠道ID'");

        if (!self::tableExists(Db::name('channel')->getTable())) {
            return;
        }

        $channelTable = Db::name('channel')->getTable();
        self::ensureChannelColumns($channelTable);
        self::ensureChannelTokenTable();
        self::ensureChannelBankCardTable();
        self::ensureSalesColumns();
    }

    /**
     * 补全渠道表字段
     */
    protected static function ensureChannelColumns($table)
    {
        self::addColumn($table, 'owner_type', "enum('platform','franchisee') NOT NULL DEFAULT 'platform' COMMENT '所属方'");
        self::addColumn($table, 'franchisee_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID'");
        self::addColumn($table, 'username', "varchar(50) NOT NULL DEFAULT '' COMMENT '账号'");
        self::addColumn($table, 'password', "varchar(32) NOT NULL DEFAULT '' COMMENT '密码'");
        self::addColumn($table, 'salt', "varchar(30) NOT NULL DEFAULT '' COMMENT '密码盐'");
        self::addColumn($table, 'job_no', "varchar(50) NOT NULL DEFAULT '' COMMENT '工号'");
        self::addColumn($table, 'commission_rate', "decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '佣金比例(%)'");
        self::addColumn($table, 'address', "varchar(255) NOT NULL DEFAULT '' COMMENT '渠道地址'");
        self::addColumn($table, 'order_count', "int unsigned NOT NULL DEFAULT '0' COMMENT '总成交订单'");
        self::addColumn($table, 'sales_amount', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '销售额'");
        self::addColumn($table, 'remain_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '剩余佣金'");
        self::addColumn($table, 'total_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '总获得佣金'");
        self::addColumn($table, 'withdrawn_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '已提现佣金'");
        self::addColumn($table, 'show_commission', "tinyint unsigned NOT NULL DEFAULT '1' COMMENT '佣金模块:0=隐藏,1=展示'");
        self::addColumn($table, 'admin_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '关联后台账号'");
        self::addColumn($table, 'logintime', "bigint DEFAULT NULL COMMENT '登录时间'");
        self::addColumn($table, 'loginip', "varchar(50) DEFAULT NULL COMMENT '登录IP'");
        self::addColumn($table, 'status', "enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态:normal=启用,hidden=禁用'");
    }

    /**
     * 补全销售表字段（关联销售下拉等依赖 status）
     */
    protected static function ensureSalesColumns()
    {
        if (!self::tableExists(Db::name('sales')->getTable())) {
            return;
        }
        $salesTable = Db::name('sales')->getTable();
        self::addColumn($salesTable, 'status', "enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态:normal=启用,hidden=禁用'");
    }

    /**
     * 创建渠道 Token 表
     */
    protected static function ensureChannelTokenTable()
    {
        $table = Db::name('channel_token')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `token` varchar(50) NOT NULL COMMENT 'Token',
          `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
          `client_type` varchar(20) NOT NULL DEFAULT 'h5' COMMENT '客户端:h5/pc',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `expiretime` bigint DEFAULT NULL COMMENT '过期时间',
          PRIMARY KEY (`token`),
          KEY `channel_id` (`channel_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道Token表'");
    }

    protected static function ensureChannelBankCardTable()
    {
        $table = Db::name('channel_bank_card')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
          `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '姓名',
          `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '开户行',
          `branch_name` varchar(100) NOT NULL DEFAULT '' COMMENT '支行',
          `card_no` varchar(30) NOT NULL DEFAULT '' COMMENT '银行卡号',
          `is_default` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否默认:0否1是',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          KEY `channel_id` (`channel_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道银行卡'");
    }

    protected static function tableExists($table)
    {
        $result = Db::query("SHOW TABLES LIKE '{$table}'");
        return !empty($result);
    }

    protected static function addColumn($table, $column, $definition)
    {
        if (!self::columnExists($table, $column)) {
            Db::execute("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    protected static function columnExists($table, $column)
    {
        $columns = Db::query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        return !empty($columns);
    }

    public static function getGroupId()
    {
        self::ensureSchema();
        $group = AuthGroup::where('name', self::GROUP_NAME)->find();
        if ($group) {
            self::syncGroupRules($group);
            return (int)$group->id;
        }
        return self::createGroup();
    }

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

    protected static function syncGroupRules($group)
    {
        $ruleIds = self::getAllowedRuleIds();
        $rules = implode(',', $ruleIds);
        if ($group->rules !== $rules) {
            $group->save(['rules' => $rules, 'updatetime' => time()]);
        }
    }

    protected static function getAllowedRuleIds()
    {
        return AuthRule::where('name', 'in', self::$allowedRules)->column('id') ?: [];
    }

    public static function getLinkedAdminId($channelId)
    {
        return (int)Db::name('channel')->where('id', $channelId)->value('admin_id');
    }

    public static function setLinkedAdminId($channelId, $adminId)
    {
        Db::name('channel')->where('id', $channelId)->update([
            'admin_id'   => (int)$adminId,
            'updatetime' => time(),
        ]);
    }

    public static function syncAdmin($channel, $plainPassword = null)
    {
        self::ensureSchema();
        $auth = Auth::instance();
        $channelId = (int)$channel->id;
        $linkedAdminId = self::getLinkedAdminId($channelId);

        $data = [
            'username'    => $channel->username,
            'nickname'    => $channel->name,
            'channel_id'  => $channelId,
            'franchisee_id' => 0,
            'status'      => $channel->status,
            'avatar'      => '/assets/img/avatar.png',
        ];

        if ($plainPassword !== null && $plainPassword !== '') {
            $salt = Random::alnum();
            $data['salt'] = $salt;
            $data['password'] = $auth->getEncryptPassword($plainPassword, $salt);
        } elseif ($channel->password && $channel->salt) {
            $data['salt'] = $channel->salt;
            $data['password'] = $channel->password;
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
                self::setLinkedAdminId($channelId, $adminId);
            }
            Db::commit();
            return $adminId;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function deleteAdmin($channel)
    {
        $adminId = self::getLinkedAdminId((int)$channel->id);
        if ($adminId <= 0) {
            return;
        }
        Db::startTrans();
        try {
            AuthGroupAccess::where('uid', $adminId)->delete();
            Admin::destroy($adminId);
            self::setLinkedAdminId((int)$channel->id, 0);
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function checkUsernameAvailable($username, $excludeAdminId = 0, $excludeChannelId = 0)
    {
        self::ensureSchema();
        $adminQuery = Admin::where('username', $username);
        if ($excludeAdminId > 0) {
            $adminQuery->where('id', '<>', $excludeAdminId);
        }
        if ($adminQuery->find()) {
            return false;
        }
        $salesQuery = \app\admin\model\Sales::where('username', $username);
        if ($salesQuery->find()) {
            return false;
        }
        $channelQuery = Channel::where('username', $username);
        if ($excludeChannelId > 0) {
            $channelQuery->where('id', '<>', $excludeChannelId);
        }
        return !$channelQuery->find();
    }
}
