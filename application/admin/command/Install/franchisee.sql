-- 加盟商管理模块
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for fa_franchisee
-- ----------------------------
CREATE TABLE IF NOT EXISTS `fa_franchisee` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '加盟商名称',
  `username` varchar(50) NOT NULL DEFAULT '' COMMENT '账号',
  `password` varchar(32) NOT NULL DEFAULT '' COMMENT '密码',
  `salt` varchar(30) NOT NULL DEFAULT '' COMMENT '密码盐',
  `contact` varchar(50) NOT NULL DEFAULT '' COMMENT '联系人',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '联系电话',
  `balance` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '账户余额',
  `order_count` int unsigned NOT NULL DEFAULT '0' COMMENT '总成交订单',
  `sales_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '销售额',
  `logintime` bigint DEFAULT NULL COMMENT '登录时间',
  `loginip` varchar(50) DEFAULT NULL COMMENT '登录IP',
  `status` enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态',
  `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联后台管理员ID',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='加盟商表';

-- ----------------------------
-- Table structure for fa_franchisee_balance_log
-- ----------------------------
CREATE TABLE IF NOT EXISTS `fa_franchisee_balance_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID',
  `type` enum('recharge','deduct') NOT NULL DEFAULT 'recharge' COMMENT '变动类型:recharge=充值,deduct=扣减',
  `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '变动金额',
  `before` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动前余额',
  `after` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动后余额',
  `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '变动原因',
  `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '操作人ID',
  `admin_name` varchar(50) NOT NULL DEFAULT '' COMMENT '操作人',
  `createtime` bigint DEFAULT NULL COMMENT '变动时间',
  PRIMARY KEY (`id`),
  KEY `franchisee_id` (`franchisee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='加盟商余额明细';

SET FOREIGN_KEY_CHECKS = 1;
