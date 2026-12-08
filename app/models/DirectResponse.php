<?php

namespace app\models;
use app\models\ai\ConnectionHandler;
use app\models\ai\OpenAI;

class DirectResponse {

	public $responseData;

	public function __construct() {}

	private function create_ai() {
		$modelData = AIMODELS[array_key_first(AIMODELS)];
		$connection = new ConnectionHandler(CHATGPTKEY);
		$ai = new OpenAI($connection);

		if (($modelData['provider'] ?? null) === 'azure') {
			$connection->set_api_key(AZUREKEY);
			$connection->set_api_path($modelData['url']);
		}

		if (($modelData['provider'] ?? null) === 'ollama') {
			$connection->set_api_key(null);
			$connection->useOllamaNormalization = true;
			$ai->uses_stateful_responses = false;
		}

		$ai->model = $modelData['apiname'];
		$ai->reasoning = $modelData['reasoning'] ?? null;
		$ai->add_toolhandler(new AiToolingHandler());

		return $ai;
	}

	public function resolve($prompt, $query = null) {

		if (is_numeric($prompt)) {
			return $this->with_prompt_ID($prompt, $query);
		}

		else {
			return $this->text_prompt($prompt, $query);
		}
	}

	public function cleanup_raw_response($raw) {
		$out = [];
		$out['response_id'] = $raw['id'] ?? null;
		$out['model'] = $raw['model'] ?? null;
		$out['reasoning'] = $raw['reasoning']['effort'] ?? null;
		$out['timestamp'] = $raw['completed_at'] ?? null;
		$out['latency'] = round((microtime(true)-APP_START)*1000);
		$out['input_tokens'] = $raw['usage']['input_tokens'] ?? null;
		$out['output_tokens'] = $raw['usage']['output_tokens'] ?? null;
		return $out;
	}

	public function text_prompt($prompt, $query = null) {

		$ai = $this->create_ai();

		if (empty($query)) {
			$ai->add_message($prompt);
		}

		else {
			$ai->add_message($prompt, 'system');
			$ai->add_message($query);
		}

		if (session_status() === PHP_SESSION_ACTIVE) {session_write_close();}
		$output =  $ai->resolve();
		$this->responseData = $this->cleanup_raw_response($ai->lastResponseRaw);

		return $output;
	}

	public function with_prompt_ID($promptID, $query = null) {

		$ai = $this->create_ai();
		//$ai->tools->use('date');

		$prompts = new Prompts();
		$prompt = $prompts->get_for_api($promptID);
		$ai->add_message($prompt['content'],'system');

		$tools = json_decode($prompt['tools'] ?? '',1);
		foreach ($tools as $tool) {
			if (!empty($tool)) {$ai->tools->use($tool);}
		}

		if (!empty($prompt['knowledges'])) {
			foreach ($prompt['knowledges'] as $knowledge) {$ai->add_message($knowledge, 'system');}
		}
	
		if (isset($prompt['withdate']) && $prompt['withdate']) {
			$ai->add_message('Aktuelles Datum: ' . date('Y-m-d H:i'), 'system');
		}

		if (!empty($query)) {
			$ai->add_message($query);
		}

		if (!empty($prompt['afterthought'])) {$ai->add_message($prompt['afterthought'], 'system');}

		if (session_status() === PHP_SESSION_ACTIVE) {session_write_close();}
		$output =  $ai->resolve();
		$this->responseData = $this->cleanup_raw_response($ai->lastResponseRaw);
		
		return $output;
	}

}
