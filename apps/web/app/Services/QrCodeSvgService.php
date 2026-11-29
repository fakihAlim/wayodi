<?php

namespace App\Services;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeSvgService
{
    public function render(?string $rawQrData): ?string
    {
        if (empty($rawQrData)) {
            return null;
        }

        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'drawLightModules' => true,
        ]);

        return (new QRCode($options))->render($rawQrData);
    }
}
