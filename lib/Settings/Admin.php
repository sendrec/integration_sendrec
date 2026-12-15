<?php

declare(strict_types=1);

namespace OCA\IntegrationSendrec\Settings;

use OCA\IntegrationSendrec\AppInfo\Application;
use OCP\AppFramework\Services\IInitialState;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IConfig;
use OCP\Settings\ISettings;

class Admin implements ISettings {
    public function __construct(
        private IConfig $config,
        private IInitialState $initialState,
    ) {
    }

    public function getForm(): TemplateResponse {
        $this->initialState->provideInitialState('admin-config', [
            'instance_url' => $this->config->getAppValue(Application::APP_ID, 'instance_url', ''),
        ]);
        return new TemplateResponse(Application::APP_ID, 'adminSettings');
    }

    public function getSection(): string {
        return 'connected-accounts';
    }

    public function getPriority(): int {
        return 10;
    }
}
