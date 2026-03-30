<?php

declare(strict_types=1);

namespace App;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

class TemplateRenderer
{
    private Environment $twig;

    public function __construct()
    {
        $templatePath = __DIR__ . '/../templates';
        $loader       = new FilesystemLoader($templatePath);
        $this->twig   = new Environment($loader, ['cache' => false]);

        // number_format(decimals, dec_point, thousands_sep)
        $this->twig->addFilter(new TwigFilter(
            'number_format',
            function ($number, int $decimals = 0, string $decPoint = '.', string $thousandsSep = ','): string {
                return number_format((float) $number, $decimals, $decPoint, $thousandsSep);
            }
        ));

        // date_format: converts "Y-m-d" → "d/m/Y" for Thai display
        $this->twig->addFilter(new TwigFilter(
            'date_format',
            function ($date): string {
                if (!$date) {
                    return '-';
                }
                try {
                    return (new \DateTime($date))->format('d/m/Y');
                } catch (\Exception) {
                    return (string) $date;
                }
            }
        ));
    }

    public function render(string $template, array $data): string
    {
        return $this->twig->render($template . '.html.twig', ['data' => $data]);
    }
}
