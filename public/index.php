<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\GenerateHandler;
use Slim\Factory\AppFactory;
use Slim\Psr7\Stream;

$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addErrorMiddleware(false, false, false);

// Health check
$app->get('/health', function ($request, $response) {
    $response->getBody()->write(json_encode(['status' => 'ok', 'service' => 'inkwell']));
    return $response->withHeader('Content-Type', 'application/json');
});

// Generate PDF
$app->post('/generate', GenerateHandler::class);

// Serve generated PDF files
$app->get('/files/{filename}', function ($request, $response, $args) {
    $filename = $args['filename'];

    // Validate: only UUID-named .pdf files
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.pdf$/', $filename)) {
        $response->getBody()->write(json_encode(['success' => false, 'error' => 'Not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }

    $storagePath = getenv('STORAGE_PATH') ?: '/app/storage';
    $filepath = $storagePath . '/' . $filename;

    if (!file_exists($filepath)) {
        $response->getBody()->write(json_encode(['success' => false, 'error' => 'File not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }

    $stream = new Stream(fopen($filepath, 'rb'));
    return $response
        ->withHeader('Content-Type', 'application/pdf')
        ->withHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
        ->withBody($stream);
});

$app->run();
