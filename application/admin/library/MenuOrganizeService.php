<?php

declare(strict_types=1);

namespace app\admin\library;

use think\Db;

/**
 * 后台菜单整理与中文化
 */
class MenuOrganizeService
{
    /** @var array<string, string> */
    protected static $titleMap = [
        'Dashboard'           => '控制台',
        'General'             => '常规管理',
        'Category'            => '分类管理',
        'Addon'               => '插件管理',
        'Auth'                => '权限管理',
        'Config'              => '系统配置',
        'Attachment'          => '附件管理',
        'Profile'             => '个人资料',
        'Admin'               => '管理员管理',
        'Admin log'           => '管理员日志',
        'Group'               => '角色组',
        'Rule'                => '菜单规则',
        'User'                => '会员管理',
        'User group'          => '会员分组',
        'User rule'           => '会员规则',
        'View'                => '查看',
        'Add'                 => '添加',
        'Edit'                => '编辑',
        'Delete'              => '删除',
        'Del'                 => '删除',
        'Multi'               => '批量操作',
        'Detail'              => '详情',
        'Select attachment'   => '选择附件',
        'Update profile'      => '更新资料',
        'Local addon'         => '本地插件',
        'Update state'        => '更新状态',
        'Setting'             => '设置',
        'Refresh'             => '刷新',
        'franchisee'          => '加盟商管理',
        'repair'              => '维修厂管理',
        'auction'             => '拍卖公司管理',
        'insurance'           => '保险公司管理',
        'sales'               => '销售管理',
        'contract'            => '合同管理',
        'product'             => '产品管理',
        '渠道明细（销售旗下渠道）' => '销售旗下渠道',
    ];

    /** @var array<string, array<string, mixed>> */
    protected static $menuMeta = [
        'dashboard'              => ['title' => '控制台', 'icon' => 'fa fa-dashboard', 'weigh' => 200, 'pid' => 0],
        'business'               => ['title' => '业务管理', 'icon' => 'fa fa-briefcase', 'weigh' => 180, 'pid' => 0],
        'franchisee'             => ['title' => '加盟商管理', 'icon' => 'fa fa-building-o', 'weigh' => 170, 'pid' => 'business'],
        'franchisee/franchisee'  => ['title' => '加盟商列表', 'icon' => 'fa fa-building', 'weigh' => 10, 'pid' => 'franchisee'],
        'franchisee/balance_log' => ['title' => '余额明细', 'icon' => 'fa fa-list-alt', 'weigh' => 9, 'pid' => 'franchisee'],
        'repair'                 => ['title' => '维修厂管理', 'icon' => 'fa fa-wrench', 'weigh' => 160, 'pid' => 'business'],
        'repair/shop'            => ['title' => '维修厂列表', 'icon' => 'fa fa-wrench', 'weigh' => 10, 'pid' => 'repair'],
        'auction'                => ['title' => '拍卖公司管理', 'icon' => 'fa fa-gavel', 'weigh' => 150, 'pid' => 'business'],
        'auction/company'        => ['title' => '拍卖公司列表', 'icon' => 'fa fa-gavel', 'weigh' => 10, 'pid' => 'auction'],
        'insurance'              => ['title' => '保险公司管理', 'icon' => 'fa fa-shield', 'weigh' => 140, 'pid' => 'business'],
        'insurance/company'      => ['title' => '保险公司列表', 'icon' => 'fa fa-shield', 'weigh' => 10, 'pid' => 'insurance'],
        'sales'                  => ['title' => '销售管理', 'icon' => 'fa fa-line-chart', 'weigh' => 130, 'pid' => 'business'],
        'sales/sales'            => ['title' => '销售账号', 'icon' => 'fa fa-user-md', 'weigh' => 30, 'pid' => 'sales'],
        'sales/channel'          => ['title' => '销售旗下渠道', 'icon' => 'fa fa-sitemap', 'weigh' => 20, 'pid' => 'sales'],
        'sales/order'            => ['title' => '订单列表', 'icon' => 'fa fa-file-text-o', 'weigh' => 15, 'pid' => 'sales'],
        'sales/order/index'      => ['title' => '查看', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/detail'     => ['title' => '详情', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/remarks'         => ['title' => '备注', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/confirmPayment'  => ['title' => '确认收款', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/approve'         => ['title' => '审核通过', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/reject'          => ['title' => '审核驳回', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/refund'              => ['title' => '退单', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/order/supplementInsurance' => ['title' => '补充保险资料', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/order'],
        'sales/withdraw'         => ['title' => '提现记录', 'icon' => 'fa fa-credit-card', 'weigh' => 10, 'pid' => 'sales'],
        'sales/commissionfee'    => ['title' => '佣金与费用管理', 'icon' => 'fa fa-money', 'weigh' => 12, 'pid' => 'sales'],
        'sales/commissionfee/index' => ['title' => '查看', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'sales/commissionfee'],
        'channel'                => ['title' => '渠道管理', 'icon' => 'fa fa-share-alt', 'weigh' => 120, 'pid' => 'business'],
        'channel/channel'        => ['title' => '渠道账号', 'icon' => 'fa fa-share-alt', 'weigh' => 10, 'pid' => 'channel'],
        'contract'               => ['title' => '合同管理', 'icon' => 'fa fa-file-text-o', 'weigh' => 110, 'pid' => 'business'],
        'contract/contract'      => ['title' => '合同列表', 'icon' => 'fa fa-file-text-o', 'weigh' => 10, 'pid' => 'contract'],
        'product'                => ['title' => '产品管理', 'icon' => 'fa fa-cube', 'weigh' => 100, 'pid' => 'business'],
        'product/product'        => ['title' => '产品列表', 'icon' => 'fa fa-cube', 'weigh' => 10, 'pid' => 'product'],
        'claim'                  => ['title' => '售后管理', 'icon' => 'fa fa-ambulance', 'weigh' => 125, 'pid' => 'business'],
        'claim/claim'            => ['title' => '售后单', 'icon' => 'fa fa-ambulance', 'weigh' => 10, 'pid' => 'claim'],
        'claim/claim/index'      => ['title' => '查看', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/add'        => ['title' => '创建售后单', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/detail'     => ['title' => '详情', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/viewall'    => ['title' => '查看全部', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/handle'     => ['title' => '跟进处理', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/submitTask' => ['title' => '提交任务', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/addRemark'  => ['title' => '添加备注', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/audit'      => ['title' => '任务审核', 'icon' => 'fa fa-check-square-o', 'weigh' => 5, 'pid' => 'claim/claim'],
        'claim/claim/bizAudit'   => ['title' => '业务审核', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/financeAudit' => ['title' => '财务审核', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/bizApprove' => ['title' => '业务审核通过', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/bizReject'  => ['title' => '业务审核驳回', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/financeApprove' => ['title' => '财务审核通过', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/financeReject'  => ['title' => '财务审核驳回', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/preSubmitCheck' => ['title' => '提交前检查', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/remarks'    => ['title' => '备注', 'icon' => 'fa fa-commenting-o', 'weigh' => 0, 'pid' => 'claim/claim'],
        'claim/claim/profit'     => ['title' => '盈利分析', 'icon' => 'fa fa-line-chart', 'weigh' => 0, 'pid' => 'claim/claim'],
        'auth'                   => ['title' => '权限管理', 'icon' => 'fa fa-group', 'weigh' => 90, 'pid' => 0],
        'auth/admin'             => ['title' => '管理员', 'icon' => 'fa fa-user', 'weigh' => 40, 'pid' => 'auth'],
        'auth/adminlog'          => ['title' => '操作日志', 'icon' => 'fa fa-list-alt', 'weigh' => 30, 'pid' => 'auth'],
        'auth/group'             => ['title' => '角色组', 'icon' => 'fa fa-users', 'weigh' => 20, 'pid' => 'auth'],
        'auth/rule'              => ['title' => '菜单规则', 'icon' => 'fa fa-bars', 'weigh' => 10, 'pid' => 'auth'],
        'general'                => ['title' => '常规管理', 'icon' => 'fa fa-cogs', 'weigh' => 80, 'pid' => 0],
        'general/config'         => ['title' => '系统配置', 'icon' => 'fa fa-cog', 'weigh' => 30, 'pid' => 'general'],
        'general/attachment'     => ['title' => '附件管理', 'icon' => 'fa fa-file-image-o', 'weigh' => 20, 'pid' => 'general'],
        'general/profile'        => ['title' => '个人资料', 'icon' => 'fa fa-user', 'weigh' => 10, 'pid' => 'general'],
        'addon'                  => ['title' => '插件管理', 'icon' => 'fa fa-rocket', 'weigh' => 20, 'pid' => 0],
        'user'                   => ['title' => '会员管理', 'icon' => 'fa fa-user-circle', 'weigh' => 10, 'pid' => 0],
        'user/user'              => ['title' => '会员列表', 'icon' => 'fa fa-user', 'weigh' => 30, 'pid' => 'user'],
        'user/group'             => ['title' => '会员分组', 'icon' => 'fa fa-users', 'weigh' => 20, 'pid' => 'user'],
        'user/rule'              => ['title' => '会员规则', 'icon' => 'fa fa-circle-o', 'weigh' => 10, 'pid' => 'user'],
        'date'                   => ['title' => '日期编号', 'icon' => 'fa fa-calendar-check-o', 'weigh' => 70, 'pid' => 'business'],
        'date/code'              => ['title' => '编号列表', 'icon' => 'fa fa-hashtag', 'weigh' => 10, 'pid' => 'date'],
        'date/code/index'        => ['title' => '查看', 'icon' => 'fa fa-circle-o', 'weigh' => 0, 'pid' => 'date/code'],
    ];

    /** @var array<int, string> 需移除的冗余/废弃权限节点 */
    protected static $readOnlyRemoveRules = [
        'date/code/add',
        'date/code/edit',
        'date/code/del',
        'date/code/multi',
        'sales/order/add',
        'sales/order/edit',
        'sales/order/del',
        'sales/order/multi',
        'sales/withdraw/paid',
        'claim/claim/edit',
        'claim/claim/del',
        'claim/claim/multi',
    ];

    public static function run()
    {
        Db::startTrans();
        try {
            self::ensureBusinessMenu();
            self::ensureDateCodeMenu();
            self::ensureOrderMenu();
            self::ensureCommissionFeeMenu();
            self::ensureClaimMenu();
            self::applyMenuMeta();
            self::removeReadOnlyRules();
            self::translateCommonTitles();
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    protected static function ensureBusinessMenu()
    {
        if (Db::name('auth_rule')->where('name', 'business')->find()) {
            return;
        }
        Db::name('auth_rule')->insert([
            'type'       => 'file',
            'pid'        => 0,
            'name'       => 'business',
            'title'      => '业务管理',
            'icon'       => 'fa fa-briefcase',
            'condition'  => '',
            'remark'     => '业务模块汇总',
            'ismenu'     => 1,
            'menutype'   => null,
            'extend'     => '',
            'py'         => 'ywgl',
            'pinyin'     => 'yewuguanli',
            'createtime' => time(),
            'updatetime' => time(),
            'weigh'      => 180,
            'status'     => 'normal',
        ]);
    }

    /**
     * 确保日期编号菜单存在
     */
    protected static function ensureDateCodeMenu()
    {
        $businessId = (int)Db::name('auth_rule')->where('name', 'business')->value('id');
        $dateId = (int)Db::name('auth_rule')->where('name', 'date')->value('id');
        if (!$dateId) {
            $dateId = (int)Db::name('auth_rule')->insertGetId([
                'type'       => 'file',
                'pid'        => $businessId,
                'name'       => 'date',
                'title'      => '日期编号',
                'icon'       => 'fa fa-calendar-check-o',
                'condition'  => '',
                'remark'     => '每日8位随机编号',
                'ismenu'     => 1,
                'menutype'   => null,
                'extend'     => '',
                'py'         => 'rqbh',
                'pinyin'     => 'riqibianhao',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 70,
                'status'     => 'normal',
            ]);
        }

        $codeId = (int)Db::name('auth_rule')->where('name', 'date/code')->value('id');
        if (!$codeId) {
            $codeId = (int)Db::name('auth_rule')->insertGetId([
                'type'       => 'file',
                'pid'        => $dateId,
                'name'       => 'date/code',
                'title'      => '编号列表',
                'icon'       => 'fa fa-hashtag',
                'condition'  => '',
                'remark'     => '',
                'ismenu'     => 1,
                'menutype'   => null,
                'extend'     => '',
                'py'         => 'bhlb',
                'pinyin'     => 'bianhaoliebiao',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 10,
                'status'     => 'normal',
            ]);
        }

        if (!Db::name('auth_rule')->where('name', 'date/code/index')->find()) {
            Db::name('auth_rule')->insert([
                'type'       => 'file',
                'pid'        => $codeId,
                'name'       => 'date/code/index',
                'title'      => '查看',
                'icon'       => 'fa fa-circle-o',
                'condition'  => '',
                'remark'     => '',
                'ismenu'     => 0,
                'menutype'   => null,
                'extend'     => '',
                'py'         => '',
                'pinyin'     => '',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 0,
                'status'     => 'normal',
            ]);
        }
    }

    /**
     * 确保销售订单菜单存在
     */
    protected static function ensureOrderMenu()
    {
        $salesId = (int)Db::name('auth_rule')->where('name', 'sales')->value('id');
        if (!$salesId) {
            return;
        }

        $orderId = (int)Db::name('auth_rule')->where('name', 'sales/order')->value('id');
        if (!$orderId) {
            $orderId = (int)Db::name('auth_rule')->insertGetId([
                'type'       => 'file',
                'pid'        => $salesId,
                'name'       => 'sales/order',
                'title'      => '订单列表',
                'icon'       => 'fa fa-file-text-o',
                'condition'  => '',
                'remark'     => '销售/渠道订单',
                'ismenu'     => 1,
                'menutype'   => null,
                'extend'     => '',
                'py'         => 'ddlb',
                'pinyin'     => 'dingdanliebiao',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 15,
                'status'     => 'normal',
            ]);
        }

        $rules = [
            'sales/order/index'          => '查看',
            'sales/order/detail'         => '详情',
            'sales/order/remarks'        => '备注',
            'sales/order/confirmPayment' => '确认收款',
            'sales/order/approve'           => '审核通过',
            'sales/order/reject'            => '审核驳回',
            'sales/order/refund'              => '退单',
            'sales/order/supplementInsurance' => '补充保险资料',
        ];
        foreach ($rules as $name => $title) {
            if (Db::name('auth_rule')->where('name', $name)->find()) {
                continue;
            }
            Db::name('auth_rule')->insert([
                'type'       => 'file',
                'pid'        => $orderId,
                'name'       => $name,
                'title'      => $title,
                'icon'       => 'fa fa-circle-o',
                'condition'  => '',
                'remark'     => '',
                'ismenu'     => 0,
                'menutype'   => null,
                'extend'     => '',
                'py'         => '',
                'pinyin'     => '',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 0,
                'status'     => 'normal',
            ]);
        }
    }

    protected static function ensureCommissionFeeMenu()
    {
        $salesId = (int)Db::name('auth_rule')->where('name', 'sales')->value('id');
        if (!$salesId) {
            return;
        }

        $menuId = (int)Db::name('auth_rule')->where('name', 'sales/commissionfee')->value('id');
        if (!$menuId) {
            $menuId = (int)Db::name('auth_rule')->insertGetId([
                'type'       => 'file',
                'pid'        => $salesId,
                'name'       => 'sales/commissionfee',
                'title'      => '佣金与费用管理',
                'icon'       => 'fa fa-money',
                'condition'  => '',
                'remark'     => '订单合同服务费与销售/渠道佣金汇总',
                'ismenu'     => 1,
                'menutype'   => null,
                'extend'     => '',
                'py'         => 'yjyfygl',
                'pinyin'     => 'yongjinyufeiyongguanli',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 12,
                'status'     => 'normal',
            ]);
        }

        $rules = [
            'sales/commissionfee/index' => '查看',
        ];
        foreach ($rules as $name => $title) {
            if (Db::name('auth_rule')->where('name', $name)->find()) {
                continue;
            }
            Db::name('auth_rule')->insert([
                'type'       => 'file',
                'pid'        => $menuId,
                'name'       => $name,
                'title'      => $title,
                'icon'       => 'fa fa-circle-o',
                'condition'  => '',
                'remark'     => '',
                'ismenu'     => 0,
                'menutype'   => null,
                'extend'     => '',
                'py'         => '',
                'pinyin'     => '',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 0,
                'status'     => 'normal',
            ]);
        }
    }

    /**
     * 确保事故理赔菜单存在
     */
    protected static function ensureClaimMenu()
    {
        $businessId = (int)Db::name('auth_rule')->where('name', 'business')->value('id');
        if (!$businessId) {
            return;
        }

        $claimGroupId = (int)Db::name('auth_rule')->where('name', 'claim')->value('id');
        if (!$claimGroupId) {
            $claimGroupId = (int)Db::name('auth_rule')->insertGetId([
                'type'       => 'file',
                'pid'        => $businessId,
                'name'       => 'claim',
                'title'      => '售后管理',
                'icon'       => 'fa fa-ambulance',
                'condition'  => '',
                'remark'     => '售后单管理',
                'ismenu'     => 1,
                'menutype'   => null,
                'extend'     => '',
                'py'         => 'sglp',
                'pinyin'     => 'shigulipei',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 125,
                'status'     => 'normal',
            ]);
        }

        $claimId = (int)Db::name('auth_rule')->where('name', 'claim/claim')->value('id');
        if (!$claimId) {
            $claimId = (int)Db::name('auth_rule')->insertGetId([
                'type'       => 'file',
                'pid'        => $claimGroupId,
                'name'       => 'claim/claim',
                'title'      => '售后单',
                'icon'       => 'fa fa-ambulance',
                'condition'  => '',
                'remark'     => '售后单列表与跟进',
                'ismenu'     => 1,
                'menutype'   => null,
                'extend'     => '',
                'py'         => 'lpaj',
                'pinyin'     => 'lipeianjian',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 10,
                'status'     => 'normal',
            ]);
        }

        $rules = [
            'claim/claim/index'   => '查看',
            'claim/claim/add'     => '创建售后单',
            'claim/claim/detail'  => '详情',
            'claim/claim/viewall' => '查看全部',
            'claim/claim/handle'  => '跟进处理',
            'claim/claim/submitTask' => '提交任务',
            'claim/claim/addRemark'  => '添加备注',
            'claim/claim/audit'      => '任务审核',
            'claim/claim/bizAudit'   => '业务审核',
            'claim/claim/financeAudit' => '财务审核',
            'claim/claim/bizApprove' => '业务审核通过',
            'claim/claim/bizReject'  => '业务审核驳回',
            'claim/claim/financeApprove' => '财务审核通过',
            'claim/claim/financeReject'  => '财务审核驳回',
            'claim/claim/preSubmitCheck' => '提交前检查',
            'claim/claim/remarks'    => '备注',
            'claim/claim/profit'     => '盈利分析',
        ];
        foreach ($rules as $name => $title) {
            if (Db::name('auth_rule')->where('name', $name)->find()) {
                continue;
            }
            Db::name('auth_rule')->insert([
                'type'       => 'file',
                'pid'        => $claimId,
                'name'       => $name,
                'title'      => $title,
                'icon'       => 'fa fa-circle-o',
                'condition'  => '',
                'remark'     => '',
                'ismenu'     => 0,
                'menutype'   => null,
                'extend'     => '',
                'py'         => '',
                'pinyin'     => '',
                'createtime' => time(),
                'updatetime' => time(),
                'weigh'      => 0,
                'status'     => 'normal',
            ]);
        }
    }

    /**
     * 移除只读模块自动扫描产生的增删改权限
     */
    protected static function removeReadOnlyRules()
    {
        if (empty(self::$readOnlyRemoveRules)) {
            return;
        }
        Db::name('auth_rule')->where('name', 'in', self::$readOnlyRemoveRules)->delete();
    }

    protected static function applyMenuMeta()
    {
        $nameToId = Db::name('auth_rule')->column('id', 'name');
        foreach (self::$menuMeta as $name => $meta) {
            if (!isset($nameToId[$name])) {
                continue;
            }
            $pid = $meta['pid'];
            if ($pid !== 0 && is_string($pid)) {
                $pid = $nameToId[$pid] ?? 0;
            }
            Db::name('auth_rule')->where('id', $nameToId[$name])->update([
                'title'      => $meta['title'],
                'icon'       => $meta['icon'],
                'weigh'      => $meta['weigh'],
                'pid'        => (int)$pid,
                'updatetime' => time(),
            ]);
        }
    }

    protected static function translateCommonTitles()
    {
        foreach (self::$titleMap as $from => $to) {
            Db::name('auth_rule')->where('title', $from)->update([
                'title'      => $to,
                'updatetime' => time(),
            ]);
        }
    }
}
