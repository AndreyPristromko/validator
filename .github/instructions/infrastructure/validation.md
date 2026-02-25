
# Валидация
## Получение данных
Саммарайз отправляет один (в случае повторной отправки) или несколько критериев в Qolio-AI-Validation (АСИНХРОННО) POST на `/api/ai-callback`. 

Контроллер `AIEvaluationController::handleAICallback()` получает JSON данные из запроса и помещает их в очередь сообщений через `MessageBusInterface` в виде `AICallbackMessage`. Это обеспечивает асинхронную обработку - контроллер сразу возвращает статус 202 (accepted), а фактическая обработка происходит в фоновом режиме через message handler.

Пример одного критерия : 
```json 
{
	"model": "gpt-4o",
	"tokens": 14890,
	"code": 200,
	"message": {
		"q_12sdfdsfsd_12czdfsdfd": {
			"answer": "4",
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."
		}
	},
	"id": "thread_yheO2QxLItnYkwZqkGOcdMKx",
	"prompt_tokens": 14759,
	"completion_tokens": 131,
	"speech_id": "t_668d46ee924d4",
	"call_creation_date": null,
	"source_metadata": {
		"analyze_job_id": "cecd4084-fde8-4551-a82e-b2b6e240614d",
		"communication_id": "61af0dd2-332d-4c19-a966-4e212ed717b5",
		"request_id": "req_6891d2681715c_d3356c34",
		"interaction_id": "interaction_12345",
		"organization_id": "org_67890",
		"checklist_id": "checklist_abc",
		"custom_fields_id": "cf_xyz"
	}
}
```
Пример нескольких критериев:
```json 
{
	"model": "gpt-4o",
	"tokens": 14890,
	"code": 200,
	"message": {
		"q_12sdfdsfsd_12czdfsdfd": {
			"answer": "4",
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."
		},
		"q_34rgfdgsdfg_34czdfsdfd": {
			"answer": "5",
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."
		},
		"f_56sgfsgfg_56czdfsdfd": {
			"answer": "4"
		},
		"q_78sdfdsfsd_78czdfsdfd": {
			"answer": "3",
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."
		}
	},
	"id": "thread_yheO2QxLItnYkwZqkGOcdMKx",
	"prompt_tokens": 14759,
	"completion_tokens": 131,
	"speech_id": "t_668d46ee924d4",
	"call_creation_date": null,
	"source_metadata": {
		"analyze_job_id": "cecd4084-fde8-4551-a82e-b2b6e240614d",
		"communication_id": "61af0dd2-332d-4c19-a966-4e212ed717b5",
		"request_id": "req_6891d2681715c_d3356c34",
		"interaction_id": "interaction_12345",
		"organization_id": "org_67890",
		"checklist_id": "checklist_abc",
		"custom_fields_id": "cf_xyz"
	}
}
```
	*q_78sdfdsfsd_78czdfsdfd - лишь пример, prompt_id формируется по принципу: q_[id чеклиста\кастом поля]_[id анализ джобы] 
## Первичная валидация

Первичная валидация происходит в `AICallbackService::handle()` и включает следующие этапы:

### 1. Создание и валидация DTO
В методе `validateDto()` создается DTO `AnalysisData` из входящих данных с правилами валидации:
- `code`: обязательно и число
- `message`: обязательно, массив и должно содержать хотя бы один ключ
- `id`: строка
- `speech_id`: строка  
- `source_metadata`: обязательно, массив, и содержать следующие ключи:
  - `analyze_job_id`: обязательно, строка
  - `communication_id`: обязательно, строка
  - `request_id`: обязательно, строка
  - `interaction_id`: обязательно
  - `organization_id`: обязательно
  - `checklist_id`: обязательно
  - `custom_fields_id`: обязательно

Если валидация не пройдена, ошибки логируются и обработка прекращается.

### 2. Поиск коммуникации
В методе `findCommunication()` по `communication_id` из `source_metadata` ищется соответствующая коммуникация в базе данных. Если коммуникация не найдена, ошибка логируется и обработка прекращается.

### 3. Проверка кода ответа
В методе `isCodeSuccess()` проверяется поле `code`:
- **403** → устанавливается reason `analyze_limit_error`, вызывается `handleInvalidCode()`
- **!= 200** → устанавливается reason `analyze_error`, вызывается `handleInvalidCode()`  
- **200** → устанавливается reason `analyzed`, продолжается обработка

При ошибочных кодах:
- Устанавливается `reason` для Communication (`analyze_limit_error` или `analyze_error`)
- Статус всех критериев меняется на `ai_failed` через `DatabaseService::setAllCriteriaFailed()`
- Применяется transition `AI_CALLBACK_PROCESSING_FAILED` к Communication
- Обработка прекращается (отправка в qolio-backend происходит позже через стандартный flow)

### 4. Валидация поля message
В методе `validateMessageField()` проверяется:
- `message` должно быть массивом
- Первый ключ должен начинаться с `q_` или `f_` (валидный prompt_id)

При ошибке валидации:
- Communication получает reason `validation_error`
- Вызывается `handleInvalidMessage()`:
  - Статус всех критериев меняется на `ai_failed`
  - Применяется transition `AI_CALLBACK_PROCESSING_FAILED` к Communication

### 5. Получение всех критериев
В методе `getCriteriaCache()` получаем все критерии из бд одним запросом.

### 6. Разделение и обработка критериев
В методе `separateCriteriaFromMessage()`:
- Если в `message` один критерий - обрабатывается как есть
- Если несколько критериев - каждый выделяется в отдельный DTO с одним критерием

Для каждого критерия вызывается `handleSingleCriterion()`:

#### Обработка одного критерия:
1. **Валидация prompt_id**: должен начинаться с `q_` или `f_`
2. **Поиск критерия**: по prompt_id в кеше критериев данной коммуникации
3. **Проверка дубликатов**: если у критерия уже есть `ai_response` и статус `ai_validated` или `ai_failed` - критерий пропускается
4. **Обновление критерия**: 
   - Применяется transition `REPORT_AI_SUCCESS`
   - Записывается `ai_response` с полными данными DTO в формате:
   ```php
   $criterion->setAiResponse([
       'code' => $dto->code,
       'message' => $dto->message,
       'id' => $dto->id,
       'speech_id' => $dto->speech_id,
       'source_metadata' => $dto->source_metadata,
   ]);
   ```
**Примечание**: На этом этапе происходит только первичная валидация структуры данных. Содержательная валидация ответа модели (поля answer и comment) происходит позже во время вторичной валидации.

При ошибках на этапах 1-2 вызывается `createErrorCriterion()`:
- Создается новый Criterion с error-префиксами в полях
- prompt_id: оригинальный или сгенерированный с `error_` + uniqid() + random_bytes() если оригинальный невалиден (начинается не с q_ или f_)
- ai_response: записываются все доступные поля (code, message, id, speech_id, source_metadata) в формате JSON, недостающие поля = null
- error_details: записывается тип ошибки ('Невалидный ключ в message' или 'Критерий не найден по ключам')
- остальные поля заполняются заглушками с припиской `error_`
- Устанавливается статус `ai_failed`

Пример такой ошибочной записи:

| id |communication_id  | status |error_details |system_prompt|ai_response| prompt_id |result|$created_at|updated_at|  
|---|---|---|---|---|---|---|---|---|---|
|d2e7ee82-e67d-40c9-926d-07eb6994e6f7| cc9f763a-1dfb-4bc3-939d-eabafb349645 |ai_failed|{"error_type":"Невалидный ключ в message"}|error_system_prompt|{"id":"thread_yheO2QxLItnYkwZqkGOcdMKx","code":200,"message":{"":{"answer":"4"}},"speech_id":"t_668d46ee924d4","source_metadata":{"request_id":"req_6891d2681715c_d3356c34","criterion_id":"fe2c2def-a40b-4058-84b9-936878deebcd","analyze_job_id":"cecd4084-fde8-4551-a82e-b2b6e240614d","communication_id":"61af0dd2-332d-4c19-a966-4e212ed717b5"}}|error_68a4485d54423_a83ca04c|null|2025-09-01T12:00:00Z|2025-09-01T12:00:00Z|

### 6. Обработка пропущенных критериев
В методе `isCommunicationAnalysisCompleted()` проверяется завершение анализа всех критериев коммуникации:
- Если критерий не находится в финальном статусе анализа (`AI_VALIDATED`, `AI_FAILED`, `SUBMISSION_INITIATION_FAILED`), вызывается `setMissingCriterionToFailed()`
- Метод `setMissingCriterionToFailed()` устанавливает для пропущенного критерия:
  - `ai_response` с `answer: 'na'` и `comment: 'Критерий не пришел в ответе от AI'`
  - Статус `AI_FAILED`

### 7. Сохранение и финализация
- Измененные критерии сохраняются батчем через `DatabaseService::saveAll()`
- Проверяется завершение анализа всех критериев через `isCommunicationAnalysisCompleted()`
- При завершении всех критериев вызывается `finalizeCommunicationAnalysis()`:
  - Применяется transition `ALL_CRITERIA_FINALIZED`
  - Отправляется сообщение для дальнейшей обработки через `ProcessCommunicationMessageService`

**Пример успешной записи после первичной валидации:**

| id |communication_id  | status |error_details |system_prompt|ai_response| prompt_id |result |$created_at|updated_at|  
|---|---|---|---|---|---|---|---|---|---|
|d2e7ee82-e67d-40c9-926d-07eb6994e6f7| 61af0dd2-332d-4c19-a966-4e212ed717b5 |ai_validated|null|нет под рукой реального примера|{"id":"thread_yheO2QxLItnYkwZqkGOcdMKx","code":200,"message": {"q_56dfsdgergfg_56fhdgdghgf":{"answer":"4","comment":"Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."},"speech_id":"t_668d46ee924d4","source_metadata":{"request_id":"req_6891d2681715c_d3356c34","criterion_id":"fe2c2def-a40b-4058-84b9-936878deebcd","analyze_job_id":"cecd4084-fde8-4551-a82e-b2b6e240614d", "communication_id":"61af0dd2-332d-4c19-a966-4e212ed717b5"}}|q_56dfsdgergfg_56fhdgdghgf|null|2025-09-01T12:00:00Z|2025-09-01T12:00:00Z|

*Поля "нет под рукой реального примера" заполняются до отправки в саммарайз*
	
## Вторичная валидация

Вторичная валидация происходит в `AIResultValidationService` и включает следующие этапы:

### 1. Обработка критериев по статусам
В методе `validateCriterion()` для каждого критерия проверяется его текущий статус:

- **`AI_VALIDATED`** → вызывается `validateAnalysisResult()` для содержательной валидации
- **`AI_FAILED`** → также вызывается `validateAnalysisResult()` для попытки валидации (с прямой установкой статуса вместо workflow transition)
- **`SUBMISSION_INITIATION_FAILED`** → TODO: планируется ретрай-логика (повторная отправка на анализ)
- **Другие статусы** → логируется предупреждение о неожиданном статусе

### 2. Валидация формата ответа
В методе `validateAnalysisResult()` создается DTO `AIResponseValidation` из `ai_response` критерия с правилами валидации:
- `message`: обязательно, внутри:
  - `answer`: обязательно, не может быть null, не может быть пустой строкой  
  - `comment`: должно быть строкой

Если валидация формата не пройдена:
- Применяется transition `VALIDATION_AI_RESPONSE_FORMAT_ERROR`
- Критерий переходит в статус ошибки формата
- Обработка критерия завершается

### 3. Валидация логики ответа по правилам
Из таблицы `validation_jobs` через метод `getAnswerRulesForCriterion()` извлекаются правила валидации для данного `prompt_id`. 

Если правила найдены, выполняется валидация по типу:
- **`scale`** → `validateScaleChoice()` - проверяет, что ответ numeric и содержится в списке допустимых значений
- **`string`** → `validateString()` - проверяет, что ответ является строкой
- **`option`/`boolean`** → `validateTextChoice()` - проверяет, что ответ содержится в списке допустимых значений (регистронезависимо)
- **`text`** → всегда валиден (true)
- **`integer`** → `validateInteger()` - проверяет, что ответ является числом и целый
- **`select`** → `validateSelectChoice()` - проверяет, что ответ является одним из допустимых значений (регистронезависимо, с trim)
- **`multi_select`** → `validateMultiSelectChoice()` - проверяет, что все значения ответа (разделенные запятой) содержатся в списке допустимых значений

Если правила не найдены:
- Проверяется, что answer не равен пустой строке или 'na'
- Если answer === '' или answer === 'na' → ошибка логики

При любой ошибке логики:
- Применяется transition `VALIDATION_AI_RESPONSE_LOGIC_ERROR`
- Критерий переходит в статус логической ошибки
- Обработка критерия завершается

### 4. Валидация поля comment для вопросов
Для критериев с `prompt_id`, начинающимся с `q_`:
- Проверяется наличие ключа `comment` в данных ответа
- Проверяется, что comment является непустой строкой

При ошибке:
- Применяется transition `VALIDATION_AI_RESPONSE_LOGIC_ERROR`
- Критерий переходится в статус логической ошибки

### 5. Успешная валидация
Если все проверки пройдены:
- Применяется transition `VALIDATION_AI_RESPONSE_SUCCESS`
- Критерий переходит в статус `validation_succeeded`

### 6. Агрегация результатов
В методе `aggregateCriterion()` устанавливается поле `result` для каждого критерия:
- **Статусы ошибок** При любой ошибке → `result = 'N/A'`
- **`VALIDATION_SUCCEEDED`** → `result = 'SUCCESS'`

### 7. Проверка завершения валидации
Метод `isCommunicationValidationCompleted()` проверяет, что все критерии коммуникации находятся в финальных статусах валидации (из `CriterionStatus::validationFinalStatuses()`).

**Примеры validation rules:**
```json 
{  
  "questions_count": 2,  
  "answer_rules": {  
	  "q_12sdfdsfsd_12czdfsdfdg": {  
		  "type": "scale",  
		  "value": "1,2,3,4,5",  
		  "bind": "question"  
	  },  
	  "q_34zdgsdgsfdgsf_34zvcxvcv": {  
		  "type": "scale",  
		  "value": "1,2,3,4,5",  
		  "bind": "question"  
	  },  
	  "f_0f6": {  
		  "type": "boolean",  
		  "value": "\u0434\u0430,\u043d\u0435\u0442,true,false,1,0",  
		  "bind": "custom_field"  
	  },  
	  "q_56dfsdgergfg_56fhdgdghgf": {  
		  "type": "scale",  
		  "value": "1,2,3,4,5",  
		  "bind": "question"  
	  },  
	  "f_78dfghdghgf_78fhbgdbgd": {  
		  "type": "scale",  
		  "value": "1,2,3,4,5",  
		  "bind": "question"  
	  },  
	  "q_90rsyttehtedh_90fsdgdgfd": {  
		  "type": "scale",  
		  "value": "1,2,3,4,5",  
		  "bind": "question"  
	  }  
   }
}
```

**Пример успешной записи после вторичной валидации:**

| id |communication_id  | status |error_details |system_prompt|ai_response| prompt_id |result |created_at|updated_at|  
|---|---|---|---|---|---|---|---|---|---|
|d2e7ee82-e67d-40c9-926d-07eb6994e6f7| 61af0dd2-332d-4c19-a966-4e212ed717b5 |validation_succeeded|null|нет под рукой реального примера|{"id":"thread_yheO2QxLItnYkwZqkGOcdMKx","code":200,"message": {"q_56dfsdgergfg_56fhdgdghgf":{"answer":"4","comment":"Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."},"speech_id":"t_668d46ee924d4","source_metadata":{"request_id":"req_6891d2681715c_d3356c34","criterion_id":"fe2c2def-a40b-4058-84b9-936878deebcd","analyze_job_id":"cecd4084-fde8-4551-a82e-b2b6e240614d", "communication_id":"61af0dd2-332d-4c19-a966-4e212ed717b5"}}|q_56dfsdgergfg_56fhdgdghgf|SUCCESS|2025-09-01T12:00:00Z|2025-09-01T12:00:00Z|

**Пример записи с ошибкой логики:**

| id |communication_id  | status |error_details |system_prompt|ai_response| prompt_id |result |created_at|updated_at|  
|---|---|---|---|---|---|---|---|---|---|
|d2e7ee82-e67d-40c9-926d-07eb6994e6f7| 61af0dd2-332d-4c19-a966-4e212ed717b5 |validation_failed_logic|null|нет под рукой реального примера|{"id":"thread_yheO2QxLItnYkwZqkGOcdMKx","code":200,"message": {"q_56dfsdgergfg_56fhdgdghgf":{"answer":"Да","comment":"Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля."},"speech_id":"t_668d46ee924d4","source_metadata":{"request_id":"req_6891d2681715c_d3356c34","criterion_id":"fe2c2def-a40b-4058-84b9-936878deebcd","analyze_job_id":"cecd4084-fde8-4551-a82e-b2b6e240614d", "communication_id":"61af0dd2-332d-4c19-a966-4e212ed717b5"}}|q_56dfsdgergfg_56fhdgdghgf|N/A|2025-09-01T12:00:00Z|2025-09-01T12:00:00Z|

## Отправка в qolio-backend
Формирование запроса и отправка происходит в `QolioBackendNotifierService`. 

### Проверка reason коммуникации
Если `reason` коммуникации не равен `analyzed`, вызывается `sendErrorStatus()`:
- Формируется упрощенный payload только со статусом и source_metadata
- Отправляется на `/api/v3/ai_evaluation/evaluation_callback`
- Также отправляется на `workerCallbackUrl` с `status`, `interaction_id` и `job_id`

### Основной процесс отправки

1. По communication_id находятся все критерии у коммуникации

2. Проверяется, все ли критерии имеют `result = 'N/A'`:
   - Если да → устанавливается `reason = 'validation_error'` 

 
2. Формируется payload и добавляется к нему source_metadata из первого критерия. Каждму критерию добавляется поле 'used_for_scoring':
	- "used_for_scoring" : true - если критерий прошел первичную и вторичную валидацию без ошибок
	- "used_for_scoring" : false - если валидация завершилась с ошибкой
    - Добавляем статус коммуникации

Пример тела запроса: 
```json 
{
	"message": { 
		"q_56dfsdgergfg_56fhdgdghgf": { 
			"answer": "4", 
			"comment": "N/A", 
			"used_for_scoring": false 
		}, 
		"f_78dfghdghgf_78fhbgdbgd": { 
			"answer": "4", 
			"used_for_scoring": true 
		}, 
		"q_90rsyttehtedh_90fsdgdgfd": { 
			"answer": "N/A", 
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля.", 
			"used_for_scoring": false 
		}, 
		"q_12sdfdsfsd_12czdfsdfdg": { 
			"answer": "4", 
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля.", 
			"used_for_scoring": true 
		}, 
		"q_34zdgsdgsfdgsf_34zvcxvcv": { 
			"answer": "да", 
			"comment": "Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании. В качестве улучшения рекомендуется информировать клиентов о возможности самостоятельно проверять и изменять информацию о заказе через приложение для большего удобства и самоконтроля.", 
			"used_for_scoring": false 
		} 
	}, 
  	"status": "analyzed",
	"source_metadata": { 
		"request_id": "req_6891d2681715c_d3356c34",
		"analyze_job_id": "cecd4084-fde8-4551-a82e-b2b6e240614d", 
		"communication_id": "61af0dd2-332d-4c19-a966-4e212ed717b5" 
	} 
}
```
Если у критерия отсутствовало какое либо поле, для сохранения структуры payload это поле заполняется N/A.

### 3. Проверка статуса ai_evaluation_failed
Если все ответы по критериям (как Q, так и F) имеют answer = 'N/A' или 'na':
- Устанавливается `reason = 'ai_evaluation_failed'`

### 4. Отправка на два endpoint-а
После формирования payload производится отправка:
1. **Основной endpoint**: `POST /api/v3/ai_evaluation/evaluation_callback` с полным payload
2. **Worker callback**: `POST {workerCallbackUrl}` с упрощенными данными:
```json
{
    "status": "analyzed",
    "interaction_id": "interaction_12345",
    "job_id": "cecd4084-fde8-4551-a82e-b2b6e240614d"
}
```

### 5. Завершение обработки
- При успешной отправке применяется transition `QOLIO_NOTIFICATION_SUCCEEDED`
- При ошибке отправки применяется transition `QOLIO_NOTIFICATION_FAILED`
- Проверяется завершение ValidationJob через `isValidationJobProcessingCompleted()`:
  - Если все коммуникации в финальных статусах → ValidationJob переводится в статус `FINISHED`

