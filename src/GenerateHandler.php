<?php

declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class GenerateHandler
{
    public function __invoke(Request $request, Response $response): Response
    {
        $body = $request->getParsedBody() ?? [];

        $template = $body['template'] ?? null;
        $data     = $body['data'] ?? null;

        $errors = [];

        if (empty($template) || !is_string($template)) {
            $errors[] = 'template is required and must be a string';
        }

        if (empty($data) || !is_array($data)) {
            $errors[] = 'data is required and must be an object';
        }

        // Whitelist: template file must exist
        $templateDir = __DIR__ . '/../templates';
        if ($template && !file_exists($templateDir . '/' . $template . '.html.twig')) {
            $available = array_map(
                fn($f) => basename($f, '.html.twig'),
                glob($templateDir . '/*.html.twig') ?: []
            );
            $errors[] = "template '{$template}' not found. Available: " . implode(', ', $available);
        }

        if ($errors) {
            $response->getBody()->write(json_encode([
                'success'  => false,
                'error'    => 'Validation failed',
                'messages' => $errors,
            ], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }

        try {
            $renderer = new TemplateRenderer();
            $html     = $renderer->render($template, $data);

            $generator = new PdfGenerator();
            $uuid      = $generator->generate($html);

            $appUrl = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');

            $response->getBody()->write(json_encode([
                'success'      => true,
                'uuid'         => $uuid,
                'filename'     => $uuid . '.pdf',
                'path'         => '/storage/' . $uuid . '.pdf',
                'url'          => $appUrl . '/files/' . $uuid . '.pdf',
                'generated_at' => (new \DateTime())->format(\DateTime::RFC3339),
            ], JSON_UNESCAPED_UNICODE));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error'   => 'PDF generation failed',
                'detail'  => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }
}
