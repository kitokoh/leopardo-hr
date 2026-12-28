<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Application\Actions\ParticipateQuizAction;
use App\Modules\TravelAgency\Domain\Enums\QuizStatus;
use App\Modules\TravelAgency\Domain\Models\TravelQuiz;
use App\Modules\TravelAgency\Domain\Models\TravelQuizParticipation;
use App\Modules\TravelAgency\Domain\Models\TravelQuizQuestion;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\ListTravelQuizzesRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\ParticipateTravelQuizRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelQuizQuestionRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelQuizRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelQuizQuestionRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelQuizRequest;
use App\Shared\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * TRAVEL-904 (#6107) — Quiz & jeu-concours.
 *
 * Le participant ne reçoit JAMAIS les réponses correctes : `show` expose
 * les questions sans `correct_option_index` ; la notation est serveur
 * (`ParticipateQuizAction`). Participation unique par (quiz, email) → 409.
 */
class TravelQuizController extends Controller
{
    public function __construct(private readonly ParticipateQuizAction $participate) {}

    public function index(ListTravelQuizzesRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('viewAny', TravelQuiz::class)) {
            abort(403);
        }

        $paginator = TravelQuiz::query()
            ->where('company_id', $actor->company_id)
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(
                (int) $request->validated('per_page', 50),
                ['*'],
                'page',
                (int) $request->validated('page', 1),
            );

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (TravelQuiz $q) => [
                'id' => $q->id,
                'title' => $q->title,
                'status' => $q->status->value,
                'starts_at' => $q->starts_at?->toIso8601String(),
                'ends_at' => $q->ends_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Détail pour participation : questions SANS réponse correcte.
     */
    public function show(Request $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('view', $travelQuiz)) {
            abort(404);
        }

        $questions = $travelQuiz->questions()->orderBy('position')->get()->map(fn ($q) => [
            'id' => $q->id,
            'question' => $q->question,
            'options' => $q->options,
            'points' => $q->points,
        ]);

        return response()->json([
            'data' => [
                'id' => $travelQuiz->id,
                'title' => $travelQuiz->title,
                'description' => $travelQuiz->description_redacted,
                'status' => $travelQuiz->status->value,
                'questions' => $questions,
            ],
        ]);
    }

    public function store(StoreTravelQuizRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('create', TravelQuiz::class)) {
            abort(403);
        }

        $quiz = TravelQuiz::query()->create([
            'company_id' => $actor->company_id,
            'title' => trim((string) $request->validated('title')),
            'description_redacted' => $request->validated('description'),
            'starts_at' => $request->validated('starts_at'),
            'ends_at' => $request->validated('ends_at'),
            'max_participations_per_contact' => (int) ($request->validated('max_participations_per_contact') ?? 1),
            'status' => $request->validated('status') ?? QuizStatus::DRAFT->value,
        ]);

        return response()->json(['data' => ['id' => $quiz->id, 'status' => $quiz->status->value]], 201);
    }

    public function storeQuestion(StoreTravelQuizQuestionRequest $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelQuiz)) {
            abort(403);
        }

        $question = DB::transaction(function () use ($request, $travelQuiz, $actor): TravelQuizQuestion {
            // Serialise additions on the parent quiz so parallel requests cannot
            // both pass the final available question slot.
            $lockedQuiz = TravelQuiz::query()
                ->whereKey($travelQuiz->getKey())
                ->where('company_id', $actor->company_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actor->cannot('update', $lockedQuiz)) {
                abort(403);
            }

            $questionCount = $lockedQuiz->questions()
                ->where('company_id', $actor->company_id)
                ->count();
            if ($questionCount >= TravelQuiz::MAX_QUESTIONS) {
                throw ValidationException::withMessages([
                    'questions' => sprintf(
                        'Un quiz ne peut pas contenir plus de %d questions.',
                        TravelQuiz::MAX_QUESTIONS,
                    ),
                ]);
            }

            $position = (int) ($request->validated('position') ?? $lockedQuiz->questions()
                ->where('company_id', $actor->company_id)
                ->max('position') + 1);

            return $lockedQuiz->questions()->create([
                'company_id' => $actor->company_id,
                'question' => trim((string) $request->validated('question')),
                'options' => $request->validated('options'),
                'correct_option_index' => (int) $request->validated('correct_option_index'),
                'points' => (int) ($request->validated('points') ?? 1),
                'position' => $position,
            ]);
        });

        return response()->json(['data' => ['id' => $question->id]], 201);
    }

    /**
     * TRAVEL-914 (#6422) — Liste admin des questions d'un quiz AVEC la
     * bonne réponse (réservée aux rôles gestion via TravelQuizPolicy::update).
     * L'endpoint public `show` reste la seule surface côté participants
     * (sans correct_option_index).
     */
    public function questionsIndex(Request $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelQuiz)) {
            abort(403);
        }

        $questions = $travelQuiz->questions()->orderBy('position')->get()->map(fn ($q) => [
            'id' => $q->id,
            'question' => $q->question,
            'options' => $q->options,
            'correct_option_index' => $q->correct_option_index,
            'points' => $q->points,
            'position' => $q->position,
        ]);

        return response()->json(['data' => $questions]);
    }

    /**
     * TRAVEL-914 (#6422) — Mise à jour d'un quiz (gestion admin).
     * La bonne réponse n'est jamais exposée en lecture ; elle n'est
     * acceptée qu'en écriture (requests dédiées).
     */
    public function update(UpdateTravelQuizRequest $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelQuiz)) {
            abort(403);
        }

        $status = $request->validated('status') ?? $travelQuiz->status->value;

        $attributes = [
            'description_redacted' => $request->validated('description'),
            'starts_at' => $request->validated('starts_at'),
            'ends_at' => $request->validated('ends_at'),
            'max_participations_per_contact' => (int) ($request->validated('max_participations_per_contact') ?? $travelQuiz->max_participations_per_contact),
            'status' => $status,
        ];

        // Mise a jour partielle : un PUT ne portant que `status` ne doit pas
        // effacer le titre existant (le formulaire de publication ne le renvoie pas).
        if ($request->has('title')) {
            $attributes['title'] = trim((string) $request->validated('title'));
        }

        // Transition vers `published` : horodatage unique, jamais ecrase si deja pose.
        if ($status === QuizStatus::PUBLISHED->value && $travelQuiz->published_at === null) {
            $attributes['published_at'] = now();
        }

        $travelQuiz->forceFill($attributes)->save();

        return response()->json(['data' => $this->quizPayload($travelQuiz->refresh())]);
    }

    /**
     * TRAVEL-914 (#6422) — Mise à jour d'une question de quiz (gestion admin).
     */
    public function updateQuestion(UpdateTravelQuizQuestionRequest $request, TravelQuiz $travelQuiz, TravelQuizQuestion $travelQuizQuestion): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelQuiz)) {
            abort(403);
        }

        if ($travelQuizQuestion->quiz_id !== $travelQuiz->id || $travelQuizQuestion->company_id !== $actor->company_id) {
            abort(404);
        }

        $travelQuizQuestion->forceFill([
            'question' => trim((string) $request->validated('question')),
            'options' => $request->validated('options'),
            'correct_option_index' => (int) $request->validated('correct_option_index'),
            'points' => (int) ($request->validated('points') ?? $travelQuizQuestion->points),
            'position' => (int) ($request->validated('position') ?? $travelQuizQuestion->position),
        ])->save();

        return response()->json(['data' => ['id' => $travelQuizQuestion->id]]);
    }

    /**
     * TRAVEL-914 (#6422) — Suppression d'une question de quiz (gestion admin).
     */
    public function destroyQuestion(Request $request, TravelQuiz $travelQuiz, TravelQuizQuestion $travelQuizQuestion): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelQuiz)) {
            abort(403);
        }

        if ($travelQuizQuestion->quiz_id !== $travelQuiz->id || $travelQuizQuestion->company_id !== $actor->company_id) {
            abort(404);
        }

        $travelQuizQuestion->delete();

        return response()->json(null, 204);
    }

    public function participate(ParticipateTravelQuizRequest $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('participate', $travelQuiz)) {
            abort(404);
        }

        $result = $this->participate->execute(
            $travelQuiz,
            (string) $request->validated('participant_email'),
            $request->validated('participant_name'),
            $request->validated('answers'),
        );

        return response()->json([
            'data' => [
                'participation_id' => $result['participation']->id,
                'score' => $result['score'],
                'bonus' => $result['bonus'],
            ],
        ], 201);
    }

    public function results(Request $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('viewResults', $travelQuiz)) {
            abort(403);
        }

        $participations = $travelQuiz->participations()
            ->where('company_id', $actor->company_id)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request, 25, 100));

        return response()->json([
            'data' => $participations->getCollection()->map(fn (TravelQuizParticipation $p): array => [
                'id' => $p->id,
                'participant_email' => $p->participant_email,
                'participant_name' => $p->participant_name,
                'score' => $p->score,
                'bonus' => $p->bonus,
                'submitted_at' => $p->created_at?->toIso8601String(),
            ])->values()->all(),
            'meta' => [
                'current_page' => $participations->currentPage(),
                'last_page' => $participations->lastPage(),
                'per_page' => $participations->perPage(),
                'total' => $participations->total(),
            ],
        ]);
    }

    public function destroy(Request $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelQuiz->company_id) {
            abort(404);
        }

        if ($actor->cannot('delete', $travelQuiz)) {
            abort(403);
        }

        $travelQuiz->delete();

        return new JsonResponse(null, 204);
    }

    public function participations(Request $request, TravelQuiz $travelQuiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelQuiz->company_id) {
            abort(404);
        }

        if ($actor->cannot('manage', $travelQuiz)) {
            abort(403);
        }

        $rows = TravelQuizParticipation::query()
            ->where('company_id', $actor->company_id)
            ->where('quiz_id', $travelQuiz->id)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request, 25, 100), ['id', 'quiz_id', 'participant_type', 'participant_id', 'score', 'status', 'completed_at']);

        return new JsonResponse([
            'data' => $rows->getCollection()->values(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function publish(Request $request, TravelQuiz $quiz): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($quiz->company_id !== $actor->company_id) {
            abort(404);
        }

        $this->denyUnlessManager($actor);

        if ($quiz->questions()->count() === 0) {
            abort(422, 'Un quiz doit contenir au moins une question pour être publié.');
        }

        $quiz->forceFill(['status' => 'published'])->save();

        return response()->json(['data' => $this->quizPayload($quiz->refresh())]);
    }

    private function quizPayload(TravelQuiz $quiz, bool $withQuestions = false): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'description' => $quiz->description_redacted,
            'status' => $quiz->status,
            'max_participations_per_contact' => $quiz->max_participations_per_contact,
            'bonus_points' => $quiz->bonus_points,
            'published_at' => $quiz->published_at?->toIso8601String(),
            'questions_count' => $quiz->questions_count ?? $quiz->questions()->count(),
            'questions' => $withQuestions
                ? $quiz->questions->map(fn (TravelQuizQuestion $q): array => $this->questionPayload($q))
                : null,
            'created_at' => $quiz->created_at?->toIso8601String(),
        ];
    }

    private function questionPayload(TravelQuizQuestion $question): array
    {
        return [
            'id' => $question->id,
            'quiz_id' => $question->quiz_id,
            'rank' => $question->rank,
            'label' => $question->label,
            'choices' => $question->choices,
            'points' => $question->points,
            // Jamais la bonne réponse en clair : seule la présence d'un hash.
            'has_correct_answer' => $question->correct_answer_hash !== '',
        ];
    }

    private function denyUnlessManager(Employee $actor): void
    {
        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }
    }
}
