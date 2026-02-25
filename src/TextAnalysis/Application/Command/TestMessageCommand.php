<?php

namespace App\TextAnalysis\Application\Command;

use App\TextAnalysis\Application\Messaging\AnalysisMessage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:send-test-message',
    description: 'Отправляет тестовое сообщение в очередь',
    aliases: ['app:test-message'],
    hidden: false
)]
class TestMessageCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $messageBus
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $message = [
            'model' => 'gpt-4o',
            'tokens' => 1870,
            'code' => 200,
            'message' => [
                'q_0a9' => [
                    'answer' => 999,
                    'comment' => 'Менеджер представился, назвал компанию и уточнил имя клиента, что соответствует 1 баллу. Пример: \'Меня зовут Ирина, компания драйвер, систин, партнером СРМ.\''
                ],
                'q_1f1' => [
                    'answer' => 'курица',
                    'comment' => 'Менеджер представился, назвал компанию и уточнил имя клиента, что соответствует 1 баллу. Пример: \'Меня зовут Ирина, компания драйвер, систин, партнером СРМ.\''
                ],
                'q_2c9' => [
                    'answer' => 'n/a',
                    'comment' => 'Диалог не содержал информации о выявлении потребностей клиента, так как менеджер не общался с лицом, принимающим решение.'
                ],
                'q_303' => [
                    'answer' => 2,
                    'comment' => 'Менеджер не презентовал продукт, так как разговор был прерван на этапе уточнения наличия нужного человека. Презентация продукта не состоялась.'
                ],
                'q_4d6' => [
                    'answer' => 0.5,
                    'comment' => 'Оператор частично управлял разговором, представился и уточнил наличие нужного человека, но не проявил инициативу в продолжении диалога после отказа. Пример: \'А все поняла хорошо, спасибо большое.\''
                ],
                'q_5c4' => [
                    'answer' => 1,
                    'comment' => 'Совет отсутствовал, так как менеджер не предоставил никакой информации или рекомендаций клиенту.'
                ],
                'q_6ef' => [
                    'answer' => 1,
                    'comment' => 'Речь менеджера была чистой и грамотно построенной, без систематических ошибок или лишних слов. Пример: \'Меня зовут Ирина, компания драйвер, систин, партнером СРМ.\''
                ],
                'q_7f0' => [
                    '1answer' => 0,
                    'comment' => 'Менеджер не применял технику дожима, так как разговор был завершен после отказа клиента.'
                ],
                'q_8fc' => [
                    'answer' => 'na',
                    'comment' => 'Возражений не было, так как клиент сразу предложил отправить информацию на WhatsApp.'
                ],
                'q_947' => [
                    'answer' => 'na',
                    'comment' => 'Контактные данные не были подтверждены, но это не требовалось по контексту, так как менеджер не общался с лицом, принимающим решение.'
                ],
                'f_005' => [
                    '1answer' => 'Клиент: неизвестно, контакты не уточнены, суть обращения - передать информацию Данилу. Менеджер: предложила отправить информацию на WhatsApp. Итог: договорённость о передаче информации через WhatsApp, повторный контакт не согласован. Возражений не было, риски не выявлены.'
                ],
                'f_116' => [
                    'answer' => 'Нет'
                ],
                'f_241' => [
                    'answer' => 'не Alert'
                ],
                'f_39e' => [
                    'answer' => 'не было'
                ],
                'f_46a' => [
                    'answer' => 'Возражений не было.'
                ],
                'f_563' => [
                    'answer' => 'перенос'
                ],
                'f_6fb' => [
                    'answer' => 'Стопфактором является отсутствие лица, принимающего решение, на месте.'
                ],
                'f_7af' => [
                    'answer' => 'Что сделано хорошо:\n\nМенеджер представился и уточнил наличие нужного человека.\n\nТочки роста:\n\n1. Предлагать конкретное время для повторного звонка, чтобы увеличить вероятность контакта с ЛПР.\n2. Использовать возможность для краткой презентации продукта, даже если ЛПР отсутствует, чтобы заинтересовать клиента.\n\nВывод: Менеджеру следует улучшить навыки управления разговором и предлагать конкретные шаги для продолжения диалога.'
                ],
                'f_8e6' => [
                    'answer' => 'не было'
                ],
                'f_9ec' => [
                    'answer' => 'Конкурент не упоминался'
                ],
                'f_10e5' => [
                    'answer' => 'Нет'
                ],
                'f_11e5' => [
                    'answer' => 'не было'
                ],
                'f_1207' => [
                    'answer' => 'Клиент'
                ],
                'f_13c2' => [
                    'answer' => '20'
                ],
                'f_14de' => [
                    'answer' => 'Не соответствует'
                ],
                'f_151a' => [
                    'answer' => 'Нет'
                ],
                'f_165d' => [
                    'answer' => 'Недовольства не было.'
                ],
                'f_17fe' => [
                    'answer' => 'Недовольства не было.'
                ],
                'f_188a' => [
                    'answer' => 'Нет'
                ],
                'f_0000' => [
                    'answer' => 'звонок средний'
                ],
                'f_2058' => [
                    'answer' => 'не было'
                ]
            ],
            'id' => 'thread_e8MLgfmwI8qX0gaHqQmmVpDm',
            'prompt_tokens' => 1423,
            'completion_tokens' => 447,
            'speech_id' => 't_65dd8c7e9947a',
            'call_creation_date' => null,
            'source_metadata' => [
                'qolio_after_validation_url' => 'https://webhook.site/3f4f1c1d-74a0-4e32-9e90-05a00d8273ea',
                'qolio_threads_meta_key' => '0285c329f9634293e4c7ddeeb313c190',
                'qolio_organization_id' => 'ab9218135207f6942ab3b3e1a068a96c',
                'qolio_communication_id' => '8c7fd7f6-dee2-4390-94c8-90231ce07c56',
                'qolio_job_id' => '66cd3695-b064-47db-8a59-c3e89b066cd8',
                'qolio_validation_rules' => [
                    'summarize_job_validation_rules' => [
                        'answer_rules' => [
                            'q_0a9' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
                            'q_1f1' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
                            'q_2c9' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                            'q_303' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
                            'q_4d6' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,0.5,1,2,3,4,5'],
                            'q_5c4' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
                            'q_6ef' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
                            'q_7f0' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
                            'q_8fc' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                            'q_947' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                            'f_005' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
                            'f_116' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
                            'f_241' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Alert,не Alert'],
                            'f_39e' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,было,не было'],
                            'f_46a' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
                            'f_563' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,перенос'],
                            'f_6fb' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
                            'f_7af' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
                            'f_8e6' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,было,не было'],
                            'f_9ec' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Конкурент упоминался,Конкурент не упоминался'],
                            'f_10e5' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
                            'f_11e5' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,было,не было'],
                            'f_1207' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'Клиент'],
                            'f_13c2' => ['bind' => 'custom_field', 'type' => 'integer', 'value' => null],
                            'f_14de' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Соответствует,Не соответствует'],
                            'f_151a' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
                            'f_165d' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Недовольство было,Недовольства не было'],
                            'f_17fe' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Недовольство было,Недовольства не было'],
                            'f_188a' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
                            'f_1944' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na, звонок низкий,звонок средний,звонок высокий'],
                            'f_2058' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na, было,не было']
                        ],
                        'questions_count' => 10
                    ]
                ]
            ]
        ];

//        $message = [
//            'model' => 'gpt-4o',
//            'tokens' => 1870,
//            'code' => 403,
//            'message' => [
//                "Превышен лимит анализа."
//            ],
//            'id' => 'thread_e8MLgfmwI8qX0gaHqQmmVpDm',
//            'prompt_tokens' => 1423,
//            'completion_tokens' => 447,
//            'speech_id' => 't_65dd8c7e9947a',
//            'call_creation_date' => null,
//            'source_metadata' => [
//                'qolio_after_validation_url' => 'https://webhook.site/c218e7a5-e47b-4706-830e-50168516c865',
//                'qolio_threads_meta_key' => '30e74a0bff27a2e9c6a7452f867fc643',
//                'qolio_organization_id' => 'ab9218135207f6942ab3b3e1a068a96c',
//                'qolio_communication_id' => '8c7fd7f6-dee2-4390-94c8-90231ce07c56',
//                'qolio_job_id' => '66cd3695-b064-47db-8a59-c3e89b066cd8',
//                'qolio_validation_rules' => [
//                    'summarize_job_validation_rules' => [
//                        'answer_rules' => [
//                            'q_0a9' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
//                            'q_1f1' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
//                            'q_2c9' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
//                            'q_303' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
//                            'q_4d6' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,0.5,1,2,3,4,5'],
//                            'q_5c4' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
//                            'q_6ef' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
//                            'q_7f0' => ['bind' => 'question', 'type' => 'scale', 'value' => 'na,0,1,2,3,4,5'],
//                            'q_8fc' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
//                            'q_947' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
//                            'f_005' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
//                            'f_116' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
//                            'f_241' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Alert,не Alert'],
//                            'f_39e' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,было,не было'],
//                            'f_46a' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
//                            'f_563' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,перенос'],
//                            'f_6fb' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
//                            'f_7af' => ['bind' => 'custom_field', 'type' => 'text', 'value' => null],
//                            'f_8e6' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,было,не было'],
//                            'f_9ec' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Конкурент упоминался,Конкурент не упоминался'],
//                            'f_10e5' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
//                            'f_11e5' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,было,не было'],
//                            'f_1207' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'Клиент'],
//                            'f_13c2' => ['bind' => 'custom_field', 'type' => 'integer', 'value' => null],
//                            'f_14de' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Соответствует,Не соответствует'],
//                            'f_151a' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
//                            'f_165d' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Недовольство было,Недовольства не было'],
//                            'f_17fe' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na,Недовольство было,Недовольства не было'],
//                            'f_188a' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'na,Да,Нет'],
//                            'f_1944' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na, звонок низкий,звонок средний,звонок высокий'],
//                            'f_2058' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'na, было,не было']
//                        ],
//                        'questions_count' => 10
//                    ]
//                ]
//            ]
//        ];

        $this->messageBus->dispatch(new AnalysisMessage($message));
        $output->writeln('Сообщение отправлено в очередь2');

        return Command::SUCCESS;
    }
} 