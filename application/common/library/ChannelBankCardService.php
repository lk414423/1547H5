<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\ChannelBankCard;
use app\common\model\ChannelWithdraw;
use think\Db;

/**
 * 渠道银行卡业务
 */
class ChannelBankCardService
{
    public static function getOwnedCard($cardId, $channelId)
    {
        $card = ChannelBankCard::where('id', (int)$cardId)
            ->where('channel_id', (int)$channelId)
            ->find();
        if (!$card) {
            throw new \Exception('银行卡不存在');
        }
        return $card;
    }

    public static function getDefaultCard($channelId)
    {
        return ChannelBankCard::where('channel_id', (int)$channelId)
            ->where('is_default', 1)
            ->order('id desc')
            ->find();
    }

    public static function formatCardItem(ChannelBankCard $card)
    {
        $bankName = (string)$card->bank_name;
        $branchName = (string)$card->branch_name;

        return [
            'id'              => (int)$card->id,
            'real_name'       => (string)$card->real_name,
            'bank_name'       => $bankName,
            'branch_name'     => $branchName,
            'bank_display'    => $bankName . $branchName,
            'card_no'         => (string)$card->card_no,
            'is_default'      => (int)$card->is_default,
            'is_default_text' => (int)$card->is_default === 1 ? '默认' : '',
            'createtime'      => (int)$card->createtime,
            'updatetime'      => (int)$card->updatetime,
        ];
    }

    public static function saveCard($channelId, array $data, $cardId = 0)
    {
        $payload = self::validatePayload($data);
        $channelId = (int)$channelId;
        $isDefault = (int)($payload['is_default'] ?? 0) === 1 ? 1 : 0;

        Db::startTrans();
        try {
            if ($cardId > 0) {
                $card = self::getOwnedCard($cardId, $channelId);
                $otherCount = ChannelBankCard::where('channel_id', $channelId)
                    ->where('id', '<>', (int)$card->id)
                    ->count();
                if ($isDefault === 0 && $otherCount === 0) {
                    $isDefault = 1;
                    $payload['is_default'] = 1;
                }
                $card->save($payload);
            } else {
                $count = ChannelBankCard::where('channel_id', $channelId)->count();
                if ($count === 0) {
                    $isDefault = 1;
                }
                $payload['channel_id'] = $channelId;
                $payload['is_default'] = $isDefault;
                $card = ChannelBankCard::create($payload);
            }

            if ($isDefault === 1) {
                self::setDefaultExclusive($channelId, (int)$card->id);
            }

            Db::commit();
            return $card;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function deleteCard($cardId, $channelId)
    {
        $card = self::getOwnedCard($cardId, $channelId);

        $pending = ChannelWithdraw::where('channel_id', (int)$channelId)
            ->where('bank_card_id', (int)$card->id)
            ->where('status', 'pending')
            ->count();
        if ($pending > 0) {
            throw new \Exception('该银行卡有待审核提现，无法删除');
        }

        Db::startTrans();
        try {
            $wasDefault = (int)$card->is_default === 1;
            $card->delete();

            if ($wasDefault) {
                $next = ChannelBankCard::where('channel_id', (int)$channelId)
                    ->order('id desc')
                    ->find();
                if ($next) {
                    self::setDefaultExclusive((int)$channelId, (int)$next->id);
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    public static function resolveWithdrawCard($channelId, $bankCardId = 0)
    {
        if ($bankCardId > 0) {
            $card = self::getOwnedCard($bankCardId, $channelId);
        } else {
            $card = self::getDefaultCard($channelId);
            if (!$card) {
                throw new \Exception('请先添加银行卡');
            }
        }

        return [
            'bank_card_id' => (int)$card->id,
            'real_name'    => (string)$card->real_name,
            'bank_name'    => (string)$card->bank_name,
            'branch_name'  => (string)$card->branch_name,
            'card_no'      => (string)$card->card_no,
        ];
    }

    protected static function validatePayload(array $data)
    {
        $realName = trim((string)($data['real_name'] ?? ''));
        $bankName = trim((string)($data['bank_name'] ?? ''));
        $branchName = trim((string)($data['branch_name'] ?? ''));
        $cardNo = preg_replace('/\s+/', '', (string)($data['card_no'] ?? ''));
        $isDefault = (int)($data['is_default'] ?? 0);

        if ($realName === '') {
            throw new \Exception('请输入姓名');
        }
        if ($bankName === '') {
            throw new \Exception('请输入开户行');
        }
        if ($branchName === '') {
            throw new \Exception('请输入开户支行名称');
        }
        if ($cardNo === '' || !preg_match('/^\d{10,30}$/', $cardNo)) {
            throw new \Exception('请输入正确的银行卡号');
        }

        return [
            'real_name'   => $realName,
            'bank_name'   => $bankName,
            'branch_name' => $branchName,
            'card_no'     => $cardNo,
            'is_default'  => $isDefault === 1 ? 1 : 0,
        ];
    }

    protected static function setDefaultExclusive($channelId, $cardId)
    {
        ChannelBankCard::where('channel_id', (int)$channelId)
            ->where('id', '<>', (int)$cardId)
            ->update(['is_default' => 0]);
        ChannelBankCard::where('id', (int)$cardId)->update(['is_default' => 1]);
    }
}
