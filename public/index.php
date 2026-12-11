<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Danfify\Http\Kernel;
use Danfify\PdfRenderer;

$maxBodyBytes = (int) (getenv('DANFIFY_MAX_BODY_BYTES') ?: Kernel::DEFAULT_MAX_BODY_BYTES);
if ($maxBodyBytes <= 0) {
    $maxBodyBytes = Kernel::DEFAULT_MAX_BODY_BYTES;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';

// Support both raw XML POST body and multipart/form-data file upload ("xml" or "file")
$body = '';
if (strtoupper($method) === 'POST') {
    $uploadedFile = $_FILES['xml'] ?? $_FILES['file'] ?? null;
    if (
        is_array($uploadedFile)
        && ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
        && is_string($uploadedFile['tmp_name'] ?? null)
        && is_uploaded_file($uploadedFile['tmp_name'])
    ) {
        $size = (int) ($uploadedFile['size'] ?? 0);
        if ($size > $maxBodyBytes) {
            $body = str_repeat(' ', $maxBodyBytes + 1);
        } else {
            $body = (string) file_get_contents($uploadedFile['tmp_name']);
        }
    } else {
        // Read up to maxBodyBytes + 1 so Kernel can reliably return 413 without exhausting memory
        $stream = fopen('php://input', 'rb');
        if ($stream !== false) {
            $body = (string) stream_get_contents($stream, $maxBodyBytes + 1);
            fclose($stream);
        }
    }
}

$kernel = new Kernel(new PdfRenderer(), $maxBodyBytes);
$response = $kernel->handle($method, $uri, $body);

http_response_code($response->status);
foreach ($response->headers as $name => $value) {
    header($name . ': ' . $value);
}
echo $response->body;
