-- 渠道管理升级（在 sales.sql 执行后运行）
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 管理员表增加渠道关联
ALTER TABLE `fa_admin`
  ADD COLUMN IF NOT EXISTS `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联渠道ID' AFTER `franchisee_id`;

-- 渠道表字段升级（兼容旧表逐步追加）
ALTER TABLE `fa_channel`
  ADD COLUMN IF NOT EXISTS `owner_type` enum('platform','franchisee') NOT NULL DEFAULT 'platform' COMMENT '所属方' AFTER `id`,
  ADD COLUMN IF NOT EXISTS `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID' AFTER `owner_type`,
  ADD COLUMN IF NOT EXISTS `username` varchar(50) NOT NULL DEFAULT '' COMMENT '账号' AFTER `sales_id`,
  ADD COLUMN IF NOT EXISTS `password` varchar(32) NOT NULL DEFAULT '' COMMENT '密码' AFTER `username`,
  ADD COLUMN IF NOT EXISTS `salt` varchar(30) NOT NULL DEFAULT '' COMMENT '密码盐' AFTER `password`,
  ADD COLUMN IF NOT EXISTS `job_no` varchar(50) NOT NULL DEFAULT '' COMMENT '工号' AFTER `name`,
  ADD COLUMN IF NOT EXISTS `commission_rate` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '佣金比例(%)' AFTER `job_no`,
  ADD COLUMN IF NOT EXISTS `address` varchar(255) NOT NULL DEFAULT '' COMMENT '渠道地址' AFTER `commission_rate`,
  ADD COLUMN IF NOT EXISTS `order_count` int unsigned NOT NULL DEFAULT '0' COMMENT '总成交订单' AFTER `address`,
  ADD COLUMN IF NOT EXISTS `sales_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '销售额' AFTER `order_count`,
  ADD COLUMN IF NOT EXISTS `remain_commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '剩余佣金' AFTER `sales_amount`,
  ADD COLUMN IF NOT EXISTS `total_commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '总获得佣金' AFTER `remain_commission`,
  ADD COLUMN IF NOT EXISTS `withdrawn_commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '已提现佣金' AFTER `total_commission`,
  ADD COLUMN IF NOT EXISTS `show_commission` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '佣金模块:0=隐藏,1=展示' AFTER `withdrawn_commission`,
  ADD COLUMN IF NOT EXISTS `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联后台账号' AFTER `show_commission`,
  ADD COLUMN IF NOT EXISTS `logintime` bigint DEFAULT NULL COMMENT '登录时间' AFTER `admin_id`,
  ADD COLUMN IF NOT EXISTS `loginip` varchar(50) DEFAULT NULL COMMENT '登录IP' AFTER `logintime`;

-- MySQL 8.0.12以下不支持 IF NOT EXISTS on ADD COLUMN，若报错请逐条执行或忽略已存在字段

CREATE TABLE IF NOT EXISTS `fa_channel_token` (
  `token` varchar(50) NOT NULL COMMENT 'Token',
  `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
  `client_type` varchar(20) NOT NULL DEFAULT 'h5' COMMENT '客户端:h5/pc',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `expiretime` bigint DEFAULT NULL COMMENT '过期时间',
  PRIMARY KEY (`token`),
  KEY `channel_id` (`channel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道Token表';

CREATE TABLE IF NOT EXISTS `fa_channel_commission_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
  `type` enum('earn','withdraw','deduct','refund') NOT NULL DEFAULT 'earn' COMMENT '类型',
  `money` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '变动金额',
  `before` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动前',
  `after` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动后',
  `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '原因',
  `order_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联订单',
  `withdraw_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联提现',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `channel_id` (`channel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道佣金明细';

CREATE TABLE IF NOT EXISTS `fa_channel_bank_card` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道银行卡';

CREATE TABLE IF NOT EXISTS `fa_channel_withdraw` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道提现申请';

SET FOREIGN_KEY_CHECKS = 1;

-- 账号/工号唯一索引（若已存在请忽略报错）
-- ALTER TABLE `fa_channel` ADD UNIQUE KEY `username` (`username`);
-- ALTER TABLE `fa_channel` ADD UNIQUE KEY `job_no` (`job_no`);
