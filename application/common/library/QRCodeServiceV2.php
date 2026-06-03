<?php

namespace app\common\library;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\Label\Alignment\LabelAlignmentCenter;
use Endroid\QrCode\Label\Font\NotoSans;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

class QRCodeServiceV2
{
    /**
     * 生成高级二维码
     */
    public static function generateAdvanced($data, $filename = null, $options = [])
    {
        $defaultOptions = [
            'size' => 300,
            'margin' => 10,
            'error_correction_level' => new ErrorCorrectionLevelHigh(),
            'encoding' => 'UTF-8',
            'logo_path' => null,
            'label' => null,
            'format' => 'png' // png 或 svg
        ];

        $options = array_merge($defaultOptions, $options);

        $builder = Builder::create()
            ->writer($options['format'] == 'svg' ? new SvgWriter() : new PngWriter())
            ->data($data)
            ->encoding(new Encoding($options['encoding']))
            ->errorCorrectionLevel($options['error_correction_level'])
            ->size($options['size'])
            ->margin($options['margin'])
            ->roundBlockSizeMode(new RoundBlockSizeModeMargin);

        // 添加Logo
        if ($options['logo_path'] && file_exists($options['logo_path'])) {
            $builder->logoPath($options['logo_path'])
                ->logoResizeToWidth(60)
                ->logoPunchoutBackground(true);
        }

        // 添加标签
        if ($options['label']) {
            $builder->labelText($options['label'])
                ->labelFont(new NotoSans(16))
                ->labelAlignment(new LabelAlignmentCenter);
        }

        $result = $builder->build();

        if ($filename) {
            if (!is_dir(dirname($filename))) {
                @mkdir(dirname($filename), 0755, true);
            }
            $result->saveToFile($filename);
            return '/' . $filename;
        } else {
            header('Content-Type: ' . $result->getMimeType());
            echo $result->getString();
            exit;
        }
    }
}
