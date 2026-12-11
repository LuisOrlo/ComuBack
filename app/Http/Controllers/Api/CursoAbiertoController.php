<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CursoAbierto;
use App\Models\Horario;
use App\Models\HorarioDia;
use App\Models\Clase;
use App\Models\Modulo;
use App\Models\Asistencia;
use App\Models\Ciudad;
use App\Http\Requests\StoreCursoAbiertoRequest;
use App\Http\Requests\UpdateCursoAbiertoRequest;
use App\Services\InstructorConflictValidator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class CursoAbiertoController extends Controller
{
    /**
     * Lista para matrícula pública: cursos futuros de cualquier fecha y cursos
     * que iniciaron dentro de los últimos siete días.
     * Retorna únicamente las columnas y relaciones estrictamente necesarias para el estudiante.
     */
    public function disponibles(Request $request)
    {
        $query = CursoAbierto::query()
            ->select([
                'id',
                'catalogo_curso_id',
                'nombre_instancia',
                'semestre',
                'fecha_inicio',
                'fecha_fin',
                'capacidad_maxima',
                'docente_id',
                'es_activo',
                'modalidad',
                'ciudad_id',
                'horario_id',
                'precio_base',
                'precio_matricula',
                'estado',
            ])
            ->with([
                'catalogo:id,nombre,categoria,color,imagen,horas_totales',
                'ciudad:id,nombre',
                'horario:id,hora_inicio,hora_fin,nombre_referencial,dia_semana',
                'horario.diasSemana',
                'docente:id,nombres,apellidos',
            ])
            ->withCount(['matriculas as total_matriculas']);

        // Excluir cursos personalizados
        $query->where(function ($q) {
            $q->where('es_personalizado', false)
                ->orWhere(function ($legacy) {
                    $legacy->whereNull('es_personalizado')
                        ->whereDoesntHave('catalogo', function ($catalogo) {
                            $catalogo->where('categoria', 'personalizado');
                        });
                });
        });

        // Cursos vigentes/próximos
        $dias = is_numeric($request->dias_desde_inicio) ? max(0, (int) $request->dias_desde_inicio) : 7;
        $query->whereDate('fecha_inicio', '>=', now()->subDays($dias)->toDateString());

        if ($request->filled('catalogo_curso_id')) {
            $query->where('catalogo_curso_id', $request->catalogo_curso_id);
        }

        if ($request->filled('modalidad')) {
            $query->where('modalidad', $request->modalidad);
        }

        if ($request->filled('ciudad_id')) {
            $query->where('ciudad_id', (int) $request->ciudad_id);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        $query->orderBy('fecha_inicio', 'asc');

        $perPage = min((int) $request->get('per_page', 200), 200);
        $cursos = $query->paginate($perPage);

        return response()->json([
            'data' => $cursos->items(),
            'meta' => [
                'total' => $cursos->total(),
                'per_page' => $cursos->perPage(),
                'current_page' => $cursos->currentPage(),
                'last_page' => $cursos->lastPage(),
            ]
        ]);
    }

    /**
     * GET /api/cursos-publicos
     * Cartelera pública puramente informativa de cursos por iniciar o recién iniciados (máx. 14 días).
     * Aislado del endpoint de matrícula para no afectar otros flujos.
     */
    public function carteleraPublica(Request $request)
    {
        $dias = is_numeric($request->dias_desde_inicio)
            ? max(0, min(60, (int) $request->dias_desde_inicio))
            : 14;

        $hoy = \Carbon\Carbon::today();
        $limiteInicio = (clone $hoy)->subDays($dias)->toDateString();

        $query = CursoAbierto::query()
            ->select([
                'id',
                'catalogo_curso_id',
                'nombre_instancia',
                'fecha_inicio',
                'fecha_fin',
                'es_activo',
                'modalidad',
                'ciudad_id',
                'horario_id',
                'precio_base',
                'precio_matricula',
                'estado',
            ])
            ->with([
                'catalogo:id,nombre,categoria,color,horas_totales',
                'ciudad:id,nombre',
                'horario:id,hora_inicio,hora_fin,nombre_referencial,dia_semana',
                'horario.diasSemana',
                'modulos' => function ($q) {
                    $q->select(['id', 'curso_abierto_id', 'numero_orden', 'nombre_modulo', 'precio_base'])
                      ->orderBy('numero_orden', 'asc');
                },
            ])
            ->where('es_activo', true)
            ->where(function ($q) {
                $q->where('es_personalizado', false)
                  ->orWhere(function ($legacy) {
                      $legacy->whereNull('es_personalizado')
                             ->whereDoesntHave('catalogo', function ($catalogo) {
                                 $catalogo->where('categoria', 'personalizado');
                             });
                  });
            })
            ->where(function ($q) {
                $q->whereNull('estado')
                  ->orWhereNotIn('estado', ['completado', 'cancelado']);
            })
            ->whereNotNull('fecha_inicio')
            ->whereDate('fecha_inicio', '>=', $limiteInicio)
            ->where(function ($q) use ($hoy) {
                $q->whereNull('fecha_fin')
                  ->orWhereDate('fecha_fin', '>=', $hoy->toDateString());
            })
            ->orderBy('fecha_inicio', 'asc');

        $cursos = $query->get();

        $datos = $cursos
            ->filter(fn ($curso) => !in_array($curso->estado, ['completado', 'cancelado'], true))
            ->map(function ($curso) use ($hoy) {
                $precioBase = round((float) ($curso->precio_base ?? 0), 2);
                $precioInscripcion = round((float) ($curso->precio_matricula ?? 0), 2);

                $modulosLista = $curso->modulos
                    ->sortBy('numero_orden')
                    ->values()
                    ->map(function ($m, $idx) use ($precioBase) {
                        $precioMod = $m->precio_base !== null ? round((float) $m->precio_base, 2) : $precioBase;
                        return [
                            'numero_orden' => (int) ($m->numero_orden ?? ($idx + 1)),
                            'nombre_modulo' => $m->nombre_modulo ?: ('Módulo ' . ($m->numero_orden ?? ($idx + 1))),
                            'precio_base' => $precioMod,
                        ];
                    });

                $cantidadModulos = $modulosLista->count();
                $subtotalModulos = $cantidadModulos > 0
                    ? round((float) $modulosLista->sum('precio_base'), 2)
                    : $precioBase;
                $tienePreciosDiferenciados = $modulosLista->pluck('precio_base')->unique()->count() > 1;
                $precioTotal = round($subtotalModulos + $precioInscripcion, 2);

                // Extraer días de semana (1 = Lunes .. 7 = Domingo)
                $diasHorario = [];
                if ($curso->horario) {
                    if ($curso->horario->diasSemana && $curso->horario->diasSemana->isNotEmpty()) {
                        $diasHorario = $curso->horario->diasSemana
                            ->pluck('dia_semana')
                            ->map(fn ($d) => (int) $d)
                            ->filter(fn ($d) => $d >= 1 && $d <= 7)
                            ->unique()
                            ->sort()
                            ->values()
                            ->all();
                    } elseif (is_array($curso->horario->dia_semana)) {
                        $diasHorario = collect($curso->horario->dia_semana)
                            ->map(fn ($d) => (int) $d)
                            ->filter(fn ($d) => $d >= 1 && $d <= 7)
                            ->unique()
                            ->sort()
                            ->values()
                            ->all();
                    }
                }

                $fechaInicioCarbon = $curso->fecha_inicio ? \Carbon\Carbon::parse($curso->fecha_inicio)->startOfDay() : null;
                $estadoPublico = ($fechaInicioCarbon && $fechaInicioCarbon->lte($hoy))
                    ? 'recien_iniciado'
                    : 'por_iniciar';

                return [
                    'id' => $curso->id,
                    'nombre' => $curso->nombre_instancia ?: ($curso->catalogo?->nombre ?: 'Curso'),
                    'catalogo_nombre' => $curso->catalogo?->nombre,
                    'categoria' => $curso->catalogo?->categoria ?: 'General',
                    'color' => $curso->catalogo?->color ?: '#fd761a',
                    'horas_totales' => $curso->catalogo?->horas_totales ? (int) $curso->catalogo->horas_totales : null,
                    'modalidad' => $curso->modalidad ?: 'presencial',
                    'ciudad' => $curso->ciudad?->nombre,
                    'estado_publico' => $estadoPublico,
                    'fecha_inicio' => $curso->fecha_inicio?->format('Y-m-d'),
                    'fecha_fin' => $curso->fecha_fin?->format('Y-m-d'),
                    'horario' => $curso->horario ? [
                        'dias' => $diasHorario,
                        'hora_inicio' => $curso->horario->hora_inicio ? substr((string) $curso->horario->hora_inicio, 0, 5) : null,
                        'hora_fin' => $curso->horario->hora_fin ? substr((string) $curso->horario->hora_fin, 0, 5) : null,
                        'nombre_referencial' => $curso->horario->nombre_referencial,
                    ] : null,
                    'precio_base' => $precioBase,
                    'precio_inscripcion' => $precioInscripcion,
                    'cantidad_modulos' => $cantidadModulos,
                    'modulos' => $modulosLista->all(),
                    'tiene_precios_diferenciados' => $tienePreciosDiferenciados,
                    'subtotal_modulos' => $subtotalModulos,
                    'precio_total' => $precioTotal,
                ];
            })
            ->values();

        return response()->json([
            'data' => $datos,
            'meta' => [
                'total' => $datos->count(),
                'dias_desde_inicio' => $dias,
            ],
        ]);
    }

    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha_desde' => 'nullable|date_format:Y-m-d',
            'fecha_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:fecha_desde',
            'ciudad_id'   => [
                'nullable',
                'integer',
                Rule::exists(Ciudad::class, 'id'),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parámetros de filtrado inválidos.',
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $query = CursoAbierto::with([
            'catalogo:id,nombre,categoria,color,imagen,horas_totales,modulos_default',
            'ciudad:id,nombre',
            'horario.diasSemana',
            'docente:id,nombres,apellidos',
            'modulos',
        ])
            ->withCount(['matriculas as total_matriculas']);

        // Esta ruta alimenta el listado de cursos normales. Los cursos
        // personalizados tienen su propio endpoint y no deben mezclarse aquí.
        $query->where(function ($q) {
            $q->where('es_personalizado', false)
                ->orWhere(function ($legacy) {
                    $legacy->whereNull('es_personalizado')
                        ->whereDoesntHave('catalogo', function ($catalogo) {
                            $catalogo->where('categoria', 'personalizado');
                        });
                });
        });

        if ($request->filled('catalogo_curso_id')) {
            $query->where('catalogo_curso_id', $request->catalogo_curso_id);
        }

        if ($request->filled('semestre')) {
            $query->where('semestre', $request->semestre);
        }

        if ($request->filled('docente_id')) {
            $query->where('docente_id', $request->docente_id);
        }

        if ($request->filled('vigentes') && $request->vigentes == 'true') {
            $query->vigentes();
        }

        if ($request->filled('dias_desde_inicio') && is_numeric($request->dias_desde_inicio)) {
            $dias = max(0, (int) $request->dias_desde_inicio);
            $query->whereDate('fecha_inicio', '>=', now()->subDays($dias)->toDateString());
        } elseif ($request->filled('no_iniciados') && $request->no_iniciados == 'true') {
            $query->where('fecha_inicio', '>', now());
        }

        if ($request->boolean('historicos')) {
            $query->whereDate('fecha_inicio', '<', now()->subDays(7)->toDateString());
        }

        if ($request->filled('fecha_desde') && $request->filled('fecha_hasta')) {
            $query->whereBetween('fecha_inicio', [$request->fecha_desde, $request->fecha_hasta]);
        } elseif ($request->filled('fecha_desde')) {
            $query->whereDate('fecha_inicio', '>=', $request->fecha_desde);
        } elseif ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_inicio', '<=', $request->fecha_hasta);
        }

        if ($request->filled('modalidad')) {
            $query->where('modalidad', $request->modalidad);
        }

        if ($request->filled('categoria')) {
            $query->whereHas('catalogo', fn($q) => $q->where('categoria', $request->categoria));
        }

        if ($request->filled('ciudad_id')) {
            $query->where('ciudad_id', (int) $request->ciudad_id);
        }

        if ($request->filled('ciudad')) {
            $ciudadVal = $request->ciudad;
            $query->where(function ($q) use ($ciudadVal) {
                $q->whereHas('ciudad', fn($q2) => $q2->where('nombre', 'ilike', "%{$ciudadVal}%"));
                if (is_numeric($ciudadVal)) {
                    $q->orWhere('ciudad_id', (int) $ciudadVal);
                }
            });
        }

        if ($request->filled('activos') && $request->activos == 'true') {
            $query->activos();
        }

        $search = $request->get('buscar') ?? $request->get('search');
        if (!empty($search)) {
            $query->buscar($search);
        }

        // Conteos por estado respetando el resto de filtros (ciudad, modalidad, búsqueda, fechas)
        $now = now();
        $baseQuery = clone $query;
        $conteosEstado = [
            'todos' => (clone $baseQuery)->count(),
            'en_progreso' => (clone $baseQuery)->where(function ($q) use ($now) {
                $q->where('estado', 'en_progreso')
                  ->orWhere(function ($q2) use ($now) {
                      $q2->where('fecha_inicio', '<=', $now)
                         ->where(function ($q3) use ($now) {
                             $q3->where('fecha_fin', '>=', $now)
                                ->orWhereNull('fecha_fin');
                         });
                  });
            })->count(),
            'pendiente' => (clone $baseQuery)->where(function ($q) use ($now) {
                $q->where('estado', 'pendiente')
                  ->where(function ($q2) use ($now) {
                      $q2->where('fecha_inicio', '>', $now)
                         ->orWhereNull('fecha_inicio');
                  });
            })->count(),
            'completado' => (clone $baseQuery)->where(function ($q) use ($now) {
                $q->where('estado', 'completado')
                  ->orWhere('fecha_fin', '<', $now);
            })->count(),
        ];

        if ($request->filled('estado')) {
            $estado = $request->estado;
            if ($estado === 'en_progreso') {
                $query->where(function ($q) use ($now) {
                    $q->where('estado', 'en_progreso')
                      ->orWhere(function ($q2) use ($now) {
                          $q2->where('fecha_inicio', '<=', $now)
                             ->where(function ($q3) use ($now) {
                                 $q3->where('fecha_fin', '>=', $now)
                                    ->orWhereNull('fecha_fin');
                             });
                      });
                });
            } elseif ($estado === 'completado') {
                $query->where(function ($q) use ($now) {
                    $q->where('estado', 'completado')
                      ->orWhere('fecha_fin', '<', $now);
                });
            } elseif ($estado === 'pendiente') {
                $query->where(function ($q) use ($now) {
                    $q->where('estado', 'pendiente')
                      ->where(function ($q2) use ($now) {
                          $q2->where('fecha_inicio', '>', $now)
                             ->orWhereNull('fecha_inicio');
                      });
                });
            } else {
                $query->where('estado', $estado);
            }
        }

        $query->orderBy('created_at', 'desc');

        $perPage = $request->get('per_page', 15);
        $cursos = $query->paginate($perPage);

        return response()->json([
            'data' => $cursos->items(),
            'meta' => [
                'total' => $cursos->total(),
                'per_page' => $cursos->perPage(),
                'current_page' => $cursos->currentPage(),
                'last_page' => $cursos->lastPage(),
                'conteos_estado' => $conteosEstado,
            ]
        ]);
    }

    public function store(StoreCursoAbiertoRequest $request, InstructorConflictValidator $conflictValidator)
    {
        $data = $request->validated();
        $this->validateModuleDateCoherence(
            $data['fecha_inicio'] ?? null,
            $data['fecha_fin'] ?? null,
            $request->input('modulos', [])
        );

        // Validar conflicto de instructor si hay datos de programación completos
        if (!empty($data['docente_id']) && !empty($data['fecha_inicio']) && !empty($data['fecha_fin'])
            && !empty($data['dias_semana']) && !empty($data['hora_inicio']) && !empty($data['hora_fin'])) {

            $conflicto = $conflictValidator->validarCurso(
                $data['docente_id'],
                $data['fecha_inicio'],
                $data['fecha_fin'],
                $data['dias_semana'],
                $data['hora_inicio'],
                $data['hora_fin']
            );

            if (!$conflicto['valido']) {
                return response()->json([
                    'mensaje' => 'Conflicto de horario detectado',
                    'errores' => $conflicto['errores'],
                ], 409);
            }
        }

        $curso = DB::transaction(function () use ($data, $request) {
            // Si se enviaron horas, crear un Horario y vincularlo
            if (!empty($data['hora_inicio']) && !empty($data['hora_fin'])) {
                $horarioId = (string) \Illuminate\Support\Str::uuid();
                $dias = !empty($data['dias_semana']) ? $data['dias_semana'] : [1, 2, 3, 4, 5];
                
                // Insertar horario
                Horario::create([
                    'id' => $horarioId,
                    'nombre_referencial' => 'Horario de ' . ($data['nombre_instancia'] ?? 'Curso'),
                    'hora_inicio' => $data['hora_inicio'],
                    'hora_fin' => $data['hora_fin'],
                    'es_activo' => true,
                ]);
                
                // Crear registros de días en horarios_dias
                foreach ($dias as $dia) {
                    HorarioDia::create([
                        'horario_id' => $horarioId,
                        'dia_semana' => $dia,
                    ]);
                }
                
                $data['horario_id'] = $horarioId;
                unset($data['hora_inicio'], $data['hora_fin']);
            } else {
                unset($data['hora_inicio'], $data['hora_fin']);
            }
            unset($data['dias_semana']);

            // Precio base obligatorio en DB, default 0 si no se envía
            if (empty($data['precio_base'])) {
                $data['precio_base'] = 0;
            }
            if (empty($data['precio_matricula'])) {
                $data['precio_matricula'] = 0;
            }

            $curso = CursoAbierto::create($data);

            $catalogo = \App\Models\CatalogoCurso::find($data['catalogo_curso_id']);

            // Los talleres no tienen módulos
            if ($catalogo && $catalogo->categoria === 'taller') {
                return $curso;
            }

            // Crear módulos si se enviaron en el request, sino usar default del catálogo
            $precioBase = $data['precio_base'] ?? 0;
            $modulosRecibidos = $request->input('modulos', []);
            if (!empty($modulosRecibidos)) {
                foreach ($modulosRecibidos as $i => $mod) {
                    \App\Models\Modulo::create([
                        'curso_abierto_id' => $curso->id,
                        'nombre_modulo' => $mod['nombre'] ?? ('Módulo ' . ($i + 1)),
                        'numero_orden' => $i + 1,
                        'fecha_inicio' => $mod['fecha_inicio'] ?? null,
                        'fecha_fin' => $mod['fecha_fin'] ?? null,
                        'precio_base' => $mod['precio_base'] ?? $precioBase,
                    ]);
                }
            } else {
                $numModulos = $catalogo ? ($catalogo->modulos_default ?: 2) : 2;
                for ($i = 1; $i <= $numModulos; $i++) {
                    \App\Models\Modulo::create([
                        'curso_abierto_id' => $curso->id,
                        'nombre_modulo' => 'Módulo ' . $i,
                        'numero_orden' => $i,
                        'precio_base' => $precioBase,
                    ]);
                }
            }

            // Generar clases personalizadas o automáticamente si hay módulos con fechas y días
            $clasesCustom = $request->input('clases');
            $diasSemana = $request->input('dias_semana', []);
            $horaInicio = $request->input('hora_inicio');
            $horaFin = $request->input('hora_fin');
            if (!empty($clasesCustom) || (!empty($diasSemana) && $horaInicio && $horaFin)) {
                $curso->refresh()->load('modulos');
                $this->generarClasesParaCurso($curso, $diasSemana, (string) ($horaInicio ?? '00:00'), (string) ($horaFin ?? '00:00'), $clasesCustom);
            }

            return $curso;
        });

        return response()->json(['data' => $curso, 'message' => 'Creado exitosamente'], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $curso = CursoAbierto::with([
            'catalogo',
            'docente',
            'ciudad',
            'horario.diasSemana',
            'matriculas',
            'modulos.clases' => function ($q) {
                $q->withCount([
                    'asistencias as asistencias_total',
                    'asistencias as asistencias_presentes' => function ($aq) {
                        $aq->where('asistio', true);
                    }
                ])->orderBy('fecha_clase')->orderBy('hora_inicio');
            }
        ])->findOrFail($id);
        return response()->json(['data' => $curso]);
    }

    /**
     * Sincronizar clases y horarios de un curso abierto:
     * Permite agregar, eliminar y ajustar horarios de clases preservando las que ya tienen asistencias tomadas.
     */
    public function sincronizarClases(Request $request, string $id): JsonResponse
    {
        $curso = CursoAbierto::with(['modulos', 'horario'])->findOrFail($id);

        $request->validate([
            'clases' => 'required|array',
            'clases.*.fecha_clase' => 'required|date_format:Y-m-d',
            'clases.*.hora_inicio' => 'nullable|string',
            'clases.*.hora_fin' => 'nullable|string',
            'clases.*.id' => 'nullable|uuid',
            'clases.*.modulo_id' => 'nullable|uuid',
        ]);

        $modulos = $curso->modulos()->orderBy('numero_orden')->get();
        if ($modulos->isEmpty()) {
            return response()->json([
                'message' => 'El curso debe tener al menos un módulo para programar clases.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $modulosIds = $modulos->pluck('id')->toArray();
        $clasesExistentes = Clase::whereIn('modulo_id', $modulosIds)
            ->withCount('asistencias')
            ->get();

        $clasesEnviadas = $request->input('clases', []);

        // Identificar IDs enviados
        $enviadosIds = collect($clasesEnviadas)->pluck('id')->filter()->toArray();

        // 1. Validar que no se intente eliminar clases con asistencia registrada
        foreach ($clasesExistentes as $existente) {
            if ($existente->asistencias_count > 0 && !in_array($existente->id, $enviadosIds)) {
                return response()->json([
                    'message' => "No se puede eliminar la clase del {$existente->fecha_clase->format('Y-m-d')} porque ya cuenta con asistencia registrada.",
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        // 2. Eliminar clases existentes que ya no están en la lista (solo las que no tienen asistencia)
        $aEliminar = $clasesExistentes->filter(function ($c) use ($enviadosIds) {
            return !in_array($c->id, $enviadosIds) && $c->asistencias_count === 0;
        });
        foreach ($aEliminar as $c) {
            $c->delete();
        }

        // 3. Crear o actualizar clases
        $primerModulo = $modulos->first();
        $ultimoModulo = $modulos->last();

        // Horario por defecto del curso
        $horaInicioDef = $curso->horario?->hora_inicio ? substr($curso->horario->hora_inicio, 0, 5) : '08:00';
        $horaFinDef = $curso->horario?->hora_fin ? substr($curso->horario->hora_fin, 0, 5) : '10:00';

        foreach ($clasesEnviadas as $c) {
            $fechaClase = \Carbon\Carbon::parse($c['fecha_clase'])->format('Y-m-d');
            $hInicio = !empty($c['hora_inicio']) ? substr($c['hora_inicio'], 0, 5) : $horaInicioDef;
            $hFin = !empty($c['hora_fin']) ? substr($c['hora_fin'], 0, 5) : $horaFinDef;

            // Determinar modulo_id
            $moduloId = null;
            if (!empty($c['modulo_id']) && in_array($c['modulo_id'], $modulosIds)) {
                $moduloId = $c['modulo_id'];
            }

            if (!$moduloId) {
                foreach ($modulos as $mod) {
                    if ($mod->fecha_inicio && $mod->fecha_fin) {
                        $mIni = \Carbon\Carbon::parse($mod->fecha_inicio)->format('Y-m-d');
                        $mFin = \Carbon\Carbon::parse($mod->fecha_fin)->format('Y-m-d');
                        if ($fechaClase >= $mIni && $fechaClase <= $mFin) {
                            $moduloId = $mod->id;
                            break;
                        }
                    }
                }
                if (!$moduloId && $primerModulo->fecha_inicio) {
                    $mIni = \Carbon\Carbon::parse($primerModulo->fecha_inicio)->format('Y-m-d');
                    if ($fechaClase < $mIni) {
                        $moduloId = $primerModulo->id;
                    }
                }
                if (!$moduloId && $ultimoModulo->fecha_fin) {
                    $mFin = \Carbon\Carbon::parse($ultimoModulo->fecha_fin)->format('Y-m-d');
                    if ($fechaClase > $mFin) {
                        $moduloId = $ultimoModulo->id;
                    }
                }
                if (!$moduloId) {
                    $moduloId = $primerModulo->id;
                }
            }

            if (!empty($c['id'])) {
                // Actualizar existente
                $claseExistente = $clasesExistentes->firstWhere('id', $c['id']);
                if ($claseExistente) {
                    $claseExistente->update([
                        'fecha_clase' => $fechaClase,
                        'hora_inicio' => $hInicio,
                        'hora_fin' => $hFin,
                        'modulo_id' => $moduloId,
                    ]);
                    continue;
                }
            }

            // Nueva clase
            Clase::create([
                'modulo_id' => $moduloId,
                'instructor_id' => $curso->docente_id,
                'fecha_clase' => $fechaClase,
                'hora_inicio' => $hInicio,
                'hora_fin' => $hFin,
            ]);
        }

        // Retornar lista actualizada y limpia de clases
        $clasesActualizadas = Clase::whereIn('modulo_id', $modulosIds)
            ->withCount([
                'asistencias as asistencias_total',
                'asistencias as asistencias_presentes' => function ($aq) {
                    $aq->where('asistio', true);
                }
            ])
            ->orderBy('fecha_clase')
            ->orderBy('hora_inicio')
            ->get()
            ->map(function ($clase) {
                return [
                    'id' => $clase->id,
                    'modulo_id' => $clase->modulo_id,
                    'fecha_clase' => $clase->fecha_clase->format('Y-m-d'),
                    'hora_inicio' => substr($clase->hora_inicio, 0, 5),
                    'hora_fin' => substr($clase->hora_fin, 0, 5),
                    'asistencia_registrada' => $clase->asistencias_total > 0,
                    'asistencias_count' => $clase->asistencias_total,
                    'asistencias_total' => $clase->asistencias_total,
                    'asistencias_presentes' => $clase->asistencias_presentes,
                    'tema' => $clase->tema,
                    'observaciones' => $clase->observaciones,
                ];
            });

        return response()->json([
            'message' => 'Cronograma de clases actualizado exitosamente.',
            'data' => $clasesActualizadas,
        ]);
    }

    public function showPublico($id)
    {
        $curso = CursoAbierto::query()
            ->select([
                'id',
                'catalogo_curso_id',
                'nombre_instancia',
                'semestre',
                'fecha_inicio',
                'fecha_fin',
                'capacidad_maxima',
                'docente_id',
                'es_activo',
                'modalidad',
                'ciudad_id',
                'horario_id',
                'precio_base',
                'precio_matricula',
                'estado',
            ])
            ->with([
                'catalogo:id,nombre,categoria,color,imagen,horas_totales',
                'ciudad:id,nombre',
                'horario:id,hora_inicio,hora_fin,nombre_referencial,dia_semana',
                'horario.diasSemana',
                'docente:id,nombres,apellidos',
            ])
            ->withCount(['matriculas as total_matriculas'])
            ->find($id);

        if (!$curso) {
            return response()->json([
                'message' => 'No se encontró el curso solicitado.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json(['data' => $curso]);
    }

    public function update(UpdateCursoAbiertoRequest $request, $id, InstructorConflictValidator $conflictValidator)
    {
        $curso = CursoAbierto::findOrFail($id);
        $data = $request->validated();

        // Validar conflicto de instructor si se están cambiando datos de programación
        $docenteId = $data['docente_id'] ?? $curso->docente_id;
        $fechaInicio = $data['fecha_inicio'] ?? ($curso->fecha_inicio ? $curso->fecha_inicio->toDateString() : null);
        $fechaFin = $data['fecha_fin'] ?? ($curso->fecha_fin ? $curso->fecha_fin->toDateString() : null);
        $modulosRecibidos = $request->input('modulos');
        $this->validateModuleDateCoherence($fechaInicio, $fechaFin, $modulosRecibidos ?? $curso->modulos()->get());
        $diasSemana = $request->input('dias_semana', []);
        $horaInicio = $data['hora_inicio'] ?? ($request->input('hora_inicio'));
        $horaFin = $data['hora_fin'] ?? ($request->input('hora_fin'));

        $hasScheduleChange = $request->has('docente_id') || $request->has('fecha_inicio')
            || $request->has('fecha_fin') || $request->has('dias_semana')
            || $request->has('hora_inicio') || $request->has('hora_fin')
            || $request->has('clases');

        // Regenerar clases elimina sesiones existentes; nunca debe borrar asistencia sin confirmación explícita.
        if ($hasScheduleChange && !$request->boolean('confirmar_regeneracion_clases')) {
            $asistenciasRegistradas = DB::table('academic.asistencias as a')
                ->join('academic.clases as cl', 'cl.id', '=', 'a.clase_id')
                ->join('academic.modulos as mo', 'mo.id', '=', 'cl.modulo_id')
                ->where('mo.curso_abierto_id', $curso->id)
                ->exists();

            if ($asistenciasRegistradas) {
                return response()->json([
                    'mensaje' => 'Este cambio regenerará clases que ya tienen asistencia registrada. Confirma la regeneración para continuar.',
                    'requiere_confirmacion_regeneracion' => true,
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if ($hasScheduleChange && $docenteId && $fechaInicio && $fechaFin
            && !empty($diasSemana) && $horaInicio && $horaFin) {

            $conflicto = $conflictValidator->validarCurso(
                $docenteId,
                $fechaInicio,
                $fechaFin,
                $diasSemana,
                $horaInicio,
                $horaFin
            );

            if (!$conflicto['valido']) {
                return response()->json([
                    'mensaje' => 'Conflicto de horario detectado',
                    'errores' => $conflicto['errores'],
                ], 409);
            }
        }

        DB::transaction(function () use ($data, $request, $curso) {
            // Si se enviaron horas, crear/actualizar Horario
            if (!empty($data['hora_inicio']) && !empty($data['hora_fin'])) {
                $dias = !empty($data['dias_semana']) ? $data['dias_semana'] : [1, 2, 3, 4, 5];
                
                if ($curso->horario_id) {
                    // Actualizar horario existente
                    $horario = Horario::findOrFail($curso->horario_id);
                    $horario->update([
                        'hora_inicio' => $data['hora_inicio'],
                        'hora_fin' => $data['hora_fin'],
                    ]);
                    
                    // Eliminar días existentes y crear nuevos
                    HorarioDia::where('horario_id', $curso->horario_id)->delete();
                    foreach ($dias as $dia) {
                        HorarioDia::create([
                            'horario_id' => $curso->horario_id,
                            'dia_semana' => $dia,
                        ]);
                    }
                } else {
                    // Crear nuevo horario
                    $horarioId = (string) \Illuminate\Support\Str::uuid();
                    Horario::create([
                        'id' => $horarioId,
                        'nombre_referencial' => 'Horario de ' . ($data['nombre_instancia'] ?? 'Curso'),
                        'hora_inicio' => $data['hora_inicio'],
                        'hora_fin' => $data['hora_fin'],
                        'es_activo' => true,
                    ]);
                    
                    foreach ($dias as $dia) {
                        HorarioDia::create([
                            'horario_id' => $horarioId,
                            'dia_semana' => $dia,
                        ]);
                    }
                    
                    $data['horario_id'] = $horarioId;
                }
                unset($data['hora_inicio'], $data['hora_fin']);
            }
            unset($data['dias_semana']);

            $curso->update($data);

            // Sincronizar módulos si se enviaron en el request
            $modulosRecibidos = $request->input('modulos');
            if ($modulosRecibidos !== null) {
                $catalogo = \App\Models\CatalogoCurso::find($curso->catalogo_curso_id);

                if (!$catalogo || $catalogo->categoria !== 'taller') {
                    $existingIds = $curso->modulos()->pluck('id')->toArray();
                    $newIds = [];

                    foreach ($modulosRecibidos as $i => $mod) {
                        $modId = $mod['id'] ?? null;
                        $cursoPrecio = $data['precio_base'] ?? $curso->precio_base;
                        $modData = [
                            'nombre_modulo' => $mod['nombre'] ?? ('Módulo ' . ($i + 1)),
                            'numero_orden' => $i + 1,
                            'fecha_inicio' => $mod['fecha_inicio'] ?? null,
                            'fecha_fin' => $mod['fecha_fin'] ?? null,
                            'precio_base' => $mod['precio_base'] ?? $cursoPrecio,
                        ];

                        if ($modId && in_array($modId, $existingIds)) {
                            Modulo::where('id', $modId)
                                  ->where('curso_abierto_id', $curso->id)
                                  ->update($modData);
                            $newIds[] = $modId;
                        } else {
                            $nuevoMod = Modulo::create(array_merge($modData, [
                                'curso_abierto_id' => $curso->id,
                            ]));
                            $newIds[] = $nuevoMod->id;
                        }
                    }

                    $toDelete = array_diff($existingIds, $newIds);
                    if (!empty($toDelete)) {
                        Clase::whereIn('modulo_id', $toDelete)->delete();
                        Modulo::whereIn('id', $toDelete)->delete();
                    }

                    $curso->refresh();
                }
            }

            // Regenerar clases si se enviaron clases personalizadas o días y horas
            $clasesCustom = $request->input('clases');
            $diasSemana = $request->input('dias_semana', []);
            $horaInicioFinal = $horaInicio ?? $request->input('hora_inicio');
            $horaFinFinal = $horaFin ?? $request->input('hora_fin');
            if (!empty($clasesCustom) || (!empty($diasSemana) && $horaInicioFinal && $horaFinFinal)) {
                $this->generarClasesParaCurso($curso, $diasSemana, (string) ($horaInicioFinal ?? '00:00'), (string) ($horaFinFinal ?? '00:00'), $clasesCustom);
            }
        });

        return response()->json(['data' => $curso->fresh(), 'message' => 'Actualizado exitosamente']);
    }

    private function generarClasesParaCurso(CursoAbierto $curso, array $diasSemana, string $horaInicio, string $horaFin, ?array $clasesCustom = null): void
    {
        $modulos = $curso->modulos()->orderBy('numero_orden')->get();
        if ($modulos->isEmpty()) {
            return;
        }

        // Si se enviaron clases explícitas personalizadas
        if (is_array($clasesCustom)) {
            $modulosIds = $modulos->pluck('id')->toArray();
            Clase::whereIn('modulo_id', $modulosIds)->delete();

            $primerModulo = $modulos->first();
            $ultimoModulo = $modulos->last();

            // Ordenar las clases por fecha_clase
            usort($clasesCustom, function ($a, $b) {
                return strcmp($a['fecha_clase'] ?? '', $b['fecha_clase'] ?? '');
            });

            foreach ($clasesCustom as $c) {
                if (empty($c['fecha_clase'])) {
                    continue;
                }

                $fechaClase = \Carbon\Carbon::parse($c['fecha_clase'])->format('Y-m-d');
                $hInicio = !empty($c['hora_inicio']) ? substr($c['hora_inicio'], 0, 5) : $horaInicio;
                $hFin = !empty($c['hora_fin']) ? substr($c['hora_fin'], 0, 5) : $horaFin;

                // Determinar el modulo_id correspondiente
                $moduloId = null;

                // 1. Si viene un modulo_id explícito y pertenece a este curso
                if (!empty($c['modulo_id']) && in_array($c['modulo_id'], $modulosIds)) {
                    $moduloId = $c['modulo_id'];
                }

                // 2. Si no, mapear según el rango de fechas de los módulos
                if (!$moduloId) {
                    foreach ($modulos as $mod) {
                        if ($mod->fecha_inicio && $mod->fecha_fin) {
                            $mIni = \Carbon\Carbon::parse($mod->fecha_inicio)->format('Y-m-d');
                            $mFin = \Carbon\Carbon::parse($mod->fecha_fin)->format('Y-m-d');
                            if ($fechaClase >= $mIni && $fechaClase <= $mFin) {
                                $moduloId = $mod->id;
                                break;
                            }
                        }
                    }

                    // 3. Si la fecha es anterior al primer módulo
                    if (!$moduloId && $primerModulo->fecha_inicio) {
                        $mIni = \Carbon\Carbon::parse($primerModulo->fecha_inicio)->format('Y-m-d');
                        if ($fechaClase < $mIni) {
                            $moduloId = $primerModulo->id;
                        }
                    }

                    // 4. Si la fecha es posterior al último módulo
                    if (!$moduloId && $ultimoModulo->fecha_fin) {
                        $mFin = \Carbon\Carbon::parse($ultimoModulo->fecha_fin)->format('Y-m-d');
                        if ($fechaClase > $mFin) {
                            $moduloId = $ultimoModulo->id;
                        }
                    }

                    // 5. Fallback por defecto al primer módulo
                    if (!$moduloId) {
                        $moduloId = $primerModulo->id;
                    }
                }

                Clase::create([
                    'modulo_id' => $moduloId,
                    'instructor_id' => $curso->docente_id,
                    'fecha_clase' => $fechaClase,
                    'hora_inicio' => $hInicio,
                    'hora_fin' => $hFin,
                ]);
            }

            return;
        }

        // Modo automático por días de semana (fallback)
        foreach ($modulos as $modulo) {
            Clase::where('modulo_id', $modulo->id)->delete();

            if (!$modulo->fecha_inicio || !$modulo->fecha_fin) {
                continue;
            }

            $inicio = \Carbon\Carbon::parse($modulo->fecha_inicio);
            $fin = \Carbon\Carbon::parse($modulo->fecha_fin);

            $fecha = $inicio->copy();
            while ($fecha->lte($fin)) {
                $diaSemana = (int) $fecha->format('N'); // 1=Lun, 7=Dom
                if (in_array($diaSemana, $diasSemana)) {
                    Clase::create([
                        'modulo_id' => $modulo->id,
                        'instructor_id' => $curso->docente_id,
                        'fecha_clase' => $fecha->format('Y-m-d'),
                        'hora_inicio' => $horaInicio,
                        'hora_fin' => $horaFin,
                    ]);
                }
                $fecha->addDay();
            }
        }
    }

    public function destroy($id)
    {
        CursoAbierto::findOrFail($id)->delete();
        return response()->json(['message' => 'Eliminado exitosamente']);
    }

    public function horarios($id)
    {
        $curso = CursoAbierto::findOrFail($id);
        $horario = $curso->horario;
        $data = $horario ? [$horario] : [];
        return response()->json(['data' => $data, 'meta' => ['total' => count($data)]]);
    }

    public function matriculas($id)
    {
        $curso = CursoAbierto::findOrFail($id);
        $buscar = trim((string) request('buscar', ''));
        $matriculas = $curso->matriculas()
            ->select('academic.matriculas.*')
            ->leftJoin('people.personas as p', 'academic.matriculas.estudiante_id', '=', 'p.id')
            ->leftJoin('academic.solicitudes_inscripcion as sol', 'academic.matriculas.solicitud_inscripcion_id', '=', 'sol.id')
            ->leftJoin('people.personas as sol_p', 'sol.persona_id', '=', 'sol_p.id')
            ->leftJoin('academic.participantes_externos as part_ext', 'sol.participante_externo_id', '=', 'part_ext.id')
            ->with(['estudiante.perfilEstudiante', 'solicitudInscripcion.estudiante.perfilEstudiante', 'solicitudInscripcion.participanteExterno', 'notas.modulo'])
            ->when($buscar !== '', function ($query) use ($buscar) {
                $like = "%{$buscar}%";
                $query->where(function ($q) use ($like) {
                    $q->whereHas('estudiante', fn ($persona) => $persona
                        ->where('nombres', 'ilike', $like)
                        ->orWhere('apellidos', 'ilike', $like)
                        ->orWhere('cedula', 'ilike', $like))
                    ->orWhereHas('solicitudInscripcion.estudiante', fn ($persona) => $persona
                        ->where('nombres', 'ilike', $like)
                        ->orWhere('apellidos', 'ilike', $like)
                        ->orWhere('cedula', 'ilike', $like))
                    ->orWhereHas('solicitudInscripcion.participanteExterno', fn ($persona) => $persona
                        ->where('nombres', 'ilike', $like)
                        ->orWhere('apellidos', 'ilike', $like)
                        ->orWhere('cedula', 'ilike', $like));
                });
            })
            ->orderByRaw('COALESCE(NULLIF(p.apellidos, \'\'), NULLIF(sol_p.apellidos, \'\'), NULLIF(part_ext.nombre, \'\'), \'zzzz\') ASC')
            ->orderByRaw('COALESCE(NULLIF(p.nombres, \'\'), NULLIF(sol_p.nombres, \'\'), \'zzzz\') ASC')
            ->paginate(min(100, max(10, (int) request('per_page', 15))));
        return response()->json(['data' => $matriculas->items(), 'meta' => [
            'total' => $matriculas->total(),
            'per_page' => $matriculas->perPage(),
            'current_page' => $matriculas->currentPage(),
            'last_page' => $matriculas->lastPage(),
        ]]);
    }

    public function modulos($id)
    {
        $curso = CursoAbierto::with('catalogo')->findOrFail($id);
        $modulos = $curso->modulos()->paginate(15);
        return response()->json([
            'data' => $modulos->items(),
            'meta' => ['total' => $modulos->total()],
            'precio_inscripcion' => $curso->catalogo->precio_inscripcion ?? 0,
        ]);
    }

    public function exportar($id, Request $request)
    {
        $curso = CursoAbierto::findOrFail($id);
        $matriculas = $curso->matriculas()
            ->with(['estudiante', 'solicitudInscripcion.estudiante', 'solicitudInscripcion.participanteExterno'])
            ->get();

        $rows = $matriculas->map(function ($m) {
            $nombres = $m->estudiante->nombres ?? $m->solicitudInscripcion?->estudiante?->nombres ?? $m->solicitudInscripcion?->participanteExterno?->nombres ?? '—';
            $apellidos = $m->estudiante->apellidos ?? $m->solicitudInscripcion?->estudiante?->apellidos ?? $m->solicitudInscripcion?->participanteExterno?->apellidos ?? '';
            $cedula = $m->estudiante->cedula ?? $m->solicitudInscripcion?->estudiante?->cedula ?? $m->solicitudInscripcion?->participanteExterno?->cedula ?? '—';
            $correo = $m->estudiante->correo ?? $m->solicitudInscripcion?->estudiante?->correo ?? $m->solicitudInscripcion?->participanteExterno?->correo ?? '—';
            $fecha = $m->fecha_inscripcion ? \Carbon\Carbon::parse($m->fecha_inscripcion)->format('d/m/Y') : '—';
            return compact('nombres', 'apellidos', 'cedula', 'correo', 'fecha');
        });

        $formato = $request->get('formato', 'csv');

        if ($formato === 'pdf') {
            $html = view('exports.participantes-curso', [
                'curso' => $curso,
                'rows' => $rows,
            ])->render();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            return $pdf->download("participantes_{$curso->id}.pdf");
        }

        // CSV
        $csvHeader = "Nombres,Apellidos,Cédula,Correo,Fecha Inscripción\n";
        $csvBody = $rows->map(fn($r) => implode(',', [
            '"' . str_replace('"', '""', $r['nombres']) . '"',
            '"' . str_replace('"', '""', $r['apellidos']) . '"',
            $r['cedula'],
            $r['correo'],
            $r['fecha'],
        ]))->implode("\n");

        $csv = $csvHeader . $csvBody;

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"participantes_{$curso->id}.csv\"",
        ]);
    }

    public function asistenciaPDF($id): JsonResponse
    {
        $curso = CursoAbierto::with([
            'catalogo',
            'horario.diasSemana',
            'modulos',
            'docente',
            'ciudad',
            'matriculas.estudiante.perfilEstudiante',
            'matriculas.solicitudInscripcion.estudiante.perfilEstudiante',
            'matriculas.solicitudInscripcion.participanteExterno',
        ])->findOrFail($id);

        $diasSemana = $curso->horario?->diasSemana?->pluck('dia_semana')->toArray() ?? [];

        // Generar fechas por módulo basadas en las clases reales de academic.clases
        $modulos = $curso->modulos->sortBy('numero_orden')->values()->map(function ($modulo) use ($diasSemana) {
            $clasesModulo = Clase::where('modulo_id', $modulo->id)
                ->orderBy('fecha_clase')
                ->orderBy('hora_inicio')
                ->get();

            if ($clasesModulo->isNotEmpty()) {
                $fechas = $clasesModulo->map(fn($c) => $c->fecha_clase->format('Y-m-d'))->unique()->values()->all();
                return [
                    'nombre' => $modulo->nombre_modulo,
                    'fechas' => $fechas,
                    'clases' => $clasesModulo,
                ];
            }

            // Fallback teórico solo si el módulo aún no tiene ninguna clase creada
            $fechas = [];
            if ($modulo->fecha_inicio && $modulo->fecha_fin && $diasSemana) {
                $inicio = \Carbon\Carbon::parse($modulo->fecha_inicio);
                $fin = \Carbon\Carbon::parse($modulo->fecha_fin);
                $fecha = $inicio->copy();
                while ($fecha->lte($fin)) {
                    if (in_array((int)$fecha->format('N'), $diasSemana)) {
                        $fechas[$fecha->format('Y-m-d')] = true;
                    }
                    $fecha->addDay();
                }
            }
            ksort($fechas);
            return [
                'nombre' => $modulo->nombre_modulo,
                'fechas' => array_keys($fechas),
                'clases' => collect(),
            ];
        });

        $todasLasClases = $modulos->flatMap(fn($m) => $m['clases']);
        $claseIds = $todasLasClases->pluck('id')->filter()->all();

        // Participantes con asistencia
        $participantes = $curso->matriculas->map(function ($matricula) use ($modulos, $claseIds) {
            $persona = $matricula->estudiante;
            $sol = $matricula->solicitudInscripcion;
            $externo = $sol?->participanteExterno;

            $asistencias = collect();
            if (!empty($claseIds)) {
                $asistencias = Asistencia::where('matricula_id', $matricula->id)
                    ->whereIn('clase_id', $claseIds)
                    ->get()
                    ->keyBy('clase_id');
            }

            $asistenciasMap = [];
            $conteoC = 0;
            $conteoF = 0;

            foreach ($modulos as $mod) {
                $clasesPorFecha = $mod['clases']->keyBy(fn($c) => $c->fecha_clase->format('Y-m-d'));
                foreach ($mod['fechas'] as $fechaStr) {
                    $clase = $clasesPorFecha->get($fechaStr);
                    $a = $clase ? $asistencias->get($clase->id) : null;
                    if ($a && $a->asistio) {
                        $asistenciasMap[] = 'X';
                        $conteoC++;
                    } elseif ($a && !$a->asistio) {
                        $asistenciasMap[] = 'F';
                        $conteoF++;
                    } else {
                        $asistenciasMap[] = null;
                    }
                }
            }

            $ciudadStr = $persona?->getAttribute('ciudad') ?? $externo?->getAttribute('ciudad') ?? '';

            return [
                'nombres' => $persona?->nombres ?? $externo?->nombres ?? '',
                'apellidos' => $persona?->apellidos ?? $externo?->apellidos ?? '',
                'cedula' => $persona?->cedula ?? $externo?->cedula ?? '',
                'telefono' => $persona?->celular ?? $externo?->celular ?? '',
                'ciudad' => $ciudadStr,
                'conteo_c' => $conteoC,
                'conteo_f' => $conteoF,
                'asistencias' => $asistenciasMap,
            ];
        });

        $modulosPayload = $modulos->map(fn($m) => [
            'nombre' => $m['nombre'],
            'fechas' => $m['fechas'],
        ]);

        $horario = '';
        if ($todasLasClases->isNotEmpty()) {
            $diasClases = $todasLasClases->map(fn($c) => (int)$c->fecha_clase->format('N'))
                ->unique()
                ->sort()
                ->map(fn($d) => [1=>'Lun',2=>'Mar',3=>'Mié',4=>'Jue',5=>'Vie',6=>'Sáb',7=>'Dom'][$d] ?? '')
                ->filter()
                ->implode(', ');
            $primeraClase = $todasLasClases->first();
            $hIni = $primeraClase->hora_inicio ? substr($primeraClase->hora_inicio, 0, 5) : ($curso->horario?->hora_inicio ? substr($curso->horario->hora_inicio, 0, 5) : '');
            $hFin = $primeraClase->hora_fin ? substr($primeraClase->hora_fin, 0, 5) : ($curso->horario?->hora_fin ? substr($curso->horario->hora_fin, 0, 5) : '');
            $horario = $diasClases ? "{$diasClases} {$hIni}-{$hFin}" : '';
        } elseif ($curso->horario) {
            $dias = $curso->horario->diasSemana
                ->sortBy('dia_semana')
                ->map(fn($d) => [1=>'Lun',2=>'Mar',3=>'Mié',4=>'Jue',5=>'Vie',6=>'Sáb',7=>'Dom'][(int)$d->dia_semana] ?? '')
                ->implode(', ');
            $hIni = $curso->horario->hora_inicio ? substr($curso->horario->hora_inicio, 0, 5) : '';
            $hFin = $curso->horario->hora_fin ? substr($curso->horario->hora_fin, 0, 5) : '';
            $horario = $dias ? "{$dias} {$hIni}-{$hFin}" : '';
        }

        return response()->json([
            'info' => [
                'nombre' => $curso->nombre_instancia,
                'instructor' => $curso->docente ? trim("{$curso->docente->nombres} {$curso->docente->apellidos}") : '',
                'ciudad' => $curso->ciudad?->nombre ?? '',
                'horario' => $horario,
                'fecha_inicio' => $curso->fecha_inicio?->format('Y-m-d'),
                'fecha_fin' => $curso->fecha_fin?->format('Y-m-d'),
            ],
            'modulos' => $modulosPayload,
            'participantes' => $participantes,
        ]);
    }

    public function estadisticas($id)
    {
        $curso = CursoAbierto::findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $curso->id,
                'nombre' => $curso->nombre_instancia,
                'matriculas_totales' => $curso->obtenerCountMatriculas(),
                'espacios_disponibles' => $curso->obtenerEspaciosDisponibles(),
                'porcentaje_ocupacion' => $curso->getPorcentajeOcupacion(),
                'esta_lleno' => $curso->estaLleno(),
                'esta_vigente' => $curso->estaVigente(),
            ]
        ]);
    }

    /**
     * Verifica que las fechas de los módulos estén contenidas en el período
     * declarado por el CursoAbierto. Los módulos sin fechas siguen siendo
     * válidos porque el esquema actual permite fechas nulas.
     */
    private function validateModuleDateCoherence(?string $courseStart, ?string $courseEnd, iterable $modules): void
    {
        $courseStartDate = $courseStart ? Carbon::parse($courseStart)->startOfDay() : null;
        $courseEndDate = $courseEnd ? Carbon::parse($courseEnd)->endOfDay() : null;

        foreach ($modules as $index => $module) {
            $moduleStart = is_array($module)
                ? ($module['fecha_inicio'] ?? null)
                : ($module->fecha_inicio ?? null);
            $moduleEnd = is_array($module)
                ? ($module['fecha_fin'] ?? null)
                : ($module->fecha_fin ?? null);

            if (!$moduleStart && !$moduleEnd) {
                continue;
            }

            if ($moduleStart && $moduleEnd) {
                $moduleStartDate = Carbon::parse($moduleStart)->startOfDay();
                $moduleEndDate = Carbon::parse($moduleEnd)->endOfDay();

                if ($moduleStartDate->gt($moduleEndDate)) {
                    throw ValidationException::withMessages([
                        "modulos.{$index}.fecha_fin" => 'La fecha de inicio del módulo no puede ser posterior a su fecha de fin.',
                    ]);
                }
            }
        }
    }
}
