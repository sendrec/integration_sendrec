<?php

declare(strict_types=1);

namespace OCA\IntegrationSendrec\Settings;

use OCA\IntegrationSendrec\AppInfo\Application;
use OCA\IntegrationSendrec\Service\SendRecAPIService;
use OCP\AppFramework\Services\IInitialState;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IConfig;
use OCP\Settings\ISettings;

class Personal implements ISettings {
    public function __construct(
        private IConfig $config,
        private SendRecAPIService $apiService,
        private IInitialState $initialState,
        private string $userId,
    ) {
    }

    public function getForm(): TemplateResponse {
        $url = $this->apiService->getInstanceUrl();
        $this->initialState->provideInitialState('personal-config', [
            'instance_url' => $url,
            'has_api_key' => $this->apiService->getApiKey($this->userId, $url) !== '',
            'search_enabled' => $this->config->getUserValue($this->userId, Application::APP_ID, 'search_enabled', '1') === '1',
            'link_preview_enabled' => $this->config->getUserValue($this->userId, Application::APP_ID, 'link_preview_enabled', '1') === '1',
        ]);
        return new TemplateResponse(Application::APP_ID, 'personalSettings');
    }

    public function getSection(): string {
        return 'connected-accounts';
    }

    public function getPriority(): int {
        return 10;
    }
}
