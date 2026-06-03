<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\model\Channel;
use app\admin\model\Product;
use app\admin\model\ProductCommission;
use app\admin\model\Sales;

/**
 * 产品业务服务
 */
class ProductService
{
    /**
     * 产品列表项（H5 双列卡片）
     */
    public static function getListItem(Product $product)
    {
        return [
            'id'    => (int)$product->id,
            'name'  => $product->name,
            'thumb' => self::formatImageUrl($product->thumb),
        ];
    }

    /**
     * 产品详情（H5 详情页）
     */
    public static function getDetail(Product $product)
    {
        $images = self::formatImages($product->images);
        if (!$images && $product->thumb) {
            $images = [self::formatImageUrl($product->thumb)];
        }

        return [
            'id'          => (int)$product->id,
            'name'        => $product->name,
            'thumb'       => self::formatImageUrl($product->thumb),
            'images'      => $images,
            'content'     => $product->content,
            'service_fee' => $product->service_fee,
            'contract'    => $product->contract ? [
                'id'          => (int)$product->contract->id,
                'name'        => $product->contract->name,
                'service_fee' => $product->contract->service_fee,
            ] : null,
            'insurance_company' => $product->insuranceCompany ? [
                'id'   => (int)$product->insuranceCompany->id,
                'name' => $product->insuranceCompany->name,
            ] : null,
        ];
    }

    /**
     * 格式化图片完整 URL
     */
    public static function formatImageUrl($url)
    {
        $url = trim((string)$url);
        if ($url === '') {
            return '';
        }
        return cdnurl($url, true);
    }

    /**
     * 轮播图 URL 列表
     */
    public static function formatImages($images)
    {
        if (!$images) {
            return [];
        }
        $urls = is_array($images) ? $images : explode(',', (string)$images);
        $result = [];
        foreach ($urls as $url) {
            $url = trim((string)$url);
            if ($url !== '') {
                $result[] = self::formatImageUrl($url);
            }
        }
        return $result;
    }

    /**
     * 获取产品针对销售/渠道的有效佣金比例
     * 未单独配置时返回账号默认佣金比例
     */
    public static function getCommissionRate($productId, $targetType, $targetId)
    {
        $productId = (int)$productId;
        $targetId = (int)$targetId;
        if ($productId <= 0 || $targetId <= 0) {
            return '0.00';
        }

        $custom = ProductCommission::where([
            'product_id'  => $productId,
            'target_type' => $targetType,
            'target_id'   => $targetId,
        ])->value('commission_rate');

        if ($custom !== null && $custom !== '') {
            return $custom;
        }

        if ($targetType === 'sales') {
            $sales = Sales::get($targetId);
            return $sales ? (string)$sales->commission_rate : '0.00';
        }

        $channel = Channel::get($targetId);
        return $channel ? (string)$channel->commission_rate : '0.00';
    }
}
