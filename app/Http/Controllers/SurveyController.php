<?php

namespace App\Http\Controllers;

use App\Enums\SurveyMode;
use App\Exports\JawabanRespondenExport;
use App\Exports\QuizRecapExport;
use App\Http\Requests\SubmitSurveyRequest;
use App\Http\Requests\UpdateSurveySubmissionRequest;
use App\Models\JawabanResponden;
use App\Models\Kategori;
use App\Models\Survey;
use App\Services\SurveyAccessService;
use App\Services\SurveySubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class SurveyController extends Controller
{
    public function __construct(
        private readonly SurveyAccessService $accessService,
        private readonly SurveySubmissionService $submissionService,
    ) {}

    /**
     * Display the public survey listing page.
     */
    public function index(): View
    {
        $surveys = Survey::with('kategori')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->accessibleBy(Auth::user())
            ->orderByDesc('created_at')
            ->get();

        $categories = Kategori::whereHas('surveys', function ($query) {
            $query->where('is_active', true);
        })->get();

        return view('survey.index', compact('surveys', 'categories'));
    }

    /**
     * Display the landing page with stats.
     */
    public function landing(): View
    {
        $totalSurveys = Survey::where('is_active', true)->count();
        $totalResponses = JawabanResponden::count();
        $totalCategories = Kategori::count();

        $recentSurveys = Survey::with('kategori')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->accessibleBy(Auth::user())
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        return view('welcome', compact('totalSurveys', 'totalResponses', 'totalCategories', 'recentSurveys'));
    }

    /**
     * Display the survey runner.
     */
    public function show(Survey $survey): View|RedirectResponse
    {
        $user = Auth::user();
        $isManager = $this->accessService->isSurveyManager($user);
        $isPreview = request()->boolean('preview') || $isManager;

        if (! $isManager && $survey->requiresAuth() && ! Auth::check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }

        $access = $this->accessService->checkAccess($survey, $user, $isPreview);
        if (! $access['allowed']) {
            return view('survey.closed', [
                'title' => $access['title'],
                'message' => $access['message'],
            ]);
        }

        $eligibility = $this->submissionService->checkEligibility($survey, $user);
        $alreadySubmitted = $eligibility['already_submitted'];
        $existingSubmission = $this->submissionService->getExistingSubmission($survey, $user);

        return view('survey.show', compact('survey', 'alreadySubmitted', 'existingSubmission', 'isPreview', 'isManager'));
    }

    /**
     * Handle the survey submission with mode enforcement.
     */
    public function submit(SubmitSurveyRequest $request, Survey $survey): JsonResponse
    {
        $user = Auth::user();
        $isManager = $this->accessService->isSurveyManager($user);

        if (! $isManager && $survey->requiresAuth() && ! Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Harus login terlebih dahulu.'], 401);
        }

        $access = $this->accessService->checkAccess($survey, $user);
        if (! $access['allowed']) {
            return response()->json(['success' => false, 'message' => $access['message']], 403);
        }

        $eligibility = $this->submissionService->checkEligibility($survey, Auth::user());
        if (! $eligibility['can_submit']) {
            return response()->json(['success' => false, 'message' => $eligibility['message']], 403);
        }

        $metadata = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'submitted_at' => now()->toDateTimeString(),
        ];

        $response = $this->submissionService->storeSubmission(
            $survey,
            Auth::user(),
            $request->validated('payload'),
            $metadata
        );

        return response()->json($response);
    }

    /**
     * Handle editing an existing submission (editable mode).
     */
    public function updateSubmission(UpdateSurveySubmissionRequest $request, Survey $survey): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Harus login.'], 401);
        }

        $access = $this->accessService->checkAccess($survey, Auth::user());
        if (! $access['allowed']) {
            return response()->json(['success' => false, 'message' => $access['message']], 403);
        }

        if ($survey->mode !== SurveyMode::Editable) {
            return response()->json(['success' => false, 'message' => 'Survei ini tidak mendukung edit.'], 403);
        }

        $metadata = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'submitted_at' => now()->toDateTimeString(),
        ];

        $response = $this->submissionService->updateSubmission(
            $survey,
            Auth::user(),
            $request->validated('payload'),
            $metadata
        );

        return response()->json($response);
    }

    /**
     * Export recap / respondent submissions of a survey to Excel.
     */
    public function exportRecap(Survey $survey)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $fileName = ($survey->is_quiz ? 'Rekap_Kuis_' : 'Rekap_Survei_').Str::slug($survey->title).'_'.date('Y-m-d').'.xlsx';

        if ($survey->is_quiz) {
            return Excel::download(
                new QuizRecapExport($survey, $this->defaultQuizExportFields($survey)),
                $fileName
            );
        }

        $parsed = $survey->getParsedSchema();
        $schemaFields = $parsed['fields'] ?? [];
        $fields = array_unique(array_merge([
            'nama_peserta',
            'email_peserta',
            'waktu_submit',
            'skor_kuis',
        ], array_keys($schemaFields)));

        return Excel::download(
            new JawabanRespondenExport([$survey->id], $fields),
            $fileName
        );
    }

    /**
     * Export respondent submissions directly via HTTP GET (prevents Livewire AJAX download blocking).
     */
    public function exportJawabanResponden(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $params = [];
        if ($request->filled('token')) {
            $params = Cache::pull('jawaban_export_'.$request->string('token')->toString()) ?? [];
        }

        $surveyIds = (array) ($params['survey_ids'] ?? $request->input('survey_ids', $request->input('survey_id', [])));
        $fields = (array) ($params['fields'] ?? $request->input('fields', []));
        $submittedFrom = $params['submitted_from'] ?? $request->input('submitted_from');
        $submittedUntil = $params['submitted_until'] ?? $request->input('submitted_until');
        $excludePegawai = (bool) ($params['exclude_pegawai'] ?? $request->boolean('exclude_pegawai'));

        if (empty($surveyIds)) {
            abort(400, 'Survey belum dipilih untuk diekspor.');
        }

        $surveys = Survey::whereIn('id', $surveyIds)->get();
        if ($surveys->isEmpty()) {
            abort(404, 'Survey tidak ditemukan.');
        }

        // For a single quiz survey, export deduplicated best attempt per participant (with class ranking)
        if ($surveys->count() === 1 && $surveys->first()->is_quiz) {
            $quiz = $surveys->first();
            $suffix = $excludePegawai ? '_Mitra' : '';
            $fileName = 'Rekap_Kuis_'.Str::slug($quiz->title).$suffix.'_'.date('Y-m-d').'.xlsx';
            $quizFields = ! empty($fields) ? $fields : $this->defaultQuizExportFields($quiz);

            return Excel::download(
                new QuizRecapExport($quiz, $quizFields, null, $submittedFrom, $submittedUntil, $excludePegawai),
                $fileName
            );
        }

        if (empty($fields)) {
            $fields = ['survey_title', 'nama_lengkap', 'email_peserta', 'waktu_submit'];
            foreach ($surveys as $survey) {
                if ($survey->is_quiz) {
                    $fields[] = 'skor_kuis';
                }
                $parsed = $survey->getParsedSchema();
                $fields = array_merge($fields, array_keys($parsed['fields'] ?? []));
            }
            $fields = array_values(array_unique($fields));
        }

        $fileName = count($surveyIds) === 1 && $surveys->first()
            ? 'Jawaban_'.Str::slug($surveys->first()->title).'_'.date('Y-m-d').'.xlsx'
            : 'Jawaban_Responden_'.date('Y-m-d').'.xlsx';

        return Excel::download(
            new JawabanRespondenExport(
                $surveyIds,
                $fields,
                $submittedFrom,
                $submittedUntil
            ),
            $fileName
        );
    }

    /**
     * Build the standard column list for quiz recap exports without duplicate identity columns.
     *
     * @return array<int, string>
     */
    private function defaultQuizExportFields(Survey $survey): array
    {
        $parsed = $survey->getParsedSchema();
        $schemaFields = array_keys($parsed['fields'] ?? []);
        $remainingFields = array_diff($schemaFields, ['nama_lengkap', 'email_peserta', 'kelas']);

        return array_values(array_unique(array_merge([
            'nama_peserta',
            'email_peserta',
            'tipe_peserta',
            'kelas',
            'peringkat_kelas',
            'attempts_count',
            'best_score',
            'status_lulus',
            'waktu_tercepat',
            'latest_submission',
        ], $remainingFields)));
    }

    /**
     * Display a print-ready recap table (including rendered signature images).
     */
    public function printRecap(Request $request, Survey $survey): View
    {
        $user = $request->user();

        if (! $user || (! $user->can('view', $survey) && ! $user->can('viewAny', JawabanResponden::class) && ! $user->hasAnyRole(['super_admin', 'admin']))) {
            abort(403, 'Anda tidak memiliki izin untuk mencetak rekap survei ini.');
        }

        $submittedFrom = $request->query('submitted_from');
        $submittedUntil = $request->query('submitted_until');
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('sort') === 'desc' ? 'desc' : 'asc';

        $submissions = JawabanResponden::query()
            ->with('user')
            ->where('survey_id', $survey->id)
            ->when($submittedFrom, fn ($q, $date) => $q->whereDate('submitted_at', '>=', $date))
            ->when($submittedUntil, fn ($q, $date) => $q->whereDate('submitted_at', '<=', $date))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                        ->orWhere('payload', 'like', "%{$search}%");
                });
            })
            ->orderBy('submitted_at', $sort)
            ->orderBy('id', $sort)
            ->get();

        $parsed = $survey->getParsedSchema();
        $fields = $parsed['fields'] ?? [];
        $choicesMap = $parsed['choices'] ?? [];
        $typesMap = $parsed['types'] ?? [];

        if (empty($fields) && $submissions->isNotEmpty()) {
            $keys = $submissions->flatMap(fn ($s) => array_keys($s->payload ?? []))->unique()->values();
            foreach ($keys as $key) {
                $fields[$key] = ucwords(str_replace('_', ' ', (string) $key));
            }
        }

        return view('survey.print-recap', compact(
            'survey',
            'submissions',
            'fields',
            'choicesMap',
            'typesMap',
            'submittedFrom',
            'submittedUntil',
            'search',
            'sort',
        ));
    }
}
