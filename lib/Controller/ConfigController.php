<?php

declare(strict_types=1);

namespace OCA\IntegrationSendrec\Controller;

use OCA\IntegrationSendrec\AppInfo\Application;
use OCA\IntegrationSendrec\Service\SendRecAPIService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IConfig;
use OCP\IRequest;

class ConfigController extends Controller {
    public function __construct(
        string $appName,
        IRequest $request,
        private IConfig $config,
        private SendRecAPIService $apiService,
        private ?string $userId,
    ) {
        parent::__construct($appName, $request);
    }

    public function setAdminConfig(string $instanceUrl = ''): DataResponse {
        $this->config->setAppValue(Application::APP_ID, 'instance_url', $instanceUrl);
        $this->config->deleteAppValue(Application::APP_ID, 'api_key');
        return new DataResponse(['status' => 'ok']);
    }

    /**
     * @NoAdminRequired
     */
    public function setPersonalConfig(
        bool $searchEnabled = true,
        bool $linkPreviewEnabled = true,
        ?string $apiKey = null,
        string $instanceUrl = '',
    ): DataResponse {
        if ($apiKey !== null) {
            $apiKey = trim($apiKey);
            if ($apiKey !== '' && ($instanceUrl === '' || $instanceUrl !== $this->apiService->getInstanceUrl()
                || !preg_match('/^sr_[a-f0-9]{64}$/D', $apiKey))) {
                return new DataResponse(['status' => 'invalid'], 400);
            }
            $this->apiService->saveApiKey($this->userId, $instanceUrl, $apiKey);
        }
        $this->config->setUserValue($this->userId, Application::APP_ID, 'search_enabled', $searchEnabled ? '1' : '0');
        $this->config->setUserValue($this->userId, Application::APP_ID, 'link_preview_enabled', $linkPreviewEnabled ? '1' : '0');
        return new DataResponse(['status' => 'ok']);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function index(): void {
        $instanceUrl = $this->config->getAppValue(Application::APP_ID, 'instance_url', '');
        if ($instanceUrl !== '') {
            header('Location: ' . $instanceUrl);
            exit;
        }
    }
}
