<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use Throwable;
use TijaratAI\Config\Config;
use TijaratAI\Knowledge\KnowledgeRepository;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Security\SafeLogger;

final class HealthController
{
    public function __construct(
        private JsonRequest $request,
        private Config $config,
        private PrivatePathGuard $pathGuard,
        private SafeLogger $logger,
        private KnowledgeRepository $knowledge
    ) {
    }

    public function handle(): never
    {
        try {
            $this->request->requireMethod('GET');
            $this->config->chat();
            $lead = $this->config->lead();
            if (!function_exists('curl_init') || !function_exists('json_encode')) {
                throw new \RuntimeException('extension_missing');
            }
            $this->pathGuard->writableDirectory($this->config->privateDirectory());
            $this->pathGuard->jsonlPath($lead['LEAD_STORAGE_PATH']);
            $this->knowledge->services(true);
            JsonResponse::send(200, [
                'success' => true,
                'status' => 'ready',
                'checks' => [
                    'configuration' => 'ready',
                    'knowledge' => 'ready',
                    'storage' => 'ready',
                    'ai_provider' => 'configured',
                ],
            ]);
        } catch (ApiException $exception) {
            foreach ($exception->responseHeaders() as $name => $value) header($name . ': ' . $value);
            JsonResponse::send($exception->statusCode(), ['success' => false, 'error' => $exception->publicMessage()]);
        } catch (Throwable $exception) {
            $this->logger->log('health check failed', ['reason' => 'configuration_incomplete']);
            JsonResponse::send(503, ['success' => false, 'status' => 'configuration_incomplete']);
        }
    }
}
