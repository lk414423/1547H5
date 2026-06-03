<?php

declare(strict_types=1);

namespace app\common\library;

use think\Db;

/**
 * 销售 H5 数据库结构自检
 */
class SalesSchemaService
{
    public static function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        self::ensureSalesTable();
        self::ensureSalesTokenTable();
        self::migrateOrderTable();
        self::ensureOrderTable();
        self::ensureSalesCommissionLogTable();
        self::ensureSalesWithdrawTable();
        self::ensureChannelWithdrawTable();
        self::ensureSalesBankCardTable();
        self::ensureExtendedColumns();
        self::ensureOrderExtendedColumns();
        self::ensureOrderPaymentColumns();
        self::ensureOrderRefundColumns();
        self::ensureOrderSupplementColumns();
        self::ensureOrderRemarkTable();
        self::ensureWithdrawExtendedColumns();
        self::ensureWithdrawStatusColumn();
        self::ensureOrderStatusColumn();
        self::ensureOrderApproveTimeColumn();
        self::ensureProductInsuranceCommissionColumn();
        DateCodeService::ensureSchema();
    }

    protected static function ensureSalesTable()
    {
        if (!self::tableExists(Db::name('sales')->getTable())) {
            return;
        }
        $table = Db::name('sales')->getTable();
        self::addColumn($table, 'owner_type', "enum('platform','franchisee') NOT NULL DEFAULT 'platform' COMMENT '所属方'");
        self::addColumn($table, 'franchisee_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID'");
        self::addColumn($table, 'job_no', "varchar(50) NOT NULL DEFAULT '' COMMENT '工号'");
        self::addColumn($table, 'commission_rate', "decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '佣金比例(%)'");
        self::addColumn($table, 'order_count', "int unsigned NOT NULL DEFAULT '0' COMMENT '总成交订单'");
        self::addColumn($table, 'sales_amount', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '销售额'");
        self::addColumn($table, 'remain_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '剩余佣金'");
        self::addColumn($table, 'total_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '总获得佣金'");
        self::addColumn($table, 'withdrawn_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '已提现佣金'");
        self::addColumn($table, 'frozen_commission', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '冻结佣金'");
        self::addColumn($table, 'logintime', "bigint DEFAULT NULL COMMENT '登录时间'");
        self::addColumn($table, 'loginip', "varchar(50) DEFAULT NULL COMMENT '登录IP'");
        self::addColumn($table, 'status', "enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态'");
    }

    protected static function ensureSalesTokenTable()
    {
        $table = Db::name('sales_token')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `token` varchar(50) NOT NULL COMMENT 'Token',
          `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `expiretime` bigint DEFAULT NULL COMMENT '过期时间',
          PRIMARY KEY (`token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售Token表'");
    }

    /**
     * 旧表 fa_sales_order 迁移为 fa_order
     */
    protected static function migrateOrderTable()
    {
        $oldTable = Db::name('sales_order')->getTable();
        $newTable = Db::name('order')->getTable();
        if (self::tableExists($oldTable) && !self::tableExists($newTable)) {
            Db::execute("RENAME TABLE `{$oldTable}` TO `{$newTable}`");
        }
    }

    protected static function ensureOrderTable()
    {
        $table = Db::name('order')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `order_sn` varchar(32) NOT NULL DEFAULT '' COMMENT '订单号',
          `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
          `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
          `product_id` int unsigned NOT NULL DEFAULT '0' COMMENT '产品ID',
          `amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '订单金额',
          `commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '佣金金额',
          `status` enum('pending','approved','payment_confirmed','rejected','refunded') NOT NULL DEFAULT 'pending' COMMENT '状态',
          `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
          `paytime` bigint DEFAULT NULL COMMENT '支付时间',
          `completetime` bigint DEFAULT NULL COMMENT '完成时间',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          UNIQUE KEY `order_sn` (`order_sn`),
          KEY `sales_id` (`sales_id`),
          KEY `channel_id` (`channel_id`),
          KEY `product_id` (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表'");
    }

    protected static function ensureSalesCommissionLogTable()
    {
        $table = Db::name('sales_commission_log')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
          `product_id` int unsigned NOT NULL DEFAULT '0' COMMENT '产品ID',
          `type` enum('earn','withdraw','deduct','refund') NOT NULL DEFAULT 'earn' COMMENT '类型',
          `money` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '变动金额',
          `before` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动前',
          `after` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动后',
          `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '原因',
          `order_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联订单',
          `withdraw_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联提现',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          PRIMARY KEY (`id`),
          KEY `sales_id` (`sales_id`),
          KEY `product_id` (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售佣金明细'");
    }

    protected static function ensureExtendedColumns()
    {
        $orderTable = Db::name('order')->getTable();
        if (self::tableExists($orderTable)) {
            self::addColumn($orderTable, 'product_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '产品ID' AFTER `channel_id`");
        }

        $logTable = Db::name('sales_commission_log')->getTable();
        if (self::tableExists($logTable)) {
            self::addColumn($logTable, 'product_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '产品ID' AFTER `sales_id`");
        }
    }

    /**
     * 订单扩展字段（创建订单表单）
     */
    protected static function ensureOrderExtendedColumns()
    {
        $table = Db::name('order')->getTable();
        if (!self::tableExists($table)) {
            return;
        }
        $columns = [
            'owner_name'           => "varchar(50) NOT NULL DEFAULT '' COMMENT '车主姓名'",
            'id_number'            => "varchar(30) NOT NULL DEFAULT '' COMMENT '证件号码'",
            'phone'                => "varchar(20) NOT NULL DEFAULT '' COMMENT '联系电话'",
            'plate_no'             => "varchar(20) NOT NULL DEFAULT '' COMMENT '车牌号'",
            'vehicle_brand'        => "varchar(50) NOT NULL DEFAULT '' COMMENT '车辆品牌'",
            'vehicle_model'        => "varchar(50) NOT NULL DEFAULT '' COMMENT '车辆型号'",
            'usage_type'           => "enum('commercial','non_commercial') NOT NULL DEFAULT 'commercial' COMMENT '使用性质'",
            'vin'                  => "varchar(30) NOT NULL DEFAULT '' COMMENT '车架号'",
            'engine_no'            => "varchar(30) NOT NULL DEFAULT '' COMMENT '发动机号'",
            'register_date'        => "date DEFAULT NULL COMMENT '注册日期'",
            'invoice_amount'       => "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '购车发票金额'",
            'tax_amount'           => "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '购置税金额'",
            'channel_address'      => "varchar(255) NOT NULL DEFAULT '' COMMENT '渠道地址'",
            'insurance_company_id' => "int unsigned NOT NULL DEFAULT '0' COMMENT '保险公司ID'",
            'need_invoice'         => "tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否开票:0否1是'",
            'service_fee'          => "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '合同服务费用'",
            'contract_start_time'  => "bigint DEFAULT NULL COMMENT '合同生效时间'",
            'contract_term'        => "tinyint unsigned NOT NULL DEFAULT '1' COMMENT '合同期限(年)'",
            'images'               => "text COMMENT '影像资料'",
        ];
        foreach ($columns as $column => $definition) {
            self::addColumn($table, $column, $definition);
        }
    }

    /**
     * 财务确认收款字段
     */
    protected static function ensureOrderPaymentColumns()
    {
        $table = Db::name('order')->getTable();
        if (!self::tableExists($table)) {
            return;
        }
        self::addColumn($table, 'payment_platform', "varchar(50) NOT NULL DEFAULT '' COMMENT '收款平台' AFTER `remark`");
        self::addColumn($table, 'payment_arrival_date', "date DEFAULT NULL COMMENT '到账日期' AFTER `payment_platform`");
        self::addColumn($table, 'payment_confirm_time', "bigint DEFAULT NULL COMMENT '财务确认时间' AFTER `payment_arrival_date`");
    }

    /**
     * 财务退单字段
     */
    protected static function ensureOrderRefundColumns()
    {
        $table = Db::name('order')->getTable();
        if (!self::tableExists($table)) {
            return;
        }
        self::addColumn($table, 'refund_amount', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '退单金额' AFTER `payment_confirm_time`");
        self::addColumn($table, 'refund_time', "bigint DEFAULT NULL COMMENT '退单时间' AFTER `refund_amount`");
        self::addColumn($table, 'refund_admin_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '退单操作人' AFTER `refund_time`");
        self::addColumn($table, 'contract_voided', "tinyint unsigned NOT NULL DEFAULT '0' COMMENT '合同是否作废:0否1是' AFTER `refund_admin_id`");
        // 历史误用字段，保留兼容
        self::addColumn($table, 'refund_insurance_company_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '已废弃' AFTER `contract_voided`");
        self::addColumn($table, 'refund_purchase_amount', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '已废弃' AFTER `refund_insurance_company_id`");
        self::addColumn($table, 'refund_images', "text COMMENT '已废弃' AFTER `refund_purchase_amount`");
    }

    /**
     * 财务补充保险资料字段（独立于退单）
     */
    protected static function ensureOrderSupplementColumns()
    {
        $table = Db::name('order')->getTable();
        if (!self::tableExists($table)) {
            return;
        }
        self::addColumn($table, 'supplement_insurance_company_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '补充保险公司ID' AFTER `contract_voided`");
        self::addColumn($table, 'supplement_purchase_amount', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '补充保险购买金额' AFTER `supplement_insurance_company_id`");
        self::addColumn($table, 'supplement_insurance_images', "text COMMENT '补充保险影像资料' AFTER `supplement_purchase_amount`");
        self::addColumn($table, 'supplement_time', "bigint DEFAULT NULL COMMENT '补充资料时间' AFTER `supplement_insurance_images`");
        self::addColumn($table, 'supplement_admin_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '补充资料操作人' AFTER `supplement_time`");

        if (self::columnExists($table, 'refund_insurance_company_id')) {
            Db::execute("UPDATE `{$table}` SET
                `supplement_insurance_company_id` = `refund_insurance_company_id`,
                `supplement_purchase_amount` = `refund_purchase_amount`,
                `supplement_insurance_images` = `refund_images`,
                `supplement_time` = `refund_time`,
                `supplement_admin_id` = `refund_admin_id`
                WHERE `refund_insurance_company_id` > 0 AND `supplement_insurance_company_id` = 0");
        }
    }

    protected static function ensureSalesBankCardTable()
    {
        $table = Db::name('sales_bank_card')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
          `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '姓名',
          `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '开户行',
          `branch_name` varchar(100) NOT NULL DEFAULT '' COMMENT '支行',
          `card_no` varchar(30) NOT NULL DEFAULT '' COMMENT '银行卡号',
          `is_default` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否默认:0否1是',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          KEY `sales_id` (`sales_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售银行卡'");
    }

    protected static function ensureSalesWithdrawTable()
    {
        $table = Db::name('sales_withdraw')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
          `bank_card_id` int unsigned NOT NULL DEFAULT '0' COMMENT '银行卡ID',
          `amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '提现金额',
          `fee` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '手续费',
          `actual_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '到账金额',
          `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '收款姓名',
          `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '开户行',
          `branch_name` varchar(100) NOT NULL DEFAULT '' COMMENT '支行',
          `card_no` varchar(30) NOT NULL DEFAULT '' COMMENT '银行卡号',
          `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending' COMMENT '状态',
          `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '申请备注',
          `admin_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
          `createtime` bigint DEFAULT NULL COMMENT '申请时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          KEY `sales_id` (`sales_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售提现申请'");
    }

    protected static function ensureChannelWithdrawTable()
    {
        $table = Db::name('channel_withdraw')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
          `bank_card_id` int unsigned NOT NULL DEFAULT '0' COMMENT '银行卡ID',
          `amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '提现金额',
          `fee` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '手续费',
          `actual_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '到账金额',
          `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '收款姓名',
          `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '开户行',
          `branch_name` varchar(100) NOT NULL DEFAULT '' COMMENT '支行',
          `card_no` varchar(30) NOT NULL DEFAULT '' COMMENT '银行卡号',
          `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending' COMMENT '状态',
          `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '申请备注',
          `admin_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
          `createtime` bigint DEFAULT NULL COMMENT '申请时间',
          `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
          PRIMARY KEY (`id`),
          KEY `channel_id` (`channel_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道提现申请'");
    }

    /**
     * 订单备注表
     */
    protected static function ensureOrderRemarkTable()
    {
        $table = Db::name('order_remark')->getTable();
        if (self::tableExists($table)) {
            return;
        }
        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `order_id` int unsigned NOT NULL DEFAULT '0' COMMENT '订单ID',
          `operator_type` enum('admin','sales','channel') NOT NULL DEFAULT 'admin' COMMENT '备注人类型',
          `operator_id` int unsigned NOT NULL DEFAULT '0' COMMENT '备注人ID',
          `operator_name` varchar(50) NOT NULL DEFAULT '' COMMENT '备注人姓名',
          `content` text NOT NULL COMMENT '备注内容',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          PRIMARY KEY (`id`),
          KEY `order_id` (`order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单备注'");
    }

    /**
     * 提现扩展字段（销售/渠道结构一致）
     */
    protected static function ensureWithdrawExtendedColumns()
    {
        self::syncWithdrawTableColumns(Db::name('sales_withdraw')->getTable(), 'sales_id');
        self::syncWithdrawTableColumns(Db::name('channel_withdraw')->getTable(), 'channel_id');
    }

    protected static function syncWithdrawTableColumns($table, $ownerColumn)
    {
        if (!self::tableExists($table)) {
            return;
        }
        self::addColumn($table, 'bank_card_id', "int unsigned NOT NULL DEFAULT '0' COMMENT '银行卡ID' AFTER `{$ownerColumn}`");
        self::addColumn($table, 'fee', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '手续费' AFTER `amount`");
        self::addColumn($table, 'actual_amount', "decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '到账金额' AFTER `fee`");
        self::addColumn($table, 'real_name', "varchar(50) NOT NULL DEFAULT '' COMMENT '收款姓名' AFTER `actual_amount`");
        self::addColumn($table, 'bank_name', "varchar(100) NOT NULL DEFAULT '' COMMENT '开户行' AFTER `real_name`");
        self::addColumn($table, 'branch_name', "varchar(100) NOT NULL DEFAULT '' COMMENT '支行' AFTER `bank_name`");
        self::addColumn($table, 'card_no', "varchar(30) NOT NULL DEFAULT '' COMMENT '银行卡号' AFTER `branch_name`");
    }

    /**
     * 提现状态仅保留：待审核、已通过、已拒绝
     */
    protected static function ensureWithdrawStatusColumn()
    {
        self::normalizeWithdrawStatus(Db::name('sales_withdraw')->getTable(), Db::name('sales_commission_log')->getTable());
        self::normalizeWithdrawStatus(Db::name('channel_withdraw')->getTable(), Db::name('channel_commission_log')->getTable());
    }

    protected static function normalizeWithdrawStatus($table, $logTable)
    {
        if (!self::tableExists($table)) {
            return;
        }

        $withdrawName = self::tableNameFromFull($table);
        $logName = self::tableNameFromFull($logTable);

        Db::name($withdrawName)->where('status', 'paid')->update(['status' => 'approved']);

        if (self::tableExists($logTable)) {
            $approvedList = Db::name($withdrawName)->where('status', 'approved')->field('id')->select();
            foreach ($approvedList as $row) {
                $hasLog = Db::name($logName)
                    ->where('withdraw_id', $row['id'])
                    ->where('type', 'withdraw')
                    ->count();
                if (!$hasLog) {
                    Db::name($withdrawName)->where('id', $row['id'])->update(['status' => 'pending']);
                }
            }
        }

        $column = Db::query("SHOW COLUMNS FROM `{$table}` LIKE 'status'");
        if (empty($column)) {
            return;
        }
        $type = (string)($column[0]['Type'] ?? '');
        if (strpos($type, "'paid'") !== false) {
            Db::execute("ALTER TABLE `{$table}` MODIFY COLUMN `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending' COMMENT '状态'");
        }
    }

    /**
     * 订单状态：待审核、已通过、财务确认收款、未通过、已退单
     */
    protected static function ensureOrderStatusColumn()
    {
        $table = Db::name('order')->getTable();
        if (!self::tableExists($table)) {
            return;
        }

        $orderName = self::tableNameFromFull($table);
        $column = Db::query("SHOW COLUMNS FROM `{$table}` LIKE 'status'");
        if (empty($column)) {
            return;
        }
        $type = (string)($column[0]['Type'] ?? '');

        if (strpos($type, "'paid'") !== false
            || strpos($type, "'completed'") !== false
            || strpos($type, "'cancelled'") !== false) {
            Db::execute("ALTER TABLE `{$table}` MODIFY COLUMN `status` enum('pending','paid','completed','cancelled','approved','rejected','refunded') NOT NULL DEFAULT 'pending' COMMENT '状态'");

            Db::name($orderName)->where('status', 'paid')->update(['status' => 'approved']);
            Db::name($orderName)->where('status', 'completed')->update(['status' => 'approved']);
            Db::name($orderName)->where('status', 'cancelled')->update(['status' => 'refunded']);

            $type = "enum('pending','approved','rejected','refunded')";
        }

        if (strpos($type, "'payment_confirmed'") === false) {
            Db::execute("ALTER TABLE `{$table}` MODIFY COLUMN `status` enum('pending','approved','payment_confirmed','rejected','refunded') NOT NULL DEFAULT 'pending' COMMENT '状态'");
        }
    }

    protected static function ensureOrderApproveTimeColumn()
    {
        $table = Db::name('order')->getTable();
        if (!self::tableExists($table)) {
            return;
        }
        self::addColumn($table, 'approve_time', "bigint DEFAULT NULL COMMENT '审核通过时间' AFTER `payment_confirm_time`");

        if (self::columnExists($table, 'approve_time')) {
            Db::execute("UPDATE `{$table}` SET `approve_time` = `payment_confirm_time`
                WHERE `approve_time` IS NULL AND `status` = 'payment_confirmed' AND `payment_confirm_time` > 0");
            Db::execute("UPDATE `{$table}` SET `approve_time` = `updatetime`
                WHERE `approve_time` IS NULL AND `status` = 'approved' AND `updatetime` > 0");
        }
    }

    protected static function ensureProductInsuranceCommissionColumn()
    {
        $table = Db::name('product')->getTable();
        if (!self::tableExists($table)) {
            return;
        }
        self::addColumn(
            $table,
            'insurance_commission_rate',
            "decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '保险佣金比例(%)' AFTER `insurance_company_id`"
        );
    }

    protected static function tableNameFromFull($fullTable)
    {
        $prefix = (string)Db::getConfig('prefix');
        if ($prefix !== '' && strpos($fullTable, $prefix) === 0) {
            return substr($fullTable, strlen($prefix));
        }
        return $fullTable;
    }

    protected static function tableExists($table)
    {
        $result = Db::query("SHOW TABLES LIKE '{$table}'");
        return !empty($result);
    }

    protected static function columnExists($table, $column)
    {
        $columns = Db::query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        return !empty($columns);
    }

    protected static function addColumn($table, $column, $definition)
    {
        if (!self::columnExists($table, $column)) {
            Db::execute("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }
}
