<?php

namespace iEducar\Packages\AdvancedReports\Http\Controllers;

use App\Http\Controllers\Controller;
use iEducar\Packages\AdvancedReports\Exports\PendingEntriesExport;
use iEducar\Packages\AdvancedReports\Services\AdvancedReportsFilterService;
use iEducar\Packages\AdvancedReports\Services\PdfRenderService;
use iEducar\Packages\AdvancedReports\Services\PendingEntriesService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class PendingEntriesController extends Controller
{
    private function mustHaveSchoolClass(?string $schoolClassId): void
    {
        if (!$schoolClassId || (int) $schoolClassId <= 0) {
            abort(422, 'Informe a turma.');
        }
    }

    public function index(Request $request, AdvancedReportsFilterService $filters): View
    {
        $ano = $request->get('ano');
        $instituicaoId = $request->get('ref_cod_instituicao');
        $escolaId = $request->get('ref_cod_escola');
        $cursoId = $request->get('ref_cod_curso');

        $serieId = $request->get('ref_cod_serie');
        $turmaId = $request->get('ref_cod_turma');

        $filtersData = $filters->getFilters(
            $ano ? (int) $ano : null,
            $instituicaoId ? (int) $instituicaoId : null,
            $escolaId ? (int) $escolaId : null,
            $cursoId ? (int) $cursoId : null,
            $serieId ? (int) $serieId : null
        );

        return view('advanced-reports::pending-entries.index', array_merge($filtersData, [
            'ano' => $ano,
            'instituicaoId' => $instituicaoId,
            'escolaId' => $escolaId,
            'cursoId' => $cursoId,
            'serieId' => $serieId,
            'turmaId' => $turmaId,
        ]));
    }

    public function pdf(Request $request, PendingEntriesService $service): Response
    {
        $this->mustHaveSchoolClass($request->get('ref_cod_turma'));
        $turmaId = (int) $request->get('ref_cod_turma');
        $etapa = $request->get('etapa') ? (int) $request->get('etapa') : null;
        $checkGrades = $request->boolean('check_grades', true);
        $checkFrequency = $request->boolean('check_frequency', true);

        if ($request->boolean('preview')) {
            $class = (object) [
                'turma_id' => $turmaId,
                'turma' => 'Turma Exemplo (prévia)',
                'ano_letivo' => (int) date('Y'),
                'escola' => 'Escola Municipal Exemplo',
                'curso' => 'Ensino Fundamental',
                'serie' => '5º ano',
                'turno' => 'Matutino',
            ];
            $rows = collect([
                [
                    'student' => 'Aluno(a) Exemplo',
                    'registration_id' => 100001,
                    'component' => 'Língua Portuguesa',
                    'stage' => '1',
                    'pending_grade' => true,
                    'pending_frequency' => false,
                ],
            ]);
            $data = [
                'class' => $class,
                'summary' => [
                    'registrations' => 1,
                    'pending_grade_items' => 1,
                    'pending_frequency_items' => 0,
                ],
                'rows' => $rows,
            ];

            return app(PdfRenderService::class)->download('advanced-reports::pending-entries.pdf', [
                'data' => $data,
                'filters' => [
                    'etapa' => $etapa,
                    'check_grades' => $checkGrades,
                    'check_frequency' => $checkFrequency,
                ],
                'issuedAt' => now()->format('d/m/Y H:i'),
                'validationCode' => 'PREVIA',
                'validationUrl' => null,
                'qrDataUri' => null,
                'issuerName' => auth()->user()?->name,
                'title' => 'Pendências de lançamento (prévia)',
            ], 'pendencias-previa.pdf', 'a4', 'portrait', 'inline');
        }

        $data = $service->build($turmaId, $etapa, $checkGrades, $checkFrequency);

        $filename = 'pendencias-lancamento-turma-' . $turmaId . '.pdf';
        if ($etapa) {
            $filename = Str::replaceLast('.pdf', '-etapa-' . $etapa . '.pdf', $filename);
        }

        $emissao = app(\iEducar\Packages\AdvancedReports\Services\DocumentEmissionSupport::class)->emitir(
            'ar_pending_entries',
            [
                'turma_id' => $turmaId,
                'etapa' => $etapa,
                'titulo' => 'Pendências de lançamento',
            ],
            $request,
        );

        return app(PdfRenderService::class)->download('advanced-reports::pending-entries.pdf', array_merge($emissao, [
            'data' => $data,
            'filters' => [
                'etapa' => $etapa,
                'check_grades' => $checkGrades,
                'check_frequency' => $checkFrequency,
            ],
            'title' => 'Pendências de lançamento',
        ]), $filename, 'a4', 'portrait', 'attachment');
    }

    public function excel(Request $request, PendingEntriesService $service)
    {
        $this->mustHaveSchoolClass($request->get('ref_cod_turma'));
        $turmaId = (int) $request->get('ref_cod_turma');
        $etapa = $request->get('etapa') ? (int) $request->get('etapa') : null;
        $checkGrades = $request->boolean('check_grades', true);
        $checkFrequency = $request->boolean('check_frequency', true);

        $data = $service->build($turmaId, $etapa, $checkGrades, $checkFrequency);
        return Excel::download(new PendingEntriesExport($data), 'pendencias-lancamento-turma-' . $turmaId . '.xlsx');
    }
}

