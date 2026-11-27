<?php

namespace Tests\Feature;

use App\Models\BotInteraction;
use App\Models\Categoria;
use App\Models\Faq;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Moodle\MoodleJwt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoodleApiTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_CI = '9000001';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'moodle.jwt_secret' => 'secreto-de-prueba',
            'groq.api_key'      => 'groq-de-prueba',
        ]);
        Cache::flush();
        $this->seed();
        $this->advanceTicketSequencePastSeededTickets();
    }

    private function advanceTicketSequencePastSeededTickets(): void
    {
        DB::statement("SELECT setval('ticket_codigo_seq', (SELECT COALESCE(MAX(CAST(SUBSTRING(codigo FROM 5) AS INTEGER)), 0) + 1 FROM ticket), false)");
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . app(MoodleJwt::class)->issue(1)];
    }

    private function ticketPayload(array $overrides = []): array
    {
        return array_merge([
            'sessionId'   => 'sesion-1',
            'subject'     => 'Acceso a mi curso',
            'ci'          => self::NEW_CI,
            'firstName'   => 'Ana',
            'lastName'    => 'Perez',
            'email'       => 'ana.perez@example.com',
            'userType'    => 'visitor',
            'priorityId'  => 'medium',
            'categoryIds' => [(string) Categoria::value('id')],
            'description' => 'Me sale un error al iniciar sesión.',
        ], $overrides);
    }

    private function fakeGroqAnswer(string $content): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => $content]]]])]);
    }

    public function test_requests_without_token_are_rejected(): void
    {
        $this->getJson('/api/moodle/priorities')->assertStatus(401);
        $this->getJson('/api/moodle/priorities', ['Authorization' => 'Bearer invalido'])->assertStatus(401);
    }

    public function test_expired_token_is_rejected(): void
    {
        $expired = app(MoodleJwt::class)->issue(-1);

        $this->getJson('/api/moodle/categories', ['Authorization' => 'Bearer ' . $expired])->assertStatus(401);
    }

    public function test_token_signed_with_another_secret_is_rejected(): void
    {
        $token = app(MoodleJwt::class)->issue(1);
        config(['moodle.jwt_secret' => 'otro-secreto']);

        $this->getJson('/api/moodle/categories', ['Authorization' => 'Bearer ' . $token])->assertStatus(401);
    }

    public function test_priorities_and_categories_use_the_plugin_contract(): void
    {
        $this->getJson('/api/moodle/priorities', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('priorities.0.id', 'low')
            ->assertJsonCount(4, 'priorities');

        $this->getJson('/api/moodle/categories', $this->authHeaders())
            ->assertOk()
            ->assertJsonStructure(['categories' => [['id', 'name']]])
            ->assertJsonCount(6, 'categories');
    }

    public function test_ticket_from_unknown_ci_creates_the_requester(): void
    {
        $this->postJson('/api/moodle/tickets', $this->ticketPayload(), $this->authHeaders())
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $requester = User::find(self::NEW_CI);
        $this->assertSame('Ana', $requester->nombre);
        $this->assertSame('Perez', $requester->apellido);
        $this->assertSame('VISITANTE', $requester->rol->nombre);
        $this->assertNull($requester->contrasenia);
        $this->assertFalse($requester->sesion);
        $this->assertSame(self::NEW_CI, Ticket::where('solicitante_ci', self::NEW_CI)->value('solicitante_ci'));
    }

    public function test_requester_role_follows_the_user_type(): void
    {
        $this->postJson('/api/moodle/tickets', $this->ticketPayload(['userType' => 'teacher']), $this->authHeaders())
            ->assertCreated();

        $this->assertSame('DOCENTE', User::find(self::NEW_CI)->rol->nombre);
    }

    public function test_ticket_from_existing_ci_and_matching_email_links_to_that_user_without_changing_it(): void
    {
        $student = User::where('rol_id', \App\Models\Rol::where('nombre', 'ESTUDIANTE')->value('id'))->first();
        $payload = $this->ticketPayload(['ci' => $student->ci, 'firstName' => 'Otro', 'email' => strtoupper($student->correo)]);

        $this->postJson('/api/moodle/tickets', $payload, $this->authHeaders())->assertCreated();

        $this->assertSame(1, Ticket::where('solicitante_ci', $student->ci)->where('asunto', 'Acceso a mi curso')->count());
        $this->assertSame($student->nombre, $student->fresh()->nombre);
        $this->assertSame($student->correo, $student->fresh()->correo);
    }

    public function test_existing_ci_with_a_different_email_is_rejected(): void
    {
        $student = User::where('rol_id', \App\Models\Rol::where('nombre', 'ESTUDIANTE')->value('id'))->first();

        $this->postJson('/api/moodle/tickets', $this->ticketPayload(['ci' => $student->ci, 'email' => 'otro@example.com']), $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('ci');

        $this->assertSame(0, Ticket::where('asunto', 'Acceso a mi curso')->count());
    }

    public function test_existing_ci_with_the_email_of_another_user_is_rejected(): void
    {
        [$first, $second] = User::take(2)->get()->all();

        $this->postJson('/api/moodle/tickets', $this->ticketPayload(['ci' => $first->ci, 'email' => $second->correo]), $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('ci');
    }

    public function test_ci_that_does_not_match_the_one_registered_for_the_email_is_rejected(): void
    {
        $owner = User::first();

        $this->postJson('/api/moodle/tickets', $this->ticketPayload(['email' => $owner->correo]), $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('ci');

        $this->assertNull(User::find(self::NEW_CI));
        $this->assertSame(0, Ticket::where('asunto', 'Acceso a mi curso')->count());
    }

    public function test_ticket_accepts_exactly_one_category(): void
    {
        $ids = Categoria::pluck('id')->take(2)->map(fn ($id) => (string) $id)->all();

        $this->postJson('/api/moodle/tickets', $this->ticketPayload(['categoryIds' => $ids]), $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('categoryIds');
    }

    public function test_ticket_validates_required_fields(): void
    {
        foreach (['ci' => 'ab!', 'firstName' => '', 'lastName' => '', 'priorityId' => 'inexistente', 'userType' => 'admin'] as $field => $value) {
            $this->postJson('/api/moodle/tickets', $this->ticketPayload([$field => $value]), $this->authHeaders())
                ->assertStatus(422)
                ->assertJsonValidationErrors($field);
        }
    }

    public function test_chat_answers_from_the_faqs(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => 'Pulsa en olvidé mi contraseña.', 'ticket' => false]));

        $this->postJson('/api/moodle/chat', ['message' => 'olvidé mi clave', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertExactJson(['reply' => 'Pulsa en olvidé mi contraseña.', 'fallback' => false]);

        $this->assertTrue(BotInteraction::where('consulta', 'olvidé mi clave')->first()->resuelto);
    }

    public function test_chat_falls_back_when_the_faqs_have_no_answer(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => 'Por ahora no tengo información sobre eso.', 'ticket' => true]));

        $this->postJson('/api/moodle/chat', ['message' => 'cuánto cuesta la matrícula', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertExactJson(['reply' => 'Por ahora no tengo información sobre eso.', 'fallback' => true]);

        $this->assertFalse(BotInteraction::where('consulta', 'cuánto cuesta la matrícula')->first()->resuelto);
    }

    public function test_chat_removes_ticket_mentions_from_the_reply_and_flags_the_fallback(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => 'Revisa tu carpeta de spam. Si no llega, abre un ticket.', 'ticket' => false]));

        $this->postJson('/api/moodle/chat', ['message' => 'no me llega el correo', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertExactJson(['reply' => 'Revisa tu carpeta de spam.', 'fallback' => true]);
    }

    public function test_chat_never_reveals_the_knowledge_base(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => 'Lo siento, no veo una respuesta en nuestras preguntas frecuentes.', 'ticket' => true]));

        $this->postJson('/api/moodle/chat', ['message' => 'algo raro', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertExactJson(['reply' => config('moodle.no_answer_reply'), 'fallback' => true]);
    }

    public function test_chat_clarifying_question_does_not_offer_a_ticket(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => '¿Olvidaste tu contraseña o quieres cambiarla?', 'ticket' => false]));

        $this->postJson('/api/moodle/chat', ['message' => 'problemas con mi contraseña', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('fallback', false);
    }

    public function test_chat_accepts_a_plain_text_answer_from_the_model(): void
    {
        $this->fakeGroqAnswer('Hola, ¿en qué te ayudo?');

        $this->postJson('/api/moodle/chat', ['message' => 'hola', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertExactJson(['reply' => 'Hola, ¿en qué te ayudo?', 'fallback' => false]);
    }

    public function test_chat_falls_back_when_the_model_returns_an_empty_reply(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => '', 'ticket' => false]));

        $this->postJson('/api/moodle/chat', ['message' => 'hola', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('fallback', true)
            ->assertJsonPath('reply', config('moodle.no_answer_reply'));
    }

    public function test_chat_links_the_interaction_to_the_faq_the_model_used(): void
    {
        $faqId = Faq::value('id');
        $this->fakeGroqAnswer(json_encode(['reply' => 'Sigue estos pasos.', 'ticket' => false, 'faq_id' => $faqId]));

        $this->postJson('/api/moodle/chat', ['message' => 'olvidé mi clave', 'sessionId' => 'sesion-1'], $this->authHeaders())->assertOk();

        $this->assertSame($faqId, BotInteraction::where('consulta', 'olvidé mi clave')->first()->faq_id);
    }

    public function test_chat_ignores_a_faq_id_that_does_not_exist(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => 'Respuesta.', 'ticket' => false, 'faq_id' => 99999]));

        $this->postJson('/api/moodle/chat', ['message' => 'consulta rara', 'sessionId' => 'sesion-1'], $this->authHeaders())->assertOk();

        $this->assertNull(BotInteraction::where('consulta', 'consulta rara')->first()->faq_id);
    }

    public function test_chat_stores_no_faq_when_the_model_used_none(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => '¡Hola!', 'ticket' => false, 'faq_id' => null]));

        $this->postJson('/api/moodle/chat', ['message' => 'hola', 'sessionId' => 'sesion-1'], $this->authHeaders())->assertOk();

        $this->assertNull(BotInteraction::where('consulta', 'hola')->first()->faq_id);
    }

    public function test_deleting_a_faq_keeps_the_interaction_history(): void
    {
        $faq = Faq::first();
        $this->fakeGroqAnswer(json_encode(['reply' => 'Pasos.', 'ticket' => false, 'faq_id' => $faq->id]));
        $this->postJson('/api/moodle/chat', ['message' => 'pregunta', 'sessionId' => 'sesion-1'], $this->authHeaders())->assertOk();

        $faq->delete();

        $this->assertNull(BotInteraction::where('consulta', 'pregunta')->first()->faq_id);
    }

    public function test_chat_falls_back_when_groq_is_not_configured(): void
    {
        config(['groq.api_key' => '']);
        Http::fake();

        $this->postJson('/api/moodle/chat', ['message' => 'hola', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('fallback', true);

        Http::assertNothingSent();
    }

    public function test_chat_falls_back_when_groq_fails(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);

        $this->postJson('/api/moodle/chat', ['message' => 'hola', 'sessionId' => 'sesion-1'], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('fallback', true);
    }

    public function test_chat_prompt_contains_the_faqs_and_the_conversation_history(): void
    {
        $this->fakeGroqAnswer(json_encode(['reply' => 'Respuesta', 'ticket' => false]));
        $headers = $this->authHeaders();

        $this->postJson('/api/moodle/chat', ['message' => 'primera', 'sessionId' => 'sesion-1'], $headers);
        $this->postJson('/api/moodle/chat', ['message' => 'segunda', 'sessionId' => 'sesion-1'], $headers);

        Http::assertSent(function ($request) {
            $messages = $request['messages'];
            return count($messages) === 4
                && str_contains($messages[0]['content'], '¿Qué hago si olvidé mi contraseña?')
                && $messages[1]['content'] === 'primera'
                && $messages[3]['content'] === 'segunda';
        });
    }
}
