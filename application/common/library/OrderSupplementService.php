<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\model\InsuranceCompany;
use app\common\model\Order;
use think\Db;

/**
 * 订单财务补充保险资料
 */
class OrderSupplementService
{
    /**
     * 补充保险影像资料（独立于退单）
     *
     * @throws \Exception
     */
    public static function supplementInsurance($orderId, array $params, $adminId)
    {
        $insuranceCompanyId = (int)($params['supplement_insurance_company_id'] ?? 0);
        $purchaseAmount = round((float)($params['supplement_purchase_amount'] ?? 0), 2);
        $images = self::normalizeImages($params['supplement_insurance_images'] ?? '');

        if ($insuranceCompanyId <= 0) {
            throw new \Exception('请选择保险公司');
        }
        if ($purchaseAmount < 0) {
            throw new \Exception('购买金额无效');
        }
        if ($images === '') {
            throw new \Exception('请上传保险影像资料');
        }

        $company = InsuranceCompany::get($insuranceCompanyId);
        if (!$company) {
            throw new \Exception('保险公司不存在');
        }

        Db::startTrans();
        try {
            $order = Order::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            if (!self::canSupplement($order->status)) {
                throw new \Exception('当前订单状态不可补充保险资料');
            }

            $now = time();
            $order->save([
                'supplement_insurance_company_id' => $insuranceCompanyId,
                'supplement_purchase_amount'      => $purchaseAmount,
                'supplement_insurance_images'     => $images,
                'supplement_time'                 => $now,
                'supplement_admin_id'             => (int)$adminId,
                'updatetime'                      => $now,
            ]);

            Db::commit();
            return $order;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function canSupplement($status)
    {
        return in_array($status, ['approved', 'payment_confirmed'], true);
    }

    public static function hasSupplement(Order $order)
    {
        return (int)($order->supplement_insurance_company_id ?? 0) > 0
            || (string)($order->supplement_insurance_images ?? '') !== '';
    }

    protected static function normalizeImages($images)
    {
        if (is_array($images)) {
            $images = implode(',', $images);
        }
        $urls = array_filter(array_map('trim', explode(',', (string)$images)));
        return implode(',', $urls);
    }
}
