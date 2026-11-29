<?php
declare(strict_types=1);

namespace App\Services;

final class OllamaQuizGenerator
{
    public function generate(string $targetDate, array $avoidQuestions, array $referenceQuestions): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('A extensão cURL do PHP precisa estar ativada no XAMPP.');
        }

        $model = getenv('OLLAMA_MODEL') ?: 'qwen3.5:4b';
        $schema = [
            'type' => 'object',
            'properties' => [
                'questions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'pergunta' => ['type' => 'string'],
                            'opcao_a' => ['type' => 'string'],
                            'opcao_b' => ['type' => 'string'],
                            'opcao_c' => ['type' => 'string'],
                            'opcao_d' => ['type' => 'string'],
                            'correta' => ['type' => 'integer', 'enum' => [0, 1, 2, 3]],
                            'fonte' => ['type' => 'string'],
                        ],
                        'required' => ['pergunta', 'opcao_a', 'opcao_b', 'opcao_c', 'opcao_d', 'correta', 'fonte'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['questions'],
            'additionalProperties' => false,
        ];

        $body = [
            'model' => $model,
            'stream' => false,
            // O Qwen3.5 pode gastar o limite de saída em raciocínio interno e deixar
            // message.content vazio. O gerador só precisa do JSON final.
            'think' => false,
            'format' => $schema,
            'options' => [
                'temperature' => 0,
                'num_ctx' => 8192,
                'num_predict' => 3500,
            ],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Crie perguntas educativas em português brasileiro para estudantes do ensino médio sobre história e diversidade étnico-racial do Brasil. Use apenas os fatos apresentados nas perguntas de referência e associe cada pergunta nova à fonte da referência que sustenta o fato. Não invente fatos nem URLs. Cada pergunta deve ter quatro alternativas plausíveis e exatamente uma resposta correta. Não repita enunciados da lista de exclusão. A saída precisa obedecer ao esquema JSON.',
                ],
                [
                    'role' => 'user',
                    'content' => "Prepare exatamente 10 perguntas para o quiz de {$targetDate}. Em correta, use 0 para A, 1 para B, 2 para C ou 3 para D. Associe a fonte HTTPS de cada nova pergunta à referência correspondente abaixo.\nREFERÊNCIAS E FONTES:\n" . json_encode($referenceQuestions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nPERGUNTAS PARA NÃO REPETIR:\n" . json_encode($avoidQuestions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ],
        ];

        $curl = curl_init('http://127.0.0.1:11434/api/chat');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 900,
        ]);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($raw === false) {
            throw new \RuntimeException('Não consegui conectar ao Ollama local. Confirme que ele está aberto. ' . $curlError);
        }

        $response = json_decode($raw, true);
        if ($status < 200 || $status >= 300) {
            $message = $response['error'] ?? ('HTTP ' . $status);
            throw new \RuntimeException('O Ollama recusou a solicitação: ' . $message);
        }

        $text = $response['message']['content'] ?? '';
        if (trim((string)$text) === '' && !empty($response['message']['thinking'])) {
            $text = $response['message']['thinking'];
        }
        if (!is_string($text)) {
            $text = json_encode($text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        $result = json_decode($text, true);
        if (!is_array($result)) {
            // Alguns modelos acrescentam cercas Markdown apesar do formato JSON solicitado.
            $clean = preg_replace('/^\s*```(?:json)?\s*|\s*```\s*$/i', '', trim($text));
            $result = json_decode((string)$clean, true);
        }
        if (!is_array($result)) {
            $start = strpos($text, '{');
            $end = strrpos($text, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $result = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        $questions = null;
        if (is_array($result)) {
            foreach (['questions', 'perguntas', 'quiz', 'itens'] as $key) {
                if (isset($result[$key]) && is_array($result[$key])) {
                    $questions = $result[$key];
                    break;
                }
            }
            if ($questions === null && array_is_list($result)) {
                $questions = $result;
            }
        }

        if (!is_array($questions)) {
            $excerpt = preg_replace('/\s+/', ' ', trim($text));
            $excerpt = mb_substr((string)$excerpt, 0, 350, 'UTF-8');
            $details = 'done_reason=' . (string)($response['done_reason'] ?? 'desconhecido');
            $messageFields = is_array($response['message'] ?? null) ? implode(',', array_keys($response['message'])) : 'nenhum';
            throw new \RuntimeException('O Ollama não retornou a lista JSON esperada (' . $details . '; campos=' . $messageFields . '). Resposta recebida: ' . ($excerpt !== '' ? $excerpt : '[vazia]'));
        }

        return array_map(static function (array $question): array {
            $options = $question['opcoes'] ?? $question['options'] ?? null;
            $correct = $question['correta'] ?? $question['correct'] ?? $question['resposta_correta'] ?? null;
            if (is_array($options)) {
                $question['opcao_a'] ??= $options[0] ?? '';
                $question['opcao_b'] ??= $options[1] ?? '';
                $question['opcao_c'] ??= $options[2] ?? '';
                $question['opcao_d'] ??= $options[3] ?? '';
            }
            $question['pergunta'] ??= $question['question'] ?? '';
            $question['fonte'] ??= $question['source'] ?? '';
            if (is_string($correct) && preg_match('/^[A-D]$/i', trim($correct))) {
                $correct = ord(strtoupper(trim($correct))) - ord('A');
            }
            $question['correta'] = $correct;
            return $question;
        }, $questions);
    }
}
