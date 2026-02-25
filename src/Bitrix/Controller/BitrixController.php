<?php

declare(strict_types=1);

namespace App\Bitrix\Controller;

use App\Bitrix\Service\BitrixService;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class BitrixController extends AbstractController
{
    public function __construct(private BitrixService $service) {}

    #[Route('/', methods: ['GET'])]
    public function test(): JsonResponse
    {
        // $integration = $this->service->getIntegration();
        $clientInteractions = $this->service->getInteractions();

        $B24 = ServiceBuilderFactory::createServiceBuilderFromWebhook(
            'https://bitrix.sj-dev.ru/rest/15250/erv88tf1rw9akq1b/'
        );
//1261324
        // $deal = $B24->core->call('crm.lead.list', [
        //     'filter' => [
        //         'CONTACT_ID' => 1744092  // Фильтр по контакту (если нужно)
        //     ],
        //     'select' => [
        //         '*',                   // Все стандартные поля
        //         'UF_*'                 // Все пользовательские поля
        //     ],
        //     'order' => ['DATE_MODIFY' => 'DESC'],
        //     'limit' => 30
        // ])->getResponseData()->getResult();
        
        // $deal = $B24->core->call('crm.lead.list', [
        //     'filter' => [
        //         'ID' => 1475105  // Фильтр по контакту (если нужно)
        //     ]
        // ])->getResponseData()->getResult()[0] ?? [];

        $item = $B24->core->call('crm.item.get', [
            'entityTypeId' => 3,
            'id' => 1744092
        ])->getResponseData()->getResult();

        // $lead = $B24->core->call('crm.lead.get', ['id' => 1261324]);
        // $contact = $B24->core->call('crm.contact.get', ['id' => 1261324]);
        
        return new JsonResponse(['test' => 1]);
    }
}
// {"ID": "1000000", "COST": "0.0000", "CALL_ID": "externalCall.5c962f61f1737a1f0d38f3f15d6a9efe.1701430674", "COMMENT": null, "CALL_TYPE": "1", "CALL_VOTE": "0", "SESSION_ID": null, "REST_APP_ID": "1", "PHONE_NUMBER": "+79950510208", "CALL_CATEGORY": "external", "CALL_DURATION": "63", "COST_CURRENCY": "", "CRM_ENTITY_ID": "1042178", "PORTAL_NUMBER": "REST_APP:1", "REST_APP_NAME": "Itgrix Интеграция с Asterisk", "TRANSCRIPT_ID": null, "PORTAL_USER_ID": "102", "RECORD_FILE_ID": 1120359, "REDIAL_ATTEMPT": null, "CALL_RECORD_URL": null, "CALL_START_DATE": "2023-12-01T14:37:54+03:00", "CRM_ACTIVITY_ID": "1903084", "CRM_ENTITY_TYPE": "CONTACT", "CALL_FAILED_CODE": "200", "EXTERNAL_CALL_ID": null, "CALL_FAILED_REASON": "", "TRANSCRIPT_PENDING": "N"}