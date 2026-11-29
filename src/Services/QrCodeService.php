<?php

namespace iEducar\Packages\AdvancedReports\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QROutputInterface;

class QrCodeService
{
    public function pngDataUri(string $text, int $scale = 4): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => $scale,
            'outputBase64' => true,
        ]);

        // Retorna `data:image/png;base64,...`
        return (new QRCode($options))->render($text);
    }
}

