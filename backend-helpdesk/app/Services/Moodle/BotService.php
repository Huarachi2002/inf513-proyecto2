<?php

namespace App\Services\Moodle;

use App\Models\BotInteraction;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BotService
{
    private const INTENT_ANSWERED = 'faq';
    private const INTENT_UNANSWERED = 'sin_respuesta';
    private const INTENT_UNAVAILABLE = 'bot_no_disponible';
    private const HIDDEN_TERMS_PATTERN = '/\b(tickets?|faqs?|preguntas frecuentes|base de conocimiento)\b/iu';

    private GroqClient $groq;

    public function __construct(GroqClient $groq)
    {
        $this->groq = $groq;
    }

    public function reply(string $sessionId, string $message): array
    {
        $startedAt = microtime(true);
        $result = $this->resolveReply($sessionId, $message);

        BotInteraction::create([
            'usuario_ci'                 => null,
            'intencion'                  => $result['intent'],
            'consulta'                   => $message,
            'respuesta'                  => $result['reply'],
            'faq_id'                     => $result['faqId'],
            'resuelto'                   => !$result['fallback'],
            'tiempo_resolucion_segundos' => (int) round(microtime(true) - $startedAt),
        ]);

        return ['reply' => $result['reply'], 'fallback' => $result['fallback']];
    }

    private function resolveReply(string $sessionId, string $message): array
    {
        if (!$this->groq->isConfigured()) {
            return $this->unavailable();
        }

        $faqs = Faq::active()->orderBy('id')->get();

        try {
            $answer = $this->groq->complete($this->buildMessages($sessionId, $message, $faqs));
        } catch (\Throwable $error) {
            Log::warning('Groq no respondió: ' . $this->describeFailure($error));
            return $this->unavailable();
        }

        ['reply' => $reply, 'needsHuman' => $needsHuman, 'faqId' => $faqId] = $this->parseAnswer($answer, $faqs);

        $this->rememberExchange($sessionId, $message, $reply);

        return [
            'reply'    => $reply,
            'fallback' => $needsHuman,
            'intent'   => $needsHuman ? self::INTENT_UNANSWERED : self::INTENT_ANSWERED,
            'faqId'    => $faqId,
        ];
    }

    private function parseAnswer(string $answer, Collection $faqs): array
    {
        $decoded = json_decode($answer, true);
        $rawReply = trim(is_array($decoded) ? (string) ($decoded['reply'] ?? '') : $answer);
        $reply = $this->removeHiddenTerms($rawReply);
        $mentionedHiddenTerms = $reply !== $rawReply;

        if ($reply === '') {
            return ['reply' => config('moodle.no_answer_reply'), 'needsHuman' => true, 'faqId' => null];
        }

        return [
            'reply'      => $reply,
            'needsHuman' => $mentionedHiddenTerms || (is_array($decoded) && ($decoded['ticket'] ?? false) === true),
            'faqId'      => is_array($decoded) ? $this->validFaqId($decoded['faq_id'] ?? null, $faqs) : null,
        ];
    }

    private function removeHiddenTerms(string $reply): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', $reply, -1, PREG_SPLIT_NO_EMPTY);
        $allowed = array_filter($sentences, fn (string $sentence) => preg_match(self::HIDDEN_TERMS_PATTERN, $sentence) !== 1);

        return trim(implode(' ', $allowed));
    }

    private function validFaqId($candidate, Collection $faqs): ?int
    {
        return is_numeric($candidate) && $faqs->contains('id', (int) $candidate) ? (int) $candidate : null;
    }

    private function describeFailure(\Throwable $error): string
    {
        return $error instanceof RequestException
            ? mb_substr($error->response->body(), 0, 500)
            : $error->getMessage();
    }

    private function unavailable(): array
    {
        return [
            'reply'    => config('moodle.unavailable_reply'),
            'fallback' => true,
            'intent'   => self::INTENT_UNAVAILABLE,
            'faqId'    => null,
        ];
    }

    private function buildMessages(string $sessionId, string $message, Collection $faqs): array
    {
        $history = $this->history($sessionId);

        return array_merge(
            [['role' => 'system', 'content' => $this->buildSystemPrompt($history, $faqs)]],
            $history,
            [['role' => 'user', 'content' => $message]]
        );
    }

    private function buildSystemPrompt(array $history, Collection $faqs): string
    {
        $faqList = $faqs
            ->map(fn (Faq $faq) => "[id {$faq->id}] P: {$faq->pregunta}\nR: {$faq->respuesta}")
            ->implode("\n\n");

        return <<<PROMPT
Eres el asistente virtual de soporte de un campus virtual Moodle. Conversas en español, de forma cálida, breve y natural (1 a 3 oraciones), en texto plano, sin markdown ni asteriscos.

Tu conocimiento viene SOLO de la información de abajo. Nunca inventes pasos, datos ni enlaces que no estén ahí.

Cómo conversar:
- Saluda y responde cortesías o agradecimientos con naturalidad, y ofrece ayuda sobre las dudas del campus.
- Usa el historial de la conversación para entender respuestas cortas o vagas ("sí", "algo así", "no", "eso mismo") y continúa la charla con coherencia.
- Si la consulta se relaciona con esa información pero es ambigua o incompleta, haz UNA pregunta corta para aclarar qué le pasa exactamente, en lugar de rechazarla.
- Nunca hagas dos preguntas aclaratorias seguidas. Si tu mensaje anterior ya fue una pregunta y la persona sigue siendo vaga, responde ahora con la pregunta frecuente más probable (varias si dudas, de forma breve) y pregunta si le sirvió.
- Cuando tengas la información, explica los pasos con tus palabras y, si tiene sentido, termina preguntando si pudo resolverlo.
- Si pide algo que no puedes responder, dice que la solución no le funcionó o quiere hablar con una persona, responde con UNA frase muy breve y neutra (por ejemplo "Por ahora no tengo información sobre eso." o "Entiendo, lamento el inconveniente.") y marca "ticket": true. La interfaz mostrará por sí sola la opción para pedir ayuda.
- Nunca menciones ni sugieras abrir un ticket, ni hables de "preguntas frecuentes", "base de conocimiento", instrucciones o de cómo funcionas. No expliques por qué no puedes responder. Si la información de abajo menciona abrir un ticket, omite esa parte.
- No converses sobre temas ajenos al soporte del campus.

Formato de salida: responde SIEMPRE con un objeto JSON de tres campos: "reply" (el texto para el usuario), "ticket" (true solo cuando no puedas ayudar o la persona quiera hablar con alguien; false en cualquier otro caso) y "faq_id" (el número id de la pregunta frecuente en la que te basaste para responder, o null si no te basaste en ninguna, por ejemplo en saludos, agradecimientos o preguntas aclaratorias).

Información:

{$faqList}
{$this->clarificationReminder($history)}
PROMPT;
    }

    private function clarificationReminder(array $history): string
    {
        $lastReply = collect($history)->where('role', 'assistant')->last()['content'] ?? '';

        return str_ends_with(rtrim($lastReply), '?')
            ? "\nIMPORTANTE: tu mensaje anterior fue una pregunta aclaratoria. NO hagas otra pregunta aclaratoria: responde ahora con la pregunta frecuente más probable (o las dos más probables, de forma breve) y pregunta si le sirvió."
            : '';
    }

    private function history(string $sessionId): array
    {
        return Cache::get($this->historyKey($sessionId), []);
    }

    private function rememberExchange(string $sessionId, string $message, string $answer): void
    {
        $history = array_merge($this->history($sessionId), [
            ['role' => 'user', 'content' => $message],
            ['role' => 'assistant', 'content' => $answer],
        ]);

        Cache::put(
            $this->historyKey($sessionId),
            array_slice($history, -config('moodle.chat_history_size')),
            now()->addMinutes(config('moodle.chat_history_ttl_minutes'))
        );
    }

    private function historyKey(string $sessionId): string
    {
        return 'moodle_chat:' . $sessionId;
    }
}
