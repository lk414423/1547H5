-- 加盟商子平台登录升级脚本（已安装加盟商模块后执行）
SET NAMES utf8mb4;

-- 管理员表增加加盟商关联字段
ALTER TABLE `fa_admin`
  ADD COLUMN `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联加盟商ID' AFTER `status`;

-- 加盟商表增加管理员关联字段
ALTER TABLE `fa_franchisee`
  ADD COLUMN `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联后台管理员ID' AFTER `status`;

-- 创建加盟商角色组（若已存在请忽略报错或手动调整）
INSERT INTO `fa_auth_group` (`pid`, `name`, `rules`, `createtime`, `updatetime`, `status`)
SELECT 0, '加盟商', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_group` WHERE `name` = '加盟商' LIMIT 1);

-- 注意：新增/编辑加盟商时会自动同步后台账号并更新角色组权限
-- 已有加盟商数据请在后台重新保存一次，以创建对应登录账号
