-- 销售管理模块
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `fa_sales` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `owner_type` enum('platform','franchisee') NOT NULL DEFAULT 'platform' COMMENT '所属方:platform=平台,franchisee=加盟商',
  `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID',
  `username` varchar(50) NOT NULL DEFAULT '' COMMENT '账号',
  `password` varchar(32) NOT NULL DEFAULT '' COMMENT '密码',
  `salt` varchar(30) NOT NULL DEFAULT '' COMMENT '密码盐',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '姓名',
  `job_no` varchar(50) NOT NULL DEFAULT '' COMMENT '工号',
  `commission_rate` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '佣金比例(%)',
  `order_count` int unsigned NOT NULL DEFAULT '0' COMMENT '总成交订单',
  `sales_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '销售额',
  `remain_commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '剩余佣金',
  `total_commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '总获得佣金',
  `withdrawn_commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '已提现佣金',
  `logintime` bigint DEFAULT NULL COMMENT '登录时间',
  `loginip` varchar(50) DEFAULT NULL COMMENT '登录IP',
  `status` enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态:normal=启用,hidden=禁用',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `job_no` (`job_no`),
  KEY `franchisee_id` (`franchisee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售表';

CREATE TABLE IF NOT EXISTS `fa_channel` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '渠道名称',
  `contact` varchar(50) NOT NULL DEFAULT '' COMMENT '联系人',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '联系电话',
  `status` enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `sales_id` (`sales_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='渠道表';

CREATE TABLE IF NOT EXISTS `fa_sales_token` (
  `token` varchar(50) NOT NULL COMMENT 'Token',
  `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `expiretime` bigint DEFAULT NULL COMMENT '过期时间',
  PRIMARY KEY (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售Token表';

SET FOREIGN_KEY_CHECKS = 1;
