<?php

// Do not require Composer autoload unconditionally. We will try to load it lazily in sendReservationKakao().

use Nurigo\Solapi\Exceptions\MessageNotReceivedException;
use Nurigo\Solapi\Models\Kakao\KakaoOption;
use Nurigo\Solapi\Models\Message;
use Nurigo\Solapi\Services\SolapiMessageService;

class NotificationService
{
    private $apiKey;
    private $apiSecret;
    private $pfId;
    private $templateRes;
    private $templateMgr;
    private $managerPhone;

    public function __construct(
        ?string $apiKey = null,
        ?string $apiSecret = null,
        ?string $pfId = null,
        ?string $templateRes = null,
        ?string $templateMgr = null,
        ?string $managerPhone = null
    ) {
        $this->apiKey = $apiKey ?? getenv('SOLAPI_API_KEY') ?: '';
        $this->apiSecret = $apiSecret ?? getenv('SOLAPI_API_SECRET') ?: '';
        $this->pfId = $pfId ?? getenv('SOLAPI_PFID') ?: '';
        $this->templateRes = $templateRes ?? (getenv('SOLAPI_TEMPLATE_ID_RES') ?: (getenv('SOLAPI_TEMPLATE_ID') ?: ''));
        $this->templateMgr = $templateMgr ?? (getenv('SOLAPI_TEMPLATE_ID_MGR') ?: $this->templateRes);
        $this->managerPhone = $this->onlyDigits($managerPhone ?? (getenv('SOLAPI_MANAGER_PHONE') ?: ''));
    }

    private function onlyDigits(?string $s): string
    {
        return $s ? preg_replace('/\D+/', '', $s) : '';
    }

    public function ready(): bool
    {
        return $this->apiKey !== '' && $this->apiSecret !== '' && $this->pfId !== '' && $this->templateRes !== '';
    }

    public function sendReservationKakao(string $customerPhone, array $variables, ?string $overrideTemplateRes = null, ?string $overrideTemplateMgr = null, ?string $overrideManagerPhone = null): void
    {
        if (!$this->ready()) return;
        $toCustomer = $this->onlyDigits($customerPhone);
        if ($toCustomer === '') return;
        // NOTE: treat NULL as "use default"; treat empty string as "disable"
        $tplRes = ($overrideTemplateRes !== null) ? $overrideTemplateRes : $this->templateRes;
        $tplMgr = ($overrideTemplateMgr !== null) ? $overrideTemplateMgr : $this->templateMgr;
        $mgrPhone = $this->onlyDigits(($overrideManagerPhone !== null) ? $overrideManagerPhone : $this->managerPhone);
        // diagnostics
        error_log('NotificationService: sending kakao; toCustomer='.$toCustomer.', tplRes='.(string)$tplRes.', tplMgr='.(string)$tplMgr.', mgrPhone='.(string)$mgrPhone);

        // Lazy-load autoloaders if available
        $autoloadCandidates = [
            dirname(__DIR__, 2) . '/vendor/autoload.php',                 // project root vendor
            dirname(__DIR__, 2) . '/basic-example/vendor/autoload.php',   // basic-example vendor
        ];
        $loadedAutoload = false;
        foreach ($autoloadCandidates as $p) {
            if (is_file($p)) { require_once $p; $loadedAutoload = true; break; }
        }
        if (!$loadedAutoload && !class_exists(SolapiMessageService::class)) {
            error_log('NotificationService: Solapi SDK not available. Skipping send.');
            return;
        }

        $svc = new SolapiMessageService($this->apiKey, $this->apiSecret);

        // 1) Send to customer
        try {
            $koC = new KakaoOption();
            $koC->setPfId($this->pfId)->setTemplateId($tplRes)->setVariables($variables);
            $mC = new Message();
            $mC->setTo($toCustomer)->setKakaoOptions($koC);
            $svc->send($mC);
        } catch (MessageNotReceivedException $exception) {
            error_log('NotificationService: customer send failed');
            error_log(print_r($exception->getFailedMessageList(), true));
            error_log($exception->getMessage());
        } catch (\Throwable $e) {
            error_log('NotificationService: customer send error: '.$e->getMessage());
        }

        // 2) Send to manager (if configured)
        if ($tplMgr && $mgrPhone) {
            try {
                $koM = new KakaoOption();
                $koM->setPfId($this->pfId)->setTemplateId($tplMgr)->setVariables($variables);
                $mM = new Message();
                $mM->setTo($mgrPhone)->setKakaoOptions($koM);
                $svc->send($mM);
            } catch (MessageNotReceivedException $exception) {
                error_log('NotificationService: manager send failed');
                error_log(print_r($exception->getFailedMessageList(), true));
                error_log($exception->getMessage());
            } catch (\Throwable $e) {
                error_log('NotificationService: manager send error: '.$e->getMessage());
            }
        } else {
            error_log('NotificationService: manager not sent (tplMgr or mgrPhone missing)');
        }
    }
}
