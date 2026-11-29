<?php
declare(strict_types=1);

use App\Models\Database;
use App\Services\OllamaQuizGenerator;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este arquivo só pode ser executado pelo terminal.\n");
}

require __DIR__ . '/../app/Models/Database.php';
require __DIR__ . '/../app/Services/OllamaQuizGenerator.php';

$log = static function (string $message): void {
    $line = '[' . (new DateTimeImmutable('now', new DateTimeZone('America/Bahia')))->format('Y-m-d H:i:s') . '] ' . $message;
    echo $line . PHP_EOL;
    error_log($line . PHP_EOL, 3, __DIR__ . '/../storage/quiz_ia.log');
};

try {
    $targetDate = (new DateTimeImmutable('tomorrow', new DateTimeZone('America/Bahia')))->format('Y-m-d');
    foreach (array_slice($argv, 1) as $argument) {
        if (str_starts_with($argument, '--date=')) {
            $candidate = substr($argument, 7);
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $candidate, new DateTimeZone('America/Bahia'));
            if (!$parsed || $parsed->format('Y-m-d') !== $candidate) {
                throw new InvalidArgumentException('Use uma data válida no formato --date=AAAA-MM-DD.');
            }
            $targetDate = $candidate;
        }
    }

    $db = Database::connect();
    $existing = $db->prepare('SELECT COUNT(*) FROM Quiz WHERE data_geracao=?');
    $existing->execute([$targetDate]);
    if ((int)$existing->fetchColumn() > 0) {
        $log("Já existe um lote de perguntas para {$targetDate}; nada foi gerado para evitar duplicação.");
        exit(0);
    }

    $recent = $db->query('SELECT pergunta FROM Quiz ORDER BY criado_em DESC LIMIT 20')->fetchAll(PDO::FETCH_COLUMN);
    $recent = array_map(static fn($question): string => mb_substr((string)$question, 0, 160, 'UTF-8'), $recent);
    $references = $db->query(
        "SELECT pergunta,
                CASE correta WHEN 0 THEN opcao_a WHEN 1 THEN opcao_b WHEN 2 THEN opcao_c ELSE opcao_d END AS resposta,
                fonte
         FROM Quiz
         WHERE publicado=1 AND fonte IS NOT NULL AND fonte LIKE 'https://%'
         ORDER BY id_quiz DESC LIMIT 12"
    )->fetchAll();
    if (count($references) < 1) {
        throw new RuntimeException('Não há fontes HTTPS cadastradas no banco. Execute as migrações do quiz primeiro.');
    }

    $generator = new OllamaQuizGenerator();
    $questions = $generator->generate($targetDate, $recent, $references);
    if (count($questions) < 1) {
        throw new RuntimeException('A IA não gerou perguntas válidas; nenhum dado foi salvo.');
    }
    $questions = array_slice($questions, 0, 10);

    $autoPublish = getenv('NEXOS_AI_AUTO_PUBLISH') === '1' ? 1 : 0;
    $seen = [];
    $newQuestions = [];
    $duplicate = $db->prepare('SELECT 1 FROM Quiz WHERE LOWER(pergunta)=LOWER(?) LIMIT 1');
    foreach ($questions as $index => $question) {
        $required = ['pergunta', 'opcao_a', 'opcao_b', 'opcao_c', 'opcao_d', 'correta', 'fonte'];
        foreach ($required as $field) {
            if (!array_key_exists($field, $question)) {
                throw new RuntimeException('A pergunta ' . ($index + 1) . ' está sem o campo ' . $field . '.');
            }
        }

        $text = trim((string)$question['pergunta']);
        $options = array_map(static fn(string $field): string => trim((string)$question[$field]), ['opcao_a', 'opcao_b', 'opcao_c', 'opcao_d']);
        $source = trim((string)$question['fonte']);
        $correct = filter_var($question['correta'], FILTER_VALIDATE_INT);
        $key = mb_strtolower($text, 'UTF-8');

        // Perguntas repetidas são ignoradas; perguntas novas do mesmo lote continuam.
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $duplicate->execute([$text]);
        if ($duplicate->fetchColumn()) {
            continue;
        }

        if (mb_strlen($text, 'UTF-8') < 10 || mb_strlen($text, 'UTF-8') > 500) {
            throw new RuntimeException('O enunciado ' . ($index + 1) . ' está vazio ou excede 500 caracteres.');
        }
        foreach ($options as $option) {
            if ($option === '' || mb_strlen($option, 'UTF-8') > 300) {
                throw new RuntimeException('A pergunta ' . ($index + 1) . ' tem uma opção inválida.');
            }
        }
        if (count(array_unique(array_map(static fn(string $option): string => mb_strtolower($option, 'UTF-8'), $options))) !== 4) {
            throw new RuntimeException('A pergunta ' . ($index + 1) . ' contém opções repetidas.');
        }
        if ($correct === false || $correct < 0 || $correct > 3) {
            throw new RuntimeException('O índice da resposta correta da pergunta ' . ($index + 1) . ' deve ser de 0 a 3.');
        }
        if (!filter_var($source, FILTER_VALIDATE_URL) || strtolower((string)parse_url($source, PHP_URL_SCHEME)) !== 'https' || mb_strlen($source, 'UTF-8') > 600) {
            throw new RuntimeException('A fonte da pergunta ' . ($index + 1) . ' não é uma URL HTTPS válida.');
        }
        $newQuestions[] = $question;
    }
    $questions = $newQuestions;
    $generatedCount = count($questions);
    if ($generatedCount < 1) {
        throw new RuntimeException('Todas as perguntas geradas já existiam no banco. Tente gerar novamente para outra data.');
    }

    $db->beginTransaction();
    $insert = $db->prepare(
        'INSERT INTO Quiz(pergunta,opcao_a,opcao_b,opcao_c,opcao_d,correta,fonte,publicado,data_geracao)
         VALUES(?,?,?,?,?,?,?,?,?)'
    );
    foreach ($questions as $question) {
        $insert->execute([
            trim((string)$question['pergunta']),
            trim((string)$question['opcao_a']),
            trim((string)$question['opcao_b']),
            trim((string)$question['opcao_c']),
            trim((string)$question['opcao_d']),
            (int)$question['correta'],
            trim((string)$question['fonte']),
            $autoPublish,
            $targetDate,
        ]);
    }
    $db->commit();

    $state = $autoPublish ? 'publicadas automaticamente' : 'salvas como rascunhos para revisão na área administrativa';
    $log("{$generatedCount} pergunta(s) para {$targetDate} foram {$state}. O quiz completa até 10 usando perguntas já publicadas, se necessário.");
    exit(0);
} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    $log('Falha ao gerar o lote: ' . $error->getMessage());
    exit(1);
}
