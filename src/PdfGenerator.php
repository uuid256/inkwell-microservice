<?php

declare(strict_types=1);

namespace App;

use Knp\Snappy\Pdf;
use Ramsey\Uuid\Uuid;

class PdfGenerator
{
    private Pdf    $snappy;
    private string $storagePath;

    public function __construct()
    {
        $binary            = getenv('WKHTMLTOPDF_PATH') ?: '/usr/local/bin/wkhtmltopdf';
        $this->storagePath = rtrim(getenv('STORAGE_PATH') ?: '/app/storage', '/');

        $this->snappy = new Pdf($binary);
        $this->snappy->setOptions([
            'page-size'               => 'A4',
            'encoding'                => 'UTF-8',
            'disable-smart-shrinking' => true,
            'load-error-handling'     => 'ignore',  // skip CDN errors gracefully
            'allow'                   => ['/app/fonts', $this->storagePath],
            'margin-top'              => '20',
            'margin-bottom'           => '20',
            'margin-left'             => '20',
            'margin-right'            => '20',
        ]);
    }

    public function generate(string $html): string
    {
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }

        $uuid       = Uuid::uuid4()->toString();
        $outputPath = $this->storagePath . '/' . $uuid . '.pdf';

        $this->snappy->generateFromHtml($html, $outputPath);

        return $uuid;
    }
}
