<?php

declare(strict_types=1);

namespace OCA\IntegrationSendrec\Service;

use OCA\IntegrationSendrec\AppInfo\Application;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use OCP\Security\ICrypto;
use Psr\Log\LoggerInterface;

class SendRecAPIService {
    public function __construct(
        private IClientService $clientService,
        private IConfig $config,
        private ICrypto $crypto,
        private LoggerInterface $logger,
    ) {
    }

    public function getInstanceUrl(): string {
        return rtrim(
            $this->config->getAppValue(Application::APP_ID, 'instance_url', ''),
            '/'
        );
    }

    public function saveApiKey(string $userId, string $instanceUrl, string $apiKey): void {
        if ($apiKey === '') {
            $this->config->deleteUserValue($userId, Application::APP_ID, 'api_key');
            return;
        }
        $encrypted = $this->crypto->encrypt(json_encode([$userId, $instanceUrl, $apiKey], JSON_THROW_ON_ERROR));
        $this->config->setUserValue($userId, Application::APP_ID, 'api_key', $encrypted);
    }

    public function getApiKey(string $userId, string $instanceUrl): string {
        $encrypted = $this->config->getUserValue($userId, Application::APP_ID, 'api_key', '');
        if ($encrypted === '') {
            return '';
        }
        try {
            [$owner, $url, $key] = json_decode($this->crypto->decrypt($encrypted), true, 512, JSON_THROW_ON_ERROR);
            return $owner === $userId && $url === $instanceUrl ? $key : '';
        } catch (\Exception $e) {
            $this->logger->warning('Unable to decrypt SendRec API key');
            return '';
        }
    }

    public function getOEmbed(string $shareToken): ?array {
        $instanceUrl = $this->getInstanceUrl();
        if ($instanceUrl === '') {
            return null;
        }

        $client = $this->clientService->newClient();
        try {
            $response = $client->get(
                $instanceUrl . '/api/videos/' . urlencode($shareToken) . '/oembed',
                ['timeout' => 10]
            );
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            $this->logger->debug('SendRec oEmbed request failed: ' . $e->getMessage());
            return null;
        }
    }

    public function searchVideos(string $userId, string $query): array {
        if ($this->config->getUserValue($userId, Application::APP_ID, 'search_enabled', '1') !== '1') {
            return [];
        }
        $instanceUrl = $this->getInstanceUrl();
        $apiKey = $this->getApiKey($userId, $instanceUrl);
        if ($instanceUrl === '' || $apiKey === '') {
            return [];
        }

        $client = $this->clientService->newClient();
        try {
            $response = $client->get(
                $instanceUrl . '/api/videos',
                [
                    'timeout' => 10,
                    'allow_redirects' => false,
                    'headers' => ['Authorization' => 'Bearer ' . $apiKey],
                    'query' => ['q' => $query, 'limit' => '20'],
                ]
            );
            return $response->getStatusCode() === 200 ? json_decode($response->getBody(), true) ?: [] : [];
        } catch (\Exception $e) {
            $this->logger->debug('SendRec search request failed', ['code' => $e->getCode()]);
            return [];
        }
    }
}
