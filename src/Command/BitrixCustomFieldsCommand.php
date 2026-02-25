<?php

namespace App\Command;

use App\Bitrix\Entities\ClientInteraction;
use App\Bitrix\Entities\Integration;
use App\Bitrix\Service\BitrixService;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'bitrix_custom_fields',
    description: 'Add a short description for your command',
)]
class BitrixCustomFieldsCommand extends Command
{
    protected static $defaultName = 'app:bitrix_custom_fields';

    private EntityManagerInterface $em;
    private string $organizationId;
    private string $clientTypeId;
    private string $questionTypeId;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
        $this->organizationId = 'c7c00b3c-dc12-4061-a93b-36165a936531';
        $this->clientTypeId = 'ufCrm_1679569077628';
        $this->questionTypeId = 'ufCrm_1679569142694';
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
            ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $repository = $this->em->getRepository(ClientInteraction::class);

        $B24 = ServiceBuilderFactory::createServiceBuilderFromWebhook(
            'https://bitrix.sj-dev.ru/rest/15250/erv88tf1rw9akq1b/'
        );

        $fieldInfo = $B24->core->call('crm.deal.fields')
            ->getResponseData()
            ->getResult();

        $clientTypeOptions = $fieldInfo['UF_CRM_1679569077628']['items'] ?? [];
        $clientTypeOptions = array_column($clientTypeOptions, 'VALUE', 'ID');
        $questionTypeOptions = $fieldInfo['UF_CRM_1679569142694']['items'] ?? [];
        $questionTypeOptions = array_column($questionTypeOptions, 'VALUE', 'ID');

        $integration = $this->em->getRepository(Integration::class)
            ->createQueryBuilder('i')
            ->where('i.organization_id = :id')
            ->andWhere('i.type = :type')
            ->setParameter('id', $this->organizationId)
            ->setParameter('type', 'Integration::Crm::BitrixIntegration')
            ->getQuery()
            ->getResult()[0] ?? null;

        if (!$integration) {
            return null;
        }
        
        $offset = 0;
        $count = 1000;
        while (true) {
            $clientInteractions = $repository
                ->createQueryBuilder('ci')
                ->where('ci.origin_integration_id = :id')
                ->andWhere('ci.deleted_at IS NULL')
                ->setParameter('id', $integration->getId())
                ->setFirstResult($offset)
                ->setMaxResults($count)
                ->getQuery()
                ->getResult();

            foreach ($clientInteractions as $clientInteraction) {
                $cs = json_decode($clientInteraction->getCustomFields(), true);
                if (!isset($cs['bitrix_lead_url']) || empty($cs['bitrix_lead_url'])) {
                    continue;
                }

                if (isset($cs['bitrix_client_type']) || isset($cs['bitrix_question_type'])) {
                    continue;
                }

                try {
                    $item = $B24->core->call('crm.item.get', [
                        'entityTypeId' => 2,
                        'id' => explode('/', $cs['bitrix_lead_url'])[6],
                        'select' => [
                            '*',
                            'UF_CRM_1679569077628',
                            'UF_CRM_1679569142694',
                            'UF_*'
                        ]
                    ])->getResponseData()->getResult()['item'] ?? null;
                } catch (\Throwable $th) {
                    continue;
                }

                if (!$item || (!isset($item[$this->clientTypeId]) && !isset($item[$this->questionTypeId]))) {
                    continue;
                }

                if ($clientTypeOptions[$item[$this->clientTypeId]] ?? null) {
                    $cs['bitrix_client_type'] = $clientTypeOptions[$item[$this->clientTypeId]];
                }
            
                if ($questionTypeOptions[$item[$this->questionTypeId]] ?? null) {
                    $cs['bitrix_question_type'] = $questionTypeOptions[$item[$this->questionTypeId]];
                }

                $conn = $this->em->getConnection();
                $cs = json_encode($cs);
                $id = $clientInteraction->getId();
                $sql = "UPDATE client_interaction_client_interactions
                        SET custom_fields = '$cs'
                        WHERE id = '$id'";
                $stmt = $conn->prepare($sql);
                $stmt->executeQuery();

                usleep(500000);
            }

            if (count($clientInteractions) < $count) {
                break;
            }
            $offset += $count;
        }

        return 1;
    }
}
