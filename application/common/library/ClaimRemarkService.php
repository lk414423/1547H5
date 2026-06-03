<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\library\Auth;
use app\common\model\Claim;
use app\common\model\ClaimRemark;

/**
 * 售后单备注
 */
class ClaimRemarkService
{
    public static function getListByClaimId($claimId)
    {
        ClaimSchemaService::ensureSchema();
        $list = ClaimRemark::where('claim_id', (int)$claimId)->order('id desc')->select();
        $items = [];
        foreach ($list as $item) {
            $items[] = self::formatItem($item);
        }
        return $items;
    }

    /**
     * 添加售后单备注（仅追加，不可修改删除）
     *
     * @throws \Exception
     */
    public static function addRemark($claimId, $adminId, $adminName, $content)
    {
        ClaimSchemaService::ensureSchema();
        $claim = Claim::get((int)$claimId);
        if (!$claim) {
            throw new \Exception('售后单不存在');
        }

        $content = trim((string)$content);
        if ($content === '') {
            throw new \Exception('请输入备注内容');
        }
        if (mb_strlen($content) > 500) {
            throw new \Exception('备注内容不能超过500字');
        }

        $remark = ClaimRemark::create([
            'claim_id'      => (int)$claim->id,
            'admin_id'      => (int)$adminId,
            'admin_name'    => trim((string)$adminName) ?: '管理员',
            'content'       => $content,
            'createtime'    => time(),
        ]);

        return self::formatItem($remark);
    }

    /**
     * 校验备注追加权限（有查看权限即可追加）
     *
     * @throws \Exception
     */
    public static function checkAddAccess(Claim $claim, Auth $auth)
    {
        ClaimService::checkViewAccess($claim, $auth);
    }

    protected static function formatItem(ClaimRemark $item)
    {
        return [
            'id'              => (int)$item->id,
            'claim_id'        => (int)$item->claim_id,
            'admin_id'        => (int)$item->admin_id,
            'admin_name'      => (string)$item->admin_name,
            'content'         => (string)$item->content,
            'createtime'      => (int)$item->createtime,
            'createtime_text' => $item->createtime ? date('Y-m-d H:i:s', (int)$item->createtime) : '',
        ];
    }
}
