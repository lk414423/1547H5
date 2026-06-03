<?php

declare(strict_types=1);

namespace app\common\library;

use think\Db;

/**
 * 事故理赔表结构自检
 */
class ClaimSchemaService
{
    public static function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        self::ensureClaimTable();
        self::ensureClaimFollowerTable();
        self::ensureClaimTaskTable();
        self::ensureClaimRemarkTable();
        self::upgradeClaimTaskTable();
    }

    protected static function ensureClaimTable()
    {
        $table = Db::name('claim')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `claim_sn` varchar(32) NOT NULL DEFAULT '' COMMENT '售后订单编号',
          `order_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售前订单ID',
          `order_sn` varchar(32) NOT NULL DEFAULT '' COMMENT '售前订单编号',
          `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
          `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
          `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID',
          `order_snapshot` mediumtext COMMENT '订单快照JSON',
          `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注',
          `status` enum('pending','following','completed','closed') NOT NULL DEFAULT 'pending' COMMENT '状态',
          `creator_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '创建人',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          UNIQUE KEY `claim_sn` (`claim_sn`),
          KEY `order_id` (`order_id`),
          KEY `order_sn` (`order_sn`),
          KEY `franchisee_id` (`franchisee_id`),
          KEY `creator_admin_id` (`creator_admin_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='事故理赔/售后单'");
    }

    protected static function ensureClaimFollowerTable()
    {
        $table = Db::name('claim_follower')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `claim_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售后单ID',
          `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '跟进人员ID',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          PRIMARY KEY (`id`),
          UNIQUE KEY `claim_admin` (`claim_id`,`admin_id`),
          KEY `admin_id` (`admin_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='理赔跟进人员'");
    }

    protected static function ensureClaimTaskTable()
    {
        $table = Db::name('claim_task')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `claim_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售后单ID',
          `task_type` varchar(32) NOT NULL DEFAULT '' COMMENT '任务类型',
          `title` varchar(200) NOT NULL DEFAULT '' COMMENT '摘要标题',
          `content` text COMMENT '摘要说明',
          `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '摘要金额',
          `payload` mediumtext COMMENT '任务JSON',
          `status` enum('pending_biz','biz_rejected','pending_finance','finance_rejected','approved') NOT NULL DEFAULT 'pending_biz' COMMENT '审核状态',
          `confirm_terminate_contract` tinyint DEFAULT NULL COMMENT '是否确认终止合同0否1是',
          `biz_audit_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '业务审核人',
          `biz_audit_time` bigint DEFAULT NULL COMMENT '业务审核时间',
          `biz_audit_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '业务审核备注',
          `finance_audit_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '财务审核人',
          `finance_audit_time` bigint DEFAULT NULL COMMENT '财务审核时间',
          `finance_audit_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '财务审核备注',
          `submit_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '提交人',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          KEY `claim_id` (`claim_id`),
          KEY `task_type` (`task_type`),
          KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='售后跟进任务'");
    }

    protected static function upgradeClaimTaskTable()
    {
        $table = Db::name('claim_task')->getTable();
        if (!self::tableExists($table)) {
            return;
        }

        self::addColumn($table, 'payload', "mediumtext COMMENT '任务JSON' AFTER `amount`");
        self::addColumn($table, 'status', "enum('pending_biz','biz_rejected','pending_finance','finance_rejected','approved') NOT NULL DEFAULT 'pending_biz' COMMENT '审核状态' AFTER `payload`");
        self::addColumn($table, 'confirm_terminate_contract', "tinyint DEFAULT NULL COMMENT '是否确认终止合同0否1是' AFTER `status`");
        self::addColumn($table, 'biz_audit_admin_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '业务审核人' AFTER `confirm_terminate_contract`");
        self::addColumn($table, 'biz_audit_time', "bigint DEFAULT NULL COMMENT '业务审核时间' AFTER `biz_audit_admin_id`");
        self::addColumn($table, 'biz_audit_remark', "varchar(500) NOT NULL DEFAULT '' COMMENT '业务审核备注' AFTER `biz_audit_time`");
        self::addColumn($table, 'finance_audit_admin_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '财务审核人' AFTER `biz_audit_remark`");
        self::addColumn($table, 'finance_audit_time', "bigint DEFAULT NULL COMMENT '财务审核时间' AFTER `finance_audit_admin_id`");
        self::addColumn($table, 'finance_audit_remark', "varchar(500) NOT NULL DEFAULT '' COMMENT '财务审核备注' AFTER `finance_audit_time`");

        Db::execute("UPDATE `{$table}` SET `status`='approved' WHERE (`status` IS NULL OR `status`='') AND `id`>0");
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

    protected static function ensureClaimRemarkTable()
    {
        $table = Db::name('claim_remark')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `claim_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售后单ID',
          `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '操作人ID',
          `admin_name` varchar(50) NOT NULL DEFAULT '' COMMENT '操作人',
          `content` varchar(500) NOT NULL DEFAULT '' COMMENT '备注内容',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          PRIMARY KEY (`id`),
          KEY `claim_id` (`claim_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='售后单备注'");
    }

    protected static function tableExists($table)
    {
        $result = Db::query("SHOW TABLES LIKE '{$table}'");
        return !empty($result);
    }
}
