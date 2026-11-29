<?php

namespace iEducar\Packages\AdvancedReports\Services;

use Illuminate\Support\Facades\DB;

class AdvancedReportsFilterService
{
    public function getFilters(
        ?int $year = null,
        ?int $institutionId = null,
        ?int $schoolId = null,
        ?int $courseId = null,
        ?int $gradeId = null
    ): array {
        $anosLetivos = DB::table('pmieducar.matricula')
            ->selectRaw('ano as id, ano as nome')
            ->distinct()
            ->orderBy('ano')
            ->get();

        $instituicoes = DB::table('pmieducar.instituicao')
            ->select('cod_instituicao', 'nm_instituicao')
            ->where('ativo', 1)
            ->orderBy('nm_instituicao')
            ->get();

        $escolas = collect();
        if ($institutionId) {
            $escolasQuery = DB::table('pmieducar.escola as escola')
                ->leftJoin('cadastro.pessoa as pessoa', 'escola.ref_idpes', '=', 'pessoa.idpes')
                ->leftJoin('cadastro.juridica as juridica', 'juridica.idpes', '=', 'pessoa.idpes')
                ->where('escola.ref_cod_instituicao', $institutionId)
                ->where('escola.ativo', 1);

            if ($year) {
                $escolasQuery->whereExists(function ($q) use ($year) {
                    $q->select(DB::raw(1))
                        ->from('pmieducar.escola_ano_letivo as eal')
                        ->whereColumn('eal.ref_cod_escola', 'escola.cod_escola')
                        ->where('eal.ano', $year)
                        ->where('eal.ativo', 1);
                });
            }

            $escolas = $escolasQuery
                ->orderByRaw('COALESCE(juridica.fantasia, pessoa.nome)')
                ->get([
                    'escola.cod_escola',
                    DB::raw('COALESCE(juridica.fantasia, pessoa.nome) as nome'),
                ]);
        }

        $cursos = collect();
        if ($schoolId && $year) {
            $cursos = DB::table('pmieducar.escola_curso as ec')
                ->join('pmieducar.curso as c', 'c.cod_curso', '=', 'ec.ref_cod_curso')
                ->where('ec.ref_cod_escola', $schoolId)
                ->where('ec.ativo', 1)
                ->where('c.ativo', 1)
                ->whereRaw('? = ANY (ec.anos_letivos)', [$year])
                ->orderBy('c.nm_curso')
                ->get([
                    'c.cod_curso',
                    'c.nm_curso',
                ]);
        }

        $series = collect();
        if ($schoolId && $year) {
            $seriesQuery = DB::table('pmieducar.escola_serie as es')
                ->join('pmieducar.serie as s', 's.cod_serie', '=', 'es.ref_cod_serie')
                ->where('es.ref_cod_escola', $schoolId)
                ->where('es.ativo', 1)
                ->where('s.ativo', 1)
                ->whereRaw('? = ANY (es.anos_letivos)', [$year]);

            if ($courseId) {
                $seriesQuery->where('s.ref_cod_curso', $courseId);
            }

            $series = $seriesQuery
                ->orderBy('s.nm_serie')
                ->get([
                    's.cod_serie',
                    's.nm_serie',
                ]);
        }

        $turmas = collect();
        if ($schoolId && $year) {
            $turmaQuery = DB::table('pmieducar.turma as t')
                ->where('t.ativo', 1)
                ->where('t.ano', $year)
                ->where('t.ref_ref_cod_escola', $schoolId);

            if ($courseId) {
                $turmaQuery->where('t.ref_cod_curso', $courseId);
            }

            if ($gradeId) {
                $turmaQuery->where('t.ref_ref_cod_serie', $gradeId);
            }

            $turmas = $turmaQuery
                ->orderBy('t.nm_turma')
                ->get([
                    't.cod_turma',
                    't.nm_turma',
                    't.ref_ref_cod_serie',
                ]);
        }

        return compact('anosLetivos', 'instituicoes', 'escolas', 'cursos', 'series', 'turmas');
    }
}
