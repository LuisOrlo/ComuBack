<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PerfilController;
use App\Http\Controllers\Estudiantes\EstudianteController;
use App\Http\Controllers\Api\CatalogoCursoController;
use App\Http\Controllers\Api\CursoAbiertoController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\ModuloController;
use App\Http\Controllers\Api\MatriculaController;
use App\Http\Controllers\Api\NotaController;
use App\Http\Controllers\Api\CambioHorarioController;
use App\Http\Controllers\Api\CourseTransferController;
use App\Http\Controllers\Api\TrasladoModuloController;
use App\Http\Controllers\Api\BulkOperationsController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TallerController;
use App\Http\Controllers\Api\HorarioTallerController;
use App\Http\Controllers\Api\InscripcionTallerController;
use App\Http\Controllers\Api\ClienteExternoController;
use App\Http\Controllers\Api\ParticipanteExternoController;
use App\Http\Controllers\Api\AsistenciaTallerController;
use App\Http\Controllers\Api\CursoPersonalizadoController;
use App\Http\Controllers\Api\FileUploadController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\StaffRegistrationController;
use App\Http\Controllers\Api\StudentProfileController;
use App\Http\Controllers\Api\CiudadController;
use App\Http\Controllers\Api\PersonaController;
use App\Http\Controllers\Api\InstructorController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\AsistenciaStaffController;
use App\Http\Controllers\Api\HorasInstructorController;
use App\Http\Controllers\Api\AulaController;
use App\Http\Controllers\Api\CertificadoController;
use App\Http\Controllers\Api\FileAccessController;
use App\Http\Controllers\Api\ReservaAulaController;
use App\Http\Controllers\Api\ClaseController;
use App\Http\Controllers\Api\EquipoController;
use App\Http\Controllers\Api\AlquilerEquipoController;
use App\Http\Controllers\Api\PaquetePodcastController;
use App\Http\Controllers\Api\ReservaPodcastController;
use App\Http\Controllers\Api\TrabajoEdicionController;
use App\Http\Controllers\Api\TarifaRadioController;
use App\Http\Controllers\Api\ReservaRadioController;
use App\Http\Controllers\Api\SetController;
use App\Http\Controllers\Api\ReservaSetController;
use App\Http\Controllers\Api\ServicioStreamingController;
use App\Http\Controllers\Api\InstructorPortalController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\EstadisticasController;
use App\Http\Controllers\Api\EgresoController;
use App\Http\Controllers\Api\SecretariaDashboardController;
use App\Http\Controllers\Api\SecretariaFinanceController;
use App\Http\Controllers\Api\AgendaController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\RecordatorioController;
use App\Http\Controllers\Api\InteresadosController;
use App\Http\Controllers\Api\DocumentoArchivoController;
use App\Http\Controllers\Api\TareaStaffController;
use App\Http\Controllers\Imports\StudentImportController;
use Illuminate\Support\Facades\Route;



    // ========================================================================
    // PUBLIC ROUTES - REGISTRATION MODULE (FASE 12)
    // ========================================================================

    // Catálogo de cursos disponibles (público)
    Route::get('catalogo-cursos/disponibles', [CatalogoCursoController::class, 'disponibles'])
        ->name('catalogo-cursos.disponibles');

    // Crear nueva solicitud de inscripción (público)
    Route::post('registrations', [RegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('registrations.store');

    // Validar existencia de cédula antes de matricular (público)
    Route::post('matriculas/validar-cedula', [RegistrationController::class, 'validarCedula'])
        ->middleware('throttle:30,1')
        ->name('matriculas.validar-cedula');

    // Inscripción pública a taller
    Route::post('talleres/inscribir', [InscripcionTallerController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('talleres.inscribir.publico');

    // Upload de comprobante (público para matrícula)
    Route::post('upload/comprobante', [FileUploadController::class, 'uploadComprobante'])
        ->middleware('throttle:5,1')
        ->name('upload.comprobante');

    // Upload de cédula (público para matrícula)
    Route::post('upload/cedula', [FileUploadController::class, 'uploadCedula'])
        ->middleware('throttle:5,1')
        ->name('upload.cedula');

    // Upload de comprobante para taller (público)
    Route::post('talleres/inscripciones/{id}/upload-comprobante', [InscripcionTallerController::class, 'uploadComprobante'])
        ->middleware('throttle:5,1')
        ->name('talleres.upload-comprobante.publico');

    // Upload de cédula para taller (público)
    Route::post('talleres/inscripciones/{id}/upload-cedula', [InscripcionTallerController::class, 'uploadCedula'])
        ->middleware('throttle:5,1')
        ->name('talleres.upload-cedula.publico');

    // Catálogo de cursos (público, solo lectura)
    Route::get('catalogo-cursos', [CatalogoCursoController::class, 'index'])
        ->name('public.catalogo-cursos.index');

    // Cursos abiertos (público, solo lectura para matrícula)
    Route::get('cursos-abiertos', [CursoAbiertoController::class, 'disponibles'])
        ->name('public.cursos-abiertos.index');
    Route::get('cursos-publicos', [CursoAbiertoController::class, 'carteleraPublica'])
        ->name('public.cursos-publicos.index');
    Route::get('cursos-abiertos/{id}/publico', [CursoAbiertoController::class, 'showPublico'])
        ->name('public.cursos-abiertos.show');
    Route::get('academic/cursos-abiertos/{id}/publico', [CursoAbiertoController::class, 'showPublico'])
        ->name('public.academic.cursos-abiertos.show');

    // Talleres (público, solo lectura para matrícula)
    Route::get('talleres', [TallerController::class, 'disponiblesPublico'])
        ->name('public.talleres.index');

    // Cursos personalizados disponibles para el formulario público
    Route::get('cursos-personalizados/disponibles', [CursoPersonalizadoController::class, 'index'])
        ->defaults('publico', true)
        ->name('public.cursos-personalizados.index');

    // ========================================================================
    // PUBLIC ROUTES - CERTIFICADOS (VERIFICACIÓN PÚBLICA)
    // ========================================================================
    Route::get('verificar-certificados', [CertificadoController::class, 'verificarPorCedula'])
        ->name('public.verificar-certificados');
    Route::get('verificar-certificados/codigo/{codigo}', [CertificadoController::class, 'verificarPorCodigo'])
        ->name('public.verificar-certificados.codigo');
    Route::get('certificados/{id}/descargar', [CertificadoController::class, 'descargarPdf'])
        ->name('public.certificados.descargar');
    // ========================================================================

    // ========================================================================
    // PUBLIC ROUTES - AGENDA PÚBLICA (READ ONLY)
    // ========================================================================
    Route::prefix('agenda-publica')->group(function () {
        Route::get('/', [AgendaController::class, 'index'])->name('public.agenda.index');
        Route::get('{tipo_evento}/{referencia_id}', [AgendaController::class, 'show'])->name('public.agenda.show');
    });

    // ========================================================================
    // PUBLIC ROUTES - DOCUMENTOS Y ARCHIVOS (READ ONLY & DOWNLOAD)
    // ========================================================================
    Route::get('public/documentos', [DocumentoArchivoController::class, 'indexPublico'])
        ->name('public.documentos.index');
    Route::get('public/documentos/{id}/descargar', [DocumentoArchivoController::class, 'descargar'])
        ->name('public.documentos.descargar');

    // ========================================================================
    // PUBLIC ROUTES - CIUDADES (READ ONLY)
    // ========================================================================
    Route::get('ciudades/todas/sin-paginacion', [CiudadController::class, 'todas'])
        ->name('ciudades.todas');

    Route::prefix('auth')->group(function () {
        Route::post('iniciar-sesion', [AuthController::class, 'login'])
            ->middleware('throttle:30,1')
            ->name('auth.iniciar-sesion');
        Route::post('cerrar-sesion', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum')
            ->name('auth.cerrar-sesion');
        Route::post('cerrar-todas-sesiones', [AuthController::class, 'logoutAll'])
            ->middleware('auth:sanctum')
            ->name('auth.cerrar-todas-sesiones');
    });

    Route::middleware('auth:sanctum')->prefix('perfil')->group(function () {
        Route::get('/', [PerfilController::class, 'mostrar'])->name('perfil.mostrar');
        Route::put('/', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');

        // Descarga de archivos protegidos (cédulas, comprobantes)
        Route::get('archivos/{filename}', [FileAccessController::class, 'serve'])
            ->name('archivos.serve');
        
        // ========================================================================
        // STUDENT PROFILE - MY REGISTRATIONS (FASE 12)
        // ========================================================================
        Route::prefix('solicitudes-inscripcion')->group(function () {
            Route::get('/', [StudentProfileController::class, 'mySolicitudes'])->name('mi-perfil.solicitudes');
        });

        Route::prefix('cursos-completados')->group(function () {
            Route::get('/', [StudentProfileController::class, 'completedCourses'])->name('mi-perfil.cursos-completados');
        });
    });

    Route::middleware(['auth:sanctum', 'role:Administrador|Secretaria'])->prefix('personas/estudiantes')->group(function () {
        Route::get('/', [EstudianteController::class, 'index'])->name('estudiantes.index');
        Route::post('/', [EstudianteController::class, 'store'])->name('estudiantes.store');

        // ========================================================================
        // RUTAS NOMBRADAS (deben ir antes de {estudiante} parametrizado)
        // ========================================================================
        Route::get('stats', [EstudianteController::class, 'stats'])->name('estudiantes.stats');
        Route::get('segmentos', [EstudianteController::class, 'segments'])->name('estudiantes.segments');
        Route::post('segmentos', [EstudianteController::class, 'storeSegment'])->name('estudiantes.segments.store');
        Route::delete('segmentos/{segmento}', [EstudianteController::class, 'destroySegment'])->name('estudiantes.segments.destroy');
        Route::get('segmentos/{segmento}/students', [EstudianteController::class, 'segmentStudents'])->name('estudiantes.segments.students');
        Route::post('importar', [EstudianteController::class, 'importStudents'])->name('estudiantes.import');
        Route::post('importar/validar', [EstudianteController::class, 'validateImport'])->name('estudiantes.import.validate');
        Route::post('exportar', [EstudianteController::class, 'exportStudents'])->name('estudiantes.export');
        Route::post('eliminar-lote', [EstudianteController::class, 'destroyMany'])->name('estudiantes.destroy-many');
        Route::get('buscar', [EstudianteController::class, 'buscar'])->name('estudiantes.buscar');
        Route::get('ciudades', [EstudianteController::class, 'ciudades'])->name('estudiantes.ciudades');

        // ========================================================================
        // RUTAS PARAMETRIZADAS POR ESTUDIANTE
        // ========================================================================
        Route::get('{estudiante}/asistencias', [EstudianteController::class, 'detalleAsistencias'])->name('estudiantes.asistencias');
        Route::get('{estudiante}/academic-profile', [EstudianteController::class, 'academicProfile'])->name('estudiantes.academic-profile');
        Route::get('{estudiante}/financial-profile', [EstudianteController::class, 'financialProfile'])->name('estudiantes.financial-profile');
        Route::get('{estudiante}/vinculaciones', [EstudianteController::class, 'resumenVinculaciones'])->name('estudiantes.vinculaciones');
        Route::get('{estudiante}', [EstudianteController::class, 'show'])->name('estudiantes.show');
        Route::put('{estudiante}', [EstudianteController::class, 'update'])->name('estudiantes.update');
        Route::delete('{estudiante}', [EstudianteController::class, 'destroy'])->name('estudiantes.destroy');
    });

    Route::middleware(['auth:sanctum', 'role:Administrador|Secretaria'])
        ->prefix('imports/students')
        ->group(function () {
            Route::post('preview', [StudentImportController::class, 'preview'])->name('imports.students.preview');
            Route::post('execute', [StudentImportController::class, 'execute'])->name('imports.students.execute');
        });

    // ========================================================================
    // ACADEMIC MODULE - CURSOS REGULARES (FASE 3)
    // ========================================================================

    Route::middleware(['auth:sanctum', 'role:Administrador|Secretaria'])->prefix('academic')->group(function () {

        // CIUDADES (CRUD COMPLETO)
        Route::prefix('ciudades')->group(function () {
            Route::get('/', [CiudadController::class, 'index'])->name('ciudades.index');
            Route::post('/', [CiudadController::class, 'store'])->name('ciudades.store');
            Route::get('{id}', [CiudadController::class, 'show'])->name('ciudades.show');
            Route::put('{id}', [CiudadController::class, 'update'])->name('ciudades.update');
            Route::delete('{id}', [CiudadController::class, 'destroy'])->name('ciudades.destroy');
        });

        // ========================================================================
        // PERSONAS (ADMINISTRACIÓN DE PERSONAL)
        // ========================================================================
        Route::prefix('personas')->middleware('permission:gestionar_personal')->group(function () {
            Route::get('/', [PersonaController::class, 'index'])->name('personas.index');
            Route::post('completo', [PersonaController::class, 'storeCompleto'])->name('personas.store-completo');
            Route::post('/', [PersonaController::class, 'store'])->name('personas.store');
            Route::get('{id}', [PersonaController::class, 'show'])->name('personas.show');
            Route::put('{id}', [PersonaController::class, 'update'])->name('personas.update');
            Route::delete('{id}', [PersonaController::class, 'destroy'])->name('personas.destroy');
            Route::post('{id}/cuenta', [PersonaController::class, 'crearCuenta'])
                ->middleware('permission:gestionar_cuentas_sistema')
                ->name('personas.crear-cuenta');
            Route::put('{id}/cuenta', [PersonaController::class, 'actualizarCuenta'])
                ->middleware('permission:gestionar_cuentas_sistema')
                ->name('personas.actualizar-cuenta');
            Route::delete('{id}/archivo', [PersonaController::class, 'deleteArchivo'])->name('personas.delete-archivo');
        });

        // INSTRUCTORES
        Route::prefix('instructores')->group(function () {
            Route::get('/', [InstructorController::class, 'index'])->middleware('permission:gestionar_personal')->name('instructores.index');
            Route::get('disponibles', [InstructorController::class, 'disponibles'])->name('instructores.disponibles');
            Route::get('{id}', [InstructorController::class, 'show'])->middleware('permission:gestionar_personal')->name('instructores.show');
            Route::get('{id}/detalle', [InstructorController::class, 'detalle'])->middleware('permission:gestionar_personal')->name('instructores.detalle');
            Route::post('{id}/perfil', [InstructorController::class, 'updatePerfil'])->middleware('permission:gestionar_personal')->name('instructores.update-perfil');
            Route::patch('{id}/estado', [InstructorController::class, 'setActivo'])->middleware('permission:gestionar_personal')->name('instructores.estado');
            Route::get('{id}/cursos', [InstructorController::class, 'cursos'])->middleware('permission:gestionar_personal')->name('instructores.cursos');
            Route::get('{id}/talleres', [InstructorController::class, 'talleres'])->middleware('permission:gestionar_personal')->name('instructores.talleres');
            Route::get('{id}/horas', [InstructorController::class, 'horas'])->middleware('permission:gestionar_personal')->name('instructores.horas');
            Route::post('{id}/hoja-vida', [InstructorController::class, 'subirHojaVida'])->middleware('permission:gestionar_personal')->name('instructores.hoja-vida.subir');
            Route::get('{id}/hoja-vida', [InstructorController::class, 'verHojaVida'])->middleware('permission:gestionar_personal')->name('instructores.hoja-vida.ver');
            Route::delete('{id}/hoja-vida', [InstructorController::class, 'eliminarHojaVida'])->middleware('permission:gestionar_personal')->name('instructores.hoja-vida.eliminar');
         });

        // SOLICITUDES DE INSCRIPCIÓN (aprobación)
        Route::prefix('solicitudes-inscripcion')->group(function () {
            Route::get('/', [StaffRegistrationController::class, 'index'])->name('solicitudes-inscripcion.index');
            Route::get('cursos-con-solicitudes', [StaffRegistrationController::class, 'cursosConSolicitudes'])->name('solicitudes-inscripcion.cursos');
            Route::get('ciudades-con-solicitudes', [StaffRegistrationController::class, 'ciudadesConSolicitudes'])->name('solicitudes-inscripcion.ciudades');
            Route::get('{id}', [StaffRegistrationController::class, 'show'])->name('solicitudes-inscripcion.show');
            Route::post('{id}/validar', [StaffRegistrationController::class, 'approve'])->name('solicitudes-inscripcion.approve');
            Route::post('{id}/rechazar', [StaffRegistrationController::class, 'reject'])->name('solicitudes-inscripcion.reject');
            Route::post('{id}/cancelar', [StaffRegistrationController::class, 'cancel'])->name('solicitudes-inscripcion.cancel');
            Route::patch('{id}/actualizar-estudiante', [StaffRegistrationController::class, 'updateEstudiante'])->name('solicitudes-inscripcion.update-estudiante');
            Route::patch('{id}/actualizar-pago', [StaffRegistrationController::class, 'updatePago'])->name('solicitudes-inscripcion.update-pago');
            Route::patch('{id}/actualizar-curso', [StaffRegistrationController::class, 'updateCurso'])->name('solicitudes-inscripcion.update-curso');
            Route::patch('{id}/actualizar-lineas-pago', [StaffRegistrationController::class, 'updateLineasPago'])->name('solicitudes-inscripcion.update-lineas-pago');
            Route::post('{id}/reconciliar-curso', [StaffRegistrationController::class, 'reconciliarCurso'])->name('solicitudes-inscripcion.reconciliar-curso');
            Route::post('{id}/cedula', [StaffRegistrationController::class, 'uploadCedula'])->name('solicitudes-inscripcion.cedula');
            Route::post('{id}/comprobante', [StaffRegistrationController::class, 'uploadComprobante'])->name('solicitudes-inscripcion.comprobante');
            Route::get('{id}/adjacent', [StaffRegistrationController::class, 'adjacent'])->name('solicitudes-inscripcion.adjacent');
            Route::delete('{id}/archivo', [StaffRegistrationController::class, 'deleteArchivo'])->name('solicitudes-inscripcion.delete-archivo');
            Route::delete('{id}', [StaffRegistrationController::class, 'destroy'])->name('solicitudes-inscripcion.destroy');
        });

        // STAFF
        Route::prefix('staff')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('staff.index');
            Route::get('{id}', [StaffController::class, 'show'])->name('staff.show');
            Route::post('{id}/perfil', [StaffController::class, 'updatePerfil'])->name('staff.update-perfil');
            Route::get('{id}/asistencia', [StaffController::class, 'asistencia'])->name('staff.asistencia');
        });

        // ASISTENCIA STAFF
        Route::prefix('asistencia-staff')->group(function () {
            Route::get('/', [AsistenciaStaffController::class, 'index'])->name('asistencia-staff.index');
            Route::post('/', [AsistenciaStaffController::class, 'store'])->name('asistencia-staff.store');
            Route::put('{id}', [AsistenciaStaffController::class, 'update'])->name('asistencia-staff.update');
            Route::delete('{id}', [AsistenciaStaffController::class, 'destroy'])->name('asistencia-staff.destroy');
        });

        // CONTROL DE TAREAS STAFF
        Route::prefix('ops/tareas')->group(function () {
            Route::get('/', [TareaStaffController::class, 'index']);
            Route::post('/', [TareaStaffController::class, 'store']);
            Route::put('{id}', [TareaStaffController::class, 'update']);
            Route::patch('{id}/estado', [TareaStaffController::class, 'cambiarEstado']);
            Route::delete('{id}', [TareaStaffController::class, 'destroy']);
        });
        Route::get('ops/staff-disponible', [TareaStaffController::class, 'staffDisponible']);

        // CLASES (gestion de dias de clase)
        Route::prefix('clases')->group(function () {
            Route::get('{id}', [ClaseController::class, 'show'])->name('clases.show');
            Route::put('{id}', [ClaseController::class, 'update'])->name('clases.update');
            Route::delete('{id}', [ClaseController::class, 'destroy'])->name('clases.destroy');
        });

        // HORAS INSTRUCTOR
        Route::prefix('horas-instructor')->group(function () {
            Route::get('/', [HorasInstructorController::class, 'index'])->name('horas-instructor.index');
            Route::post('/', [HorasInstructorController::class, 'store'])->name('horas-instructor.store');
            Route::put('{id}', [HorasInstructorController::class, 'update'])->name('horas-instructor.update');
            Route::delete('{id}', [HorasInstructorController::class, 'destroy'])->name('horas-instructor.destroy');
            Route::post('bulk/pagar', [HorasInstructorController::class, 'bulkPagar'])->name('horas-instructor.bulk-pagar');
        });

        // CATALOGO CURSOS
        Route::prefix('catalogos-cursos')->group(function () {
            Route::get('/', [CatalogoCursoController::class, 'index'])->name('catalogos.index');
            Route::post('/', [CatalogoCursoController::class, 'store'])->name('catalogos.store');
            Route::get('{id}', [CatalogoCursoController::class, 'show'])->name('catalogos.show');
            Route::put('{id}', [CatalogoCursoController::class, 'update'])->name('catalogos.update');
            Route::delete('{id}', [CatalogoCursoController::class, 'destroy'])->name('catalogos.destroy');
        });

        // CURSOS ABIERTOS
        Route::prefix('cursos-abiertos')->group(function () {
            Route::get('/', [CursoAbiertoController::class, 'index'])->name('cursos-abiertos.index');
            Route::post('/', [CursoAbiertoController::class, 'store'])->name('cursos-abiertos.store');
            Route::get('{id}', [CursoAbiertoController::class, 'show'])->name('cursos-abiertos.show');
            Route::put('{id}', [CursoAbiertoController::class, 'update'])->name('cursos-abiertos.update');
            Route::put('{id}/clases', [CursoAbiertoController::class, 'sincronizarClases'])->name('cursos-abiertos.sincronizar-clases');
            Route::delete('{id}', [CursoAbiertoController::class, 'destroy'])->name('cursos-abiertos.destroy');
            Route::get('{id}/horarios', [CursoAbiertoController::class, 'horarios'])->name('cursos-abiertos.horarios');
            Route::get('{id}/matriculas', [CursoAbiertoController::class, 'matriculas'])->name('cursos-abiertos.matriculas');
            Route::get('{id}/modulos', [CursoAbiertoController::class, 'modulos'])->name('cursos-abiertos.modulos');
            Route::get('{id}/estadisticas', [CursoAbiertoController::class, 'estadisticas'])->name('cursos-abiertos.estadisticas');
            Route::get('{id}/exportar', [CursoAbiertoController::class, 'exportar'])->name('cursos-abiertos.exportar');
            Route::get('{id}/asistencia-pdf', [CursoAbiertoController::class, 'asistenciaPDF'])->name('cursos-abiertos.asistencia-pdf');
        });

        // HORARIOS
        Route::prefix('horarios')->group(function () {
            Route::get('/', [HorarioController::class, 'index'])->name('horarios.index');
            Route::post('/', [HorarioController::class, 'store'])->name('horarios.store');
            Route::get('{id}', [HorarioController::class, 'show'])->name('horarios.show');
            Route::put('{id}', [HorarioController::class, 'update'])->name('horarios.update');
            Route::delete('{id}', [HorarioController::class, 'destroy'])->name('horarios.destroy');
            Route::get('{id}/matriculas', [HorarioController::class, 'matriculas'])->name('horarios.matriculas');
            Route::get('{id}/descripcion', [HorarioController::class, 'descripcion'])->name('horarios.descripcion');
        });

        // MODULOS
        Route::prefix('modulos')->group(function () {
            Route::get('/', [ModuloController::class, 'index'])->name('modulos.index');
            Route::post('/', [ModuloController::class, 'store'])->name('modulos.store');
            Route::get('{id}', [ModuloController::class, 'show'])->name('modulos.show');
            Route::put('{id}', [ModuloController::class, 'update'])->name('modulos.update');
            Route::delete('{id}', [ModuloController::class, 'destroy'])->name('modulos.destroy');
            Route::get('{id}/notas', [ModuloController::class, 'notas'])->name('modulos.notas');
            Route::get('{id}/estadisticas', [ModuloController::class, 'estadisticas'])->name('modulos.estadisticas');
        });

        // SERVICIOS - AULAS
        Route::prefix('servicios/aulas')->group(function () {
            Route::get('/', [AulaController::class, 'index'])->name('aulas.index');
            Route::post('/', [AulaController::class, 'store'])->name('aulas.store');
            Route::get('{id}', [AulaController::class, 'show'])->name('aulas.show');
            Route::put('{id}', [AulaController::class, 'update'])->name('aulas.update');
            Route::delete('{id}', [AulaController::class, 'destroy'])->name('aulas.destroy');
        });

        // SERVICIOS - RESERVAS DE AULAS
        Route::prefix('servicios/reservas-aulas')->group(function () {
            Route::get('/', [ReservaAulaController::class, 'index'])->name('reservas-aulas.index');
            Route::post('/', [ReservaAulaController::class, 'store'])->name('reservas-aulas.store');
            Route::post('lote', [ReservaAulaController::class, 'storeBatch'])->name('reservas-aulas.store-batch');
            Route::get('{id}', [ReservaAulaController::class, 'show'])->name('reservas-aulas.show');
            Route::put('{id}', [ReservaAulaController::class, 'update'])->name('reservas-aulas.update');
            Route::delete('{id}', [ReservaAulaController::class, 'destroy'])->name('reservas-aulas.destroy');
        });

        // SERVICIOS - SETS
        Route::prefix('servicios/sets')->group(function () {
            Route::get('/', [SetController::class, 'index'])->name('sets.index');
            Route::post('/', [SetController::class, 'store'])->name('sets.store');
            Route::get('{id}', [SetController::class, 'show'])->name('sets.show');
            Route::put('{id}', [SetController::class, 'update'])->name('sets.update');
            Route::delete('{id}', [SetController::class, 'destroy'])->name('sets.destroy');
        });

        // SERVICIOS - RESERVAS DE SETS
        Route::prefix('servicios/reservas-sets')->group(function () {
            Route::get('/', [ReservaSetController::class, 'index'])->name('reservas-sets.index');
            Route::post('/', [ReservaSetController::class, 'store'])->name('reservas-sets.store');
            Route::get('{id}', [ReservaSetController::class, 'show'])->name('reservas-sets.show');
            Route::put('{id}', [ReservaSetController::class, 'update'])->name('reservas-sets.update');
            Route::delete('{id}', [ReservaSetController::class, 'destroy'])->name('reservas-sets.destroy');
        });

        // SERVICIOS - CLIENTES EXTERNOS
        Route::prefix('servicios/clientes-externos')->group(function () {
            Route::get('/', [ClienteExternoController::class, 'index'])->name('clientes-externos.index');
            Route::post('/', [ClienteExternoController::class, 'store'])->name('clientes-externos.store');
            Route::get('{id}', [ClienteExternoController::class, 'show'])->name('clientes-externos.show');
            Route::put('{id}', [ClienteExternoController::class, 'update'])->name('clientes-externos.update');
            Route::delete('{id}', [ClienteExternoController::class, 'destroy'])->name('clientes-externos.destroy');
            Route::post('buscar-cedula', [ClienteExternoController::class, 'buscarCedula'])
                ->middleware('throttle:5,1')
                ->name('clientes-externos.buscar-cedula');
            Route::get('{id}/reservas', [ClienteExternoController::class, 'reservas'])->name('clientes-externos.reservas');
            Route::get('{id}/financial', [ClienteExternoController::class, 'financial'])->name('clientes-externos.financial');
        });

        // SERVICIOS - EQUIPOS
        Route::prefix('servicios/equipos')->group(function () {
            Route::get('/', [EquipoController::class, 'index'])->name('equipos.index');
            Route::post('/', [EquipoController::class, 'store'])->name('equipos.store');
            Route::get('{id}', [EquipoController::class, 'show'])->name('equipos.show');
            Route::match(['put', 'post'], '{id}', [EquipoController::class, 'update'])->name('equipos.update');
            Route::delete('{id}', [EquipoController::class, 'destroy'])->name('equipos.destroy');
            Route::delete('{id}/archivo', [EquipoController::class, 'deleteArchivo'])->name('equipos.delete-archivo');
        });

        // SERVICIOS - ALQUILERES DE EQUIPOS
        Route::prefix('servicios/alquileres-equipos')->group(function () {
            Route::get('/', [AlquilerEquipoController::class, 'index'])->name('alquileres-equipos.index');
            Route::post('/', [AlquilerEquipoController::class, 'store'])->name('alquileres-equipos.store');
            Route::get('vencidos', [AlquilerEquipoController::class, 'vencidos'])->name('alquileres-equipos.vencidos');
            Route::post('{id}/entregar', [AlquilerEquipoController::class, 'entregar'])->name('alquileres-equipos.entregar');
            Route::get('{id}', [AlquilerEquipoController::class, 'show'])->name('alquileres-equipos.show');
            Route::put('{id}', [AlquilerEquipoController::class, 'update'])->name('alquileres-equipos.update');
            Route::post('{id}/devolver', [AlquilerEquipoController::class, 'devolver'])->name('alquileres-equipos.devolver');
            Route::delete('{id}', [AlquilerEquipoController::class, 'destroy'])->name('alquileres-equipos.destroy');
        });

        // SERVICIOS - PAQUETES PODCAST
        Route::prefix('servicios/paquetes-podcast')->group(function () {
            Route::get('/', [PaquetePodcastController::class, 'index'])->name('paquetes-podcast.index');
            Route::post('/', [PaquetePodcastController::class, 'store'])->name('paquetes-podcast.store');
            Route::get('{id}', [PaquetePodcastController::class, 'show'])->name('paquetes-podcast.show');
            Route::put('{id}', [PaquetePodcastController::class, 'update'])->name('paquetes-podcast.update');
            Route::delete('{id}', [PaquetePodcastController::class, 'destroy'])->name('paquetes-podcast.destroy');
        });

        // SERVICIOS - RESERVAS PODCAST
        Route::prefix('servicios/reservas-podcast')->group(function () {
            Route::get('/', [ReservaPodcastController::class, 'index'])->name('reservas-podcast.index');
            Route::post('/', [ReservaPodcastController::class, 'store'])->name('reservas-podcast.store');
            Route::post('lote', [ReservaPodcastController::class, 'storeBatch'])->name('reservas-podcast.store-batch');
            Route::get('{id}', [ReservaPodcastController::class, 'show'])->name('reservas-podcast.show');
            Route::put('{id}', [ReservaPodcastController::class, 'update'])->name('reservas-podcast.update');
            Route::delete('{id}', [ReservaPodcastController::class, 'destroy'])->name('reservas-podcast.destroy');
            Route::post('{id}/pago', [ReservaPodcastController::class, 'registrarPago'])->name('reservas-podcast.pago');
            Route::post('{id}/estado', [ReservaPodcastController::class, 'cambiarEstado'])->name('reservas-podcast.estado');
        });

        // SERVICIOS - TRABAJOS EDICION DE VIDEO
        Route::prefix('servicios/trabajos-edicion')->group(function () {
            Route::get('/', [TrabajoEdicionController::class, 'index'])->name('trabajos-edicion.index');
            Route::post('/', [TrabajoEdicionController::class, 'store'])->name('trabajos-edicion.store');
            Route::get('{id}', [TrabajoEdicionController::class, 'show'])->name('trabajos-edicion.show');
            Route::put('{id}', [TrabajoEdicionController::class, 'update'])->name('trabajos-edicion.update');
            Route::delete('{id}', [TrabajoEdicionController::class, 'destroy'])->name('trabajos-edicion.destroy');
            Route::post('{id}/entregar', [TrabajoEdicionController::class, 'registrarEntrega'])->name('trabajos-edicion.entregar');
            Route::post('{id}/cobro', [TrabajoEdicionController::class, 'registrarCobro'])->name('trabajos-edicion.cobro');
        });

        // Servicios - Radio
        Route::prefix('servicios/tarifas-radio')->group(function () {
            Route::get('/', [TarifaRadioController::class, 'index'])->name('tarifas-radio.index');
            Route::post('/', [TarifaRadioController::class, 'store'])->name('tarifas-radio.store');
            Route::get('{id}', [TarifaRadioController::class, 'show'])->name('tarifas-radio.show');
            Route::put('{id}', [TarifaRadioController::class, 'update'])->name('tarifas-radio.update');
            Route::delete('{id}', [TarifaRadioController::class, 'destroy'])->name('tarifas-radio.destroy');
        });

        Route::prefix('servicios/reservas-radio')->group(function () {
            Route::get('/', [ReservaRadioController::class, 'index'])->name('reservas-radio.index');
            Route::post('/', [ReservaRadioController::class, 'store'])->name('reservas-radio.store');
            Route::post('lote', [ReservaRadioController::class, 'storeBatch'])->name('reservas-radio.store-batch');
            Route::get('disponibles', [ReservaRadioController::class, 'disponibles'])->name('reservas-radio.disponibles');
            Route::get('historial', [ReservaRadioController::class, 'historial'])->name('reservas-radio.historial');
            Route::get('{id}', [ReservaRadioController::class, 'show'])->name('reservas-radio.show');
            Route::put('{id}', [ReservaRadioController::class, 'update'])->name('reservas-radio.update');
            Route::post('{id}/estado', [ReservaRadioController::class, 'cambiarEstado'])->name('reservas-radio.estado');
            Route::post('{id}/operador', [ReservaRadioController::class, 'asignarOperador'])->name('reservas-radio.operador');
            Route::post('{id}/pago', [ReservaRadioController::class, 'registrarPago'])->name('reservas-radio.pago');
            Route::delete('{id}', [ReservaRadioController::class, 'destroy'])->name('reservas-radio.destroy');
        });

        // SERVICIOS - STREAMING Y COBERTURAS EXTERNAS
        Route::prefix('servicios/streaming')->group(function () {
            Route::get('/', [ServicioStreamingController::class, 'index'])->name('streaming.index');
            Route::post('/', [ServicioStreamingController::class, 'store'])->name('streaming.store');
            Route::post('verificar-disponibilidad', [ServicioStreamingController::class, 'verificarDisponibilidadStaff'])->name('streaming.verificar-disponibilidad');
            Route::get('{id}', [ServicioStreamingController::class, 'show'])->name('streaming.show');
            Route::put('{id}', [ServicioStreamingController::class, 'update'])->name('streaming.update');
            Route::delete('{id}', [ServicioStreamingController::class, 'destroy'])->name('streaming.destroy');
            Route::post('{id}/pago', [ServicioStreamingController::class, 'registrarPago'])->name('streaming.pago');
            Route::post('{id}/estado', [ServicioStreamingController::class, 'cambiarEstado'])->name('streaming.estado');
        });

        // MATRICULAS
        Route::prefix('matriculas')->group(function () {
            Route::get('/', [MatriculaController::class, 'index'])->name('matriculas.index');
            Route::post('/', [MatriculaController::class, 'store'])->name('matriculas.store');
            Route::get('{id}', [MatriculaController::class, 'show'])->name('matriculas.show');
            Route::put('{id}', [MatriculaController::class, 'update'])->name('matriculas.update');
            Route::delete('{id}', [MatriculaController::class, 'destroy'])->name('matriculas.destroy');
            Route::get('{id}/notas', [MatriculaController::class, 'notas'])->name('matriculas.notas');
            Route::get('{id}/calificaciones', [MatriculaController::class, 'calificaciones'])->name('matriculas.calificaciones');
            Route::get('{id}/cambios-horario', [MatriculaController::class, 'cambiosHorario'])->name('matriculas.cambios-horario');
            Route::get('{id}/alternativos', [CourseTransferController::class, 'alternativos'])->name('matriculas.alternativos');
            Route::post('{id}/transferir', [CourseTransferController::class, 'transferir'])->name('matriculas.transferir');
            Route::post('inscribir-desde-perfil', [MatriculaController::class, 'inscribirDesdePerfil'])->name('matriculas.inscribir-desde-perfil');
            Route::delete('{id}/archivo', [MatriculaController::class, 'deleteArchivo'])->name('matriculas.delete-archivo');
        });

        // NOTAS
        Route::prefix('notas')->group(function () {
            Route::get('/', [NotaController::class, 'index'])->name('notas.index');
            Route::post('/', [NotaController::class, 'store'])->name('notas.store');
            Route::get('{id}', [NotaController::class, 'show'])->name('notas.show');
            Route::put('{id}', [NotaController::class, 'update'])->name('notas.update');
            Route::delete('{id}', [NotaController::class, 'destroy'])->name('notas.destroy');
            Route::get('{id}/descriptiva', [NotaController::class, 'descriptiva'])->name('notas.descriptiva');
        });

        // CAMBIOS HORARIO
        Route::prefix('cambios-horario')->group(function () {
            Route::get('/', [CambioHorarioController::class, 'index'])->name('cambios-horario.index');
            Route::post('/', [CambioHorarioController::class, 'store'])->name('cambios-horario.store');
            Route::get('{id}', [CambioHorarioController::class, 'show'])->name('cambios-horario.show');
            Route::put('{id}', [CambioHorarioController::class, 'update'])->name('cambios-horario.update');
            Route::delete('{id}', [CambioHorarioController::class, 'destroy'])->name('cambios-horario.destroy');
            Route::post('{id}/aprobar', [CambioHorarioController::class, 'aprobar'])->name('cambios-horario.aprobar');
            Route::post('{id}/rechazar', [CambioHorarioController::class, 'rechazar'])->name('cambios-horario.rechazar');
            Route::post('{id}/completar', [CambioHorarioController::class, 'completar'])->name('cambios-horario.completar');
        });

        // TRASLADOS MODULO
        Route::prefix('traslados-modulo')->group(function () {
            Route::get('/', [TrasladoModuloController::class, 'index'])->name('traslados-modulo.index');
            Route::post('/', [TrasladoModuloController::class, 'store'])->name('traslados-modulo.store');
            Route::get('{id}', [TrasladoModuloController::class, 'show'])->name('traslados-modulo.show');
            Route::put('{id}', [TrasladoModuloController::class, 'update'])->name('traslados-modulo.update');
            Route::delete('{id}', [TrasladoModuloController::class, 'destroy'])->name('traslados-modulo.destroy');
            Route::post('{id}/aprobar', [TrasladoModuloController::class, 'aprobar'])->name('traslados-modulo.aprobar');
            Route::post('{id}/rechazar', [TrasladoModuloController::class, 'rechazar'])->name('traslados-modulo.rechazar');
            Route::post('{id}/completar', [TrasladoModuloController::class, 'completar'])->name('traslados-modulo.completar');
        });

        // ========================================================================
        // BULK OPERATIONS (FASE 7)
        // ========================================================================

        Route::prefix('bulk')->middleware('throttle:10,1')->group(function () {
            Route::post('notas/register', [BulkOperationsController::class, 'bulkRegisterNotas'])->name('bulk.notas.register');
            Route::post('notas/update', [BulkOperationsController::class, 'bulkUpdateNotas'])->name('bulk.notas.update');
            Route::post('notas/delete', [BulkOperationsController::class, 'bulkDeleteNotas'])->name('bulk.notas.delete');
            Route::post('matriculas/cambiar-estado', [BulkOperationsController::class, 'bulkChangeMatriculasStatus'])->name('bulk.matriculas.cambiar-estado');
        });

        // ========================================================================
        // WORKSHOPS (FASE 10)
        // ========================================================================

        Route::prefix('talleres')->group(function () {
            Route::post('/', [TallerController::class, 'store'])->name('talleres.store');
            Route::put('{id}', [TallerController::class, 'update'])->name('talleres.update');
            Route::delete('{id}', [TallerController::class, 'destroy'])->name('talleres.destroy');
            Route::post('cambiar-estado-masivo', [TallerController::class, 'cambiarEstadoMasivo'])->name('talleres.cambiar-estado-masivo');
            Route::get('{id}/asistencia-pdf', [TallerController::class, 'asistenciaPDF'])->name('talleres.asistencia-pdf');
        });

        Route::prefix('talleres/{taller_id}/horarios')->group(function () {
            Route::get('/', [HorarioTallerController::class, 'index'])->name('horarios-talleres.index');
            Route::post('/', [HorarioTallerController::class, 'store'])->name('horarios-talleres.store');
            Route::get('{id}', [HorarioTallerController::class, 'show'])->name('horarios-talleres.show');
            Route::put('{id}', [HorarioTallerController::class, 'update'])->name('horarios-talleres.update');
            Route::delete('{id}', [HorarioTallerController::class, 'destroy'])->name('horarios-talleres.destroy');
        });

        Route::prefix('talleres/{taller_id}/inscripciones')->group(function () {
            Route::post('/', [InscripcionTallerController::class, 'store'])->name('inscripciones-talleres.store');
        });

        Route::prefix('inscripciones-talleres')->group(function () {
            Route::get('/', [InscripcionTallerController::class, 'listarPendientes'])->name('inscripciones-talleres.index');
            Route::get('talleres-con-inscripciones', [InscripcionTallerController::class, 'talleresConInscripciones'])->name('inscripciones-talleres.talleres');
            Route::get('ciudades-con-inscripciones', [InscripcionTallerController::class, 'ciudadesConInscripciones'])->name('inscripciones-talleres.ciudades');
            Route::post('inscribir-desde-perfil', [InscripcionTallerController::class, 'inscribirDesdePerfil'])->name('inscripciones-talleres.inscribir-desde-perfil');
            Route::get('{id}/adjacent', [InscripcionTallerController::class, 'adjacent'])->name('inscripciones-talleres.adjacent');
            Route::get('{id}', [InscripcionTallerController::class, 'show'])->name('inscripciones-talleres.show');
            Route::put('{id}', [InscripcionTallerController::class, 'update'])->name('inscripciones-talleres.update');
            Route::put('{id}/estado', [InscripcionTallerController::class, 'updateEstado'])->name('inscripciones-talleres.update-estado');
            Route::post('{id}/upload-comprobante', [InscripcionTallerController::class, 'uploadComprobante'])->name('inscripciones-talleres.upload-comprobante');
            Route::post('{id}/upload-cedula', [InscripcionTallerController::class, 'uploadCedula'])->name('inscripciones-talleres.upload-cedula');
            Route::post('{id}/verificar-pago', [InscripcionTallerController::class, 'verificarPago'])->name('inscripciones-talleres.verificar-pago');
            Route::patch('{id}/actualizar-pago', [InscripcionTallerController::class, 'actualizarPago'])->name('inscripciones-talleres.actualizar-pago');
            Route::post('{id}/transferir-a-curso', [InscripcionTallerController::class, 'transferirACurso'])->name('inscripciones-talleres.transferir-a-curso');
            Route::get('{id}/exportar', [InscripcionTallerController::class, 'exportar'])->name('inscripciones-talleres.exportar');
            Route::delete('{id}', [InscripcionTallerController::class, 'destroy'])->name('inscripciones-talleres.destroy');
            Route::delete('{id}/archivo', [InscripcionTallerController::class, 'deleteArchivo'])->name('inscripciones-talleres.delete-archivo');
        });

        // Exportar participantes de un taller (ruta alternativa)
        Route::get('talleres/{taller_id}/exportar', [InscripcionTallerController::class, 'exportar'])->name('talleres.exportar');

        Route::prefix('participantes-externos')->group(function () {
            Route::get('/', [ParticipanteExternoController::class, 'index'])->name('participantes-externos.index');
            Route::post('/', [ParticipanteExternoController::class, 'store'])->name('participantes-externos.store');
            Route::get('{id}', [ParticipanteExternoController::class, 'show'])->name('participantes-externos.show');
            Route::put('{id}', [ParticipanteExternoController::class, 'update'])->name('participantes-externos.update');
            Route::delete('{id}', [ParticipanteExternoController::class, 'destroy'])->name('participantes-externos.destroy');
        });

        Route::prefix('talleres/{taller_id}/asistencias')->group(function () {
            Route::get('/', [AsistenciaTallerController::class, 'index'])->name('asistencias-talleres.index');
            Route::get('estadisticas', [AsistenciaTallerController::class, 'estadisticas'])->name('asistencias-talleres.estadisticas');
            Route::get('{id}', [AsistenciaTallerController::class, 'show'])->name('asistencias-talleres.show');
            Route::get('{id}/estudiantes', [AsistenciaTallerController::class, 'listEstudiantes'])->name('asistencias-talleres.list-estudiantes');
            Route::put('{id}', [AsistenciaTallerController::class, 'update'])->name('asistencias-talleres.update');
            Route::delete('{id}', [AsistenciaTallerController::class, 'destroy'])->name('asistencias-talleres.destroy');
        });

        // ========================================================================
        // PERSONALIZED COURSES (FASE 11)
        // ========================================================================

        Route::prefix('cursos-personalizados')->group(function () {
            Route::get('/', [CursoPersonalizadoController::class, 'index'])->name('cursos-personalizados.index');
            Route::post('/', [CursoPersonalizadoController::class, 'store'])->name('cursos-personalizados.store');
            Route::get('{id}', [CursoPersonalizadoController::class, 'show'])->name('cursos-personalizados.show');
            Route::put('{id}', [CursoPersonalizadoController::class, 'update'])->name('cursos-personalizados.update');
            Route::delete('{id}', [CursoPersonalizadoController::class, 'destroy'])->name('cursos-personalizados.destroy');
            Route::get('{id}/estadisticas', [CursoPersonalizadoController::class, 'estadisticas'])->name('cursos-personalizados.estadisticas');
            Route::get('{id}/estudiantes', [CursoPersonalizadoController::class, 'estudiantes'])->name('cursos-personalizados.estudiantes');
            Route::get('{id}/participantes-externos', [CursoPersonalizadoController::class, 'participantesExternos'])->name('cursos-personalizados.participantes-externos');
            Route::post('{id}/participantes-externos/inscribir', [CursoPersonalizadoController::class, 'inscribirExterno'])->name('cursos-personalizados.inscribir-externo');
            Route::put('{id}/participantes-externos/{participante_id}', [CursoPersonalizadoController::class, 'actualizarEstadoExterno'])->name('cursos-personalizados.actualizar-externo');
            Route::delete('{id}/participantes-externos/{participante_id}', [CursoPersonalizadoController::class, 'desinscribirExterno'])->name('cursos-personalizados.desinscribir-externo');
            Route::get('{id}/modulos', [CursoPersonalizadoController::class, 'modulos'])->name('cursos-personalizados.modulos');
            Route::get('{id}/horarios', [CursoPersonalizadoController::class, 'horarios'])->name('cursos-personalizados.horarios');
        });

        // ========================================================================
        // STAFF MANAGEMENT - REGISTRATION VALIDATION (FASE 12)
        // ========================================================================

        // ========================================================================
        // EXPORT (FASE 7)
        // ========================================================================

        Route::prefix('export')->group(function () {
            Route::post('/', [ExportController::class, 'export'])->name('export.export');
            Route::get('template-csv', [ExportController::class, 'downloadCsvTemplate'])->name('export.template-csv');
            Route::get('formatos-disponibles', [ExportController::class, 'formatosDisponibles'])->name('export.formatos-disponibles');
        });

        // ========================================================================
        // REPORTS (FASE 7)
        // ========================================================================
// REPORTES (FASE 7)
Route::prefix('reports')->group(function () {
    Route::get('asistencia', [ReportController::class, 'reporteAsistencia'])->name('reports.asistencia');
    Route::get('desempeño', [ReportController::class, 'reporteDesempeño'])->name('reports.desempeño');
    Route::get('progreso', [ReportController::class, 'reporteProgreso'])->name('reports.progreso');
    Route::get('resumen-academico', [ReportController::class, 'resumenAcademico'])->name('reports.resumen-academico');
    Route::get('tipos-disponibles', [ReportController::class, 'tiposDisponibles'])->name('reports.tipos-disponibles');
    Route::get('comparativa-estudiantes', [ReportController::class, 'comparativaEstudiantes'])->name('reports.comparativa-estudiantes');
});

        // ========================================================================
        // AGENDA UNIFICADA
        // ========================================================================
        Route::prefix('agenda')->group(function () {
            Route::get('/', [AgendaController::class, 'index'])->name('agenda.index');
            Route::get('exportar/pdf', [AgendaController::class, 'exportarPdf'])->name('agenda.exportar-pdf');
            Route::get('{tipo_evento}/{referencia_id}', [AgendaController::class, 'show'])->name('agenda.show');
        });

        // ========================================================================
        // CERTIFICADOS (GESTIÓN ADMIN)
        // ========================================================================
        Route::prefix('certificados')->group(function () {
            Route::get('/', [CertificadoController::class, 'index'])->name('certificados.index');
            Route::get('panel-estudiantes', [CertificadoController::class, 'panelEstudiantes'])->name('certificados.panel-estudiantes');
            Route::get('estudiantes', [CertificadoController::class, 'buscarEstudiantes'])->name('certificados.buscar-estudiantes');
            Route::post('bulk', [CertificadoController::class, 'bulkStore'])->name('certificados.bulk-store');
            Route::post('/', [CertificadoController::class, 'store'])->name('certificados.store');
            Route::get('{id}', [CertificadoController::class, 'show'])->name('certificados.show');
            Route::post('{id}/pdf', [CertificadoController::class, 'uploadPdf'])->name('certificados.upload-pdf');
            Route::delete('{id}/pdf', [CertificadoController::class, 'removePdf'])->name('certificados.remove-pdf');
            Route::patch('{id}/entregar', [CertificadoController::class, 'marcarEntregado'])->name('certificados.marcar-entregado');
            Route::get('{id}/historial', [CertificadoController::class, 'historial'])->name('certificados.historial');
            Route::delete('{id}', [CertificadoController::class, 'destroy'])->name('certificados.destroy');
            Route::delete('{id}/archivo', [CertificadoController::class, 'deleteArchivo'])->name('certificados.delete-archivo');
        });
    }); // FIN PREFIX ACADEMIC

    // ========================================================================
    // PORTAL DEL INSTRUCTOR
    // ========================================================================
    Route::middleware(['auth:sanctum', 'role:Administrador|Instructor|Secretaria'])->prefix('instructor')->group(function () {
        Route::get('dashboard', [InstructorPortalController::class, 'dashboard'])->name('instructor.dashboard');
        Route::get('mis-cursos', [InstructorPortalController::class, 'misCursos'])->name('instructor.mis-cursos');
        Route::get('horario', [InstructorPortalController::class, 'horario'])->name('instructor.horario');
        Route::get('cursos/{id}', [InstructorPortalController::class, 'detalleCurso'])->name('instructor.detalle-curso');
        Route::get('cursos/{id}/estudiantes', [InstructorPortalController::class, 'estudiantesCurso'])->name('instructor.estudiantes-curso');
        Route::get('estudiantes/{id}', [InstructorPortalController::class, 'detalleEstudiante'])->name('instructor.detalle-estudiante');
        Route::get('modulos/{moduloId}/clases', [InstructorPortalController::class, 'clasesModulo'])->name('instructor.clases-modulo');
        Route::get('clases/{claseId}', [InstructorPortalController::class, 'detalleClase'])->name('instructor.detalle-clase');
        Route::get('clases/{claseId}/asistencia', [InstructorPortalController::class, 'asistenciaClase'])->name('instructor.asistencia-clase');
        Route::post('clases/{claseId}/asistencia', [InstructorPortalController::class, 'registrarAsistencia'])->name('instructor.registrar-asistencia');
        Route::delete('clases/{claseId}/asistencia', [InstructorPortalController::class, 'limpiarAsistencia'])->name('instructor.limpiar-asistencia');
        Route::post('notas', [InstructorPortalController::class, 'registrarNotas'])->name('instructor.registrar-notas');
        Route::get('cursos/{id}/asistencia-pdf', [InstructorPortalController::class, 'asistenciaPDF'])->name('instructor.asistencia-pdf');
        // Talleres
        Route::get('talleres/{tallerId}/asistencias', [InstructorPortalController::class, 'asistenciasTaller'])->name('instructor.talleres.asistencias');
        Route::get('talleres/{tallerId}/asistencias/{sesionId}/estudiantes', [InstructorPortalController::class, 'estudiantesAsistenciaTaller'])->name('instructor.talleres.asistencias.estudiantes');
        Route::put('talleres/asistencias/{sesionId}', [InstructorPortalController::class, 'actualizarAsistenciaTaller'])->name('instructor.talleres.actualizar-asistencia');
        Route::get('talleres/{tallerId}/asistencia-pdf', [InstructorPortalController::class, 'asistenciaTallerPDF'])->name('instructor.talleres.asistencia-pdf');
    });

    // ========================================================================
    // FINANZAS (ADMIN)
    // ========================================================================
    Route::middleware(['auth:sanctum', 'role:Administrador|Secretaria'])->prefix('finanzas')->group(function () {
        Route::get('resumen', [FinanceController::class, 'getResumen'])->name('finanzas.resumen');
        Route::get('cuentas', [FinanceController::class, 'getCuentas'])->name('finanzas.cuentas');
        Route::get('cuentas/{id}', [FinanceController::class, 'getCuentaDetalle'])->name('finanzas.cuentas.detalle');
        Route::post('pagos', [FinanceController::class, 'registrarPago'])->name('finanzas.pagos');
        Route::post('pagos-iniciales', [FinanceController::class, 'registrarPagosIniciales'])->name('finanzas.pagos-iniciales');
        Route::post('pagos-iniciales/comprobante', [FinanceController::class, 'uploadComprobantePago'])->name('finanzas.pagos-iniciales.comprobante');
        Route::get('transacciones', [FinanceController::class, 'getTransacciones'])->name('finanzas.transacciones');
        Route::get('historial', [FinanceController::class, 'getHistorial'])->name('finanzas.historial');
        Route::get('transacciones/{id}/detalle', [FinanceController::class, 'getTransaccionDetalle'])->name('finanzas.transacciones.detalle');
        Route::post('transacciones/{id}/verificar', [FinanceController::class, 'verificarTransaccion'])->name('finanzas.transacciones.verificar');
        Route::patch('transacciones/{id}', [FinanceController::class, 'updateTransaccion'])->name('finanzas.transacciones.update');
        Route::get('cursos/{cursoId}/estudiante/{matriculaId}/financiero', [FinanceController::class, 'getEstudianteFinancieroCurso'])->name('finanzas.cursos.estudiante.financiero');
        Route::get('cursos/{id}/financiero', [FinanceController::class, 'getCursoFinanciero'])->name('finanzas.cursos.financiero');
        Route::get('talleres/{id}/financiero', [FinanceController::class, 'getTallerFinanciero'])->name('finanzas.talleres.financiero');
        Route::get('servicios/{tipo}/{id}/financiero', [FinanceController::class, 'getServicioFinanciero'])->name('finanzas.servicios.financiero');
        Route::post('pagar-servicio/{tipo}/{id}', [FinanceController::class, 'pagarServicio'])->name('finanzas.servicios.pagar');
        Route::get('matriculas/{matriculaId}/lineas-pago', [FinanceController::class, 'getLineasPagoPorMatricula'])->name('finanzas.matriculas.lineas-pago');
        Route::get('talleres/{tallerId}/participante/{participanteId}', [FinanceController::class, 'getHistorialParticipanteTaller'])->name('finanzas.talleres.participante');
        Route::get('ingresos', [FinanceController::class, 'getIngresos'])->name('finanzas.ingresos');
        Route::get('estadisticas', [EstadisticasController::class, 'getEstadisticas'])->name('finanzas.estadisticas');
        Route::get('estadisticas/catalogo/{id}', [EstadisticasController::class, 'getCatalogoDetalle'])->name('finanzas.estadisticas.catalogo');
        Route::get('estadisticas/estudiante/{id}', [EstadisticasController::class, 'getEstudianteDetalle'])->name('finanzas.estadisticas.estudiante');

        Route::delete('transacciones-ingreso/{id}/archivo', [FinanceController::class, 'deleteArchivoIngreso'])->name('finanzas.transacciones-ingreso.delete-archivo');
        Route::delete('transacciones-egreso/{id}/archivo', [FinanceController::class, 'deleteArchivoEgreso'])->name('finanzas.transacciones-egreso.delete-archivo');

        Route::prefix('egresos')->group(function () {
            Route::get('/', [EgresoController::class, 'index'])->name('finanzas.egresos.index');
            Route::post('/', [EgresoController::class, 'store'])->name('finanzas.egresos.store');
            Route::get('categorias', [EgresoController::class, 'categorias'])->name('finanzas.egresos.categorias');
            Route::get('personal-disponible', [EgresoController::class, 'personalDisponible'])->name('finanzas.egresos.personal-disponible');
            Route::get('personal/{personaId}', [EgresoController::class, 'pagosPersonal'])->name('finanzas.egresos.personal');
            Route::get('{id}', [EgresoController::class, 'show'])->name('finanzas.egresos.show');
            Route::put('{id}', [EgresoController::class, 'update'])->name('finanzas.egresos.update');
            Route::delete('{id}', [EgresoController::class, 'destroy'])->name('finanzas.egresos.destroy');
        });
    });

    // ========================================================================
    // NOTIFICACIONES Y RECORDATORIOS (compartido entre roles)
    // ========================================================================
    Route::middleware('auth:sanctum')->prefix('academic')->group(function () {
        Route::prefix('notificaciones')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('notificaciones.index');
        });

        Route::prefix('recordatorios')->group(function () {
            Route::get('/', [RecordatorioController::class, 'index'])->name('recordatorios.index');
        });

        // Consulta de streaming (lectura para cualquier usuario autenticado)
        Route::prefix('servicios/streaming-consultas')->group(function () {
            Route::get('/', [ServicioStreamingController::class, 'index'])->name('streaming.consultas.index');
            Route::get('{id}', [ServicioStreamingController::class, 'show'])->name('streaming.consultas.show');
        });
    });

    // ========================================================================
    // TALLERES (compartido Admin + Instructor)
    // ========================================================================
    Route::middleware(['auth:sanctum', 'role:Administrador|Instructor|Secretaria'])->prefix('academic/talleres')->group(function () {
        Route::get('/', [TallerController::class, 'index']);
        Route::get('{id}', [TallerController::class, 'show']);
        Route::get('{id}/estadisticas', [TallerController::class, 'estadisticas']);
        Route::get('{taller_id}/inscripciones', [InscripcionTallerController::class, 'index']);
    });

    Route::middleware(['auth:sanctum', 'role:Administrador|Secretaria|Instructor'])->prefix('academic/talleres/{taller_id}/asistencias')->group(function () {
        Route::get('{id}/estudiantes', [AsistenciaTallerController::class, 'listEstudiantes']);
        Route::post('/', [AsistenciaTallerController::class, 'store']);
        Route::post('{id}/estudiantes', [AsistenciaTallerController::class, 'storeEstudiantes']);
    });

    // ========================================================================
    // SECRETARIA MODULE (ROL SECRETARIA)
    // ========================================================================
    Route::middleware(['auth:sanctum', 'role:Secretaria'])->prefix('secretaria')->group(function () {

        Route::get('dashboard', [SecretariaDashboardController::class, 'index'])
            ->name('secretaria.dashboard');

        // Dashboard extendido (secciones operativas)
        Route::prefix('dashboard')->group(function () {
            Route::get('agenda-hoy', [SecretariaDashboardController::class, 'agendaHoy'])
                ->name('secretaria.dashboard.agenda-hoy');
            Route::get('resumen-estudiantes', [SecretariaDashboardController::class, 'resumenEstudiantes'])
                ->name('secretaria.dashboard.resumen-estudiantes');
            Route::get('reservas-proximas', [SecretariaDashboardController::class, 'reservasProximas'])
                ->name('secretaria.dashboard.reservas-proximas');
            Route::get('tareas-pendientes', [SecretariaDashboardController::class, 'tareasPendientes'])
                ->name('secretaria.dashboard.tareas-pendientes');
            Route::get('solicitudes-pendientes', [SecretariaDashboardController::class, 'solicitudesPendientes'])
                ->name('secretaria.dashboard.solicitudes-pendientes');
            Route::get('alertas', [SecretariaDashboardController::class, 'alertas'])
                ->name('secretaria.dashboard.alertas');
        });

        // Estudiantes
        Route::prefix('estudiantes')->group(function () {
            Route::get('/', [EstudianteController::class, 'index'])->name('secretaria.estudiantes.index');
            Route::post('/', [EstudianteController::class, 'store'])->name('secretaria.estudiantes.store');
            Route::get('{estudiante}', [EstudianteController::class, 'show'])->name('secretaria.estudiantes.show');
            Route::put('{estudiante}', [EstudianteController::class, 'update'])->name('secretaria.estudiantes.update');
            Route::get('{estudiante}/academic-profile', [EstudianteController::class, 'academicProfile'])->name('secretaria.estudiantes.academic-profile');
        });

        // Finanzas (solo cobranza, sin resumen global)
        Route::prefix('finanzas')->group(function () {
            Route::get('cuentas', [SecretariaFinanceController::class, 'cuentas'])->name('secretaria.finanzas.cuentas');
            Route::get('cuentas/{id}', [SecretariaFinanceController::class, 'cuentaDetalle'])->name('secretaria.finanzas.cuenta-detalle');
            Route::post('pagos', [SecretariaFinanceController::class, 'registrarPago'])->name('secretaria.finanzas.registrar-pago');
            Route::post('transacciones/{id}/verificar', [SecretariaFinanceController::class, 'verificarTransaccion'])->name('secretaria.finanzas.verificar-transaccion');
        });

        // Matriculas
        Route::prefix('matriculas')->group(function () {
            Route::get('/', [MatriculaController::class, 'index'])->name('secretaria.matriculas.index');
            Route::post('/', [MatriculaController::class, 'store'])->name('secretaria.matriculas.store');
            Route::get('{id}', [MatriculaController::class, 'show'])->name('secretaria.matriculas.show');
        });

        // Cursos (solo lectura operativa)
        Route::prefix('cursos')->group(function () {
            Route::get('/', [CursoAbiertoController::class, 'index'])->name('secretaria.cursos.index');
            Route::get('{id}', [CursoAbiertoController::class, 'show'])->name('secretaria.cursos.show');
            Route::get('{id}/horarios', [CursoAbiertoController::class, 'horarios'])->name('secretaria.cursos.horarios');
            Route::get('{id}/matriculas', [CursoAbiertoController::class, 'matriculas'])->name('secretaria.cursos.matriculas');
            Route::get('{id}/modulos', [CursoAbiertoController::class, 'modulos'])->name('secretaria.cursos.modulos');
        });

        // Talleres
        Route::prefix('talleres')->group(function () {
            Route::get('/', [TallerController::class, 'index'])->name('secretaria.talleres.index');
            Route::get('{id}', [TallerController::class, 'show'])->name('secretaria.talleres.show');
            Route::get('{id}/horarios', [HorarioTallerController::class, 'index'])->name('secretaria.talleres.horarios');
        });

        Route::prefix('talleres/{taller_id}/inscripciones')->group(function () {
            Route::get('/', [InscripcionTallerController::class, 'index'])->name('secretaria.inscripciones-talleres.index');
            Route::post('/', [InscripcionTallerController::class, 'store'])->name('secretaria.inscripciones-talleres.store');
        });

        Route::prefix('inscripciones-talleres')->group(function () {
            Route::get('{id}', [InscripcionTallerController::class, 'show'])->name('secretaria.inscripciones-talleres.show');
            Route::put('{id}/estado', [InscripcionTallerController::class, 'updateEstado'])->name('secretaria.inscripciones-talleres.update-estado');
            Route::delete('{id}', [InscripcionTallerController::class, 'destroy'])->name('secretaria.inscripciones-talleres.destroy');
        });

        // Servicios - Podcast
        Route::prefix('servicios/podcast')->group(function () {
            Route::get('paquetes', [PaquetePodcastController::class, 'index'])->name('secretaria.paquetes-podcast.index');
            Route::get('reservas', [ReservaPodcastController::class, 'index'])->name('secretaria.reservas-podcast.index');
            Route::post('reservas', [ReservaPodcastController::class, 'store'])->name('secretaria.reservas-podcast.store');
            Route::get('reservas/{id}', [ReservaPodcastController::class, 'show'])->name('secretaria.reservas-podcast.show');
            Route::post('reservas/{id}/pago', [ReservaPodcastController::class, 'registrarPago'])->name('secretaria.reservas-podcast.pago');
        });

        // Servicios - Edicion de Video
        Route::prefix('servicios/edicion-video')->group(function () {
            Route::get('/', [TrabajoEdicionController::class, 'index'])->name('secretaria.trabajos-edicion.index');
            Route::post('/', [TrabajoEdicionController::class, 'store'])->name('secretaria.trabajos-edicion.store');
            Route::get('{id}', [TrabajoEdicionController::class, 'show'])->name('secretaria.trabajos-edicion.show');
            Route::put('{id}', [TrabajoEdicionController::class, 'update'])->name('secretaria.trabajos-edicion.update');
            Route::post('{id}/entregar', [TrabajoEdicionController::class, 'registrarEntrega'])->name('secretaria.trabajos-edicion.entregar');
            Route::post('{id}/cobro', [TrabajoEdicionController::class, 'registrarCobro'])->name('secretaria.trabajos-edicion.cobro');
        });

        // Servicios - Equipos y Alquileres
        Route::prefix('servicios/equipos')->group(function () {
            Route::get('/', [EquipoController::class, 'index'])->name('secretaria.equipos.index');
            Route::get('alquileres', [AlquilerEquipoController::class, 'index'])->name('secretaria.alquileres-equipos.index');
            Route::post('alquileres', [AlquilerEquipoController::class, 'store'])->name('secretaria.alquileres-equipos.store');
            Route::get('alquileres/{id}', [AlquilerEquipoController::class, 'show'])->name('secretaria.alquileres-equipos.show');
            Route::post('alquileres/{id}/entregar', [AlquilerEquipoController::class, 'entregar'])->name('secretaria.alquileres-equipos.entregar');
            Route::post('alquileres/{id}/devolver', [AlquilerEquipoController::class, 'devolver'])->name('secretaria.alquileres-equipos.devolver');
        });

        // Servicios - Radio
        Route::prefix('servicios/tarifas-radio')->group(function () {
            Route::get('/', [TarifaRadioController::class, 'index'])->name('secretaria.tarifas-radio.index');
            Route::get('{id}', [TarifaRadioController::class, 'show'])->name('secretaria.tarifas-radio.show');
        });

        Route::prefix('servicios/reservas-radio')->group(function () {
            Route::get('/', [ReservaRadioController::class, 'index'])->name('secretaria.reservas-radio.index');
            Route::post('/', [ReservaRadioController::class, 'store'])->name('secretaria.reservas-radio.store');
            Route::get('disponibles', [ReservaRadioController::class, 'disponibles'])->name('secretaria.reservas-radio.disponibles');
            Route::get('historial', [ReservaRadioController::class, 'historial'])->name('secretaria.reservas-radio.historial');
            Route::get('{id}', [ReservaRadioController::class, 'show'])->name('secretaria.reservas-radio.show');
            Route::put('{id}', [ReservaRadioController::class, 'update'])->name('secretaria.reservas-radio.update');
            Route::post('{id}/estado', [ReservaRadioController::class, 'cambiarEstado'])->name('secretaria.reservas-radio.estado');
            Route::post('{id}/operador', [ReservaRadioController::class, 'asignarOperador'])->name('secretaria.reservas-radio.operador');
            Route::post('{id}/pago', [ReservaRadioController::class, 'registrarPago'])->name('secretaria.reservas-radio.pago');
            Route::delete('{id}', [ReservaRadioController::class, 'destroy'])->name('secretaria.reservas-radio.destroy');
        });

        // Certificados
        Route::prefix('certificados')->group(function () {
            Route::get('/', [CertificadoController::class, 'index'])->name('secretaria.certificados.index');
            Route::post('/', [CertificadoController::class, 'store'])->name('secretaria.certificados.store');
            Route::post('bulk', [CertificadoController::class, 'bulkStore'])->name('secretaria.certificados.bulk-store');
            Route::get('{id}', [CertificadoController::class, 'show'])->name('secretaria.certificados.show');
            Route::patch('{id}/entregar', [CertificadoController::class, 'marcarEntregado'])->name('secretaria.certificados.marcar-entregado');
            Route::delete('{id}', [CertificadoController::class, 'destroy'])->name('secretaria.certificados.destroy');
        });

        // Solicitudes de inscripción
        Route::prefix('solicitudes-inscripcion')->group(function () {
            Route::get('/', [StaffRegistrationController::class, 'index'])->name('secretaria.solicitudes-inscripcion.index');
            Route::get('cursos-con-solicitudes', [StaffRegistrationController::class, 'cursosConSolicitudes'])->name('secretaria.solicitudes-inscripcion.cursos');
            Route::get('ciudades-con-solicitudes', [StaffRegistrationController::class, 'ciudadesConSolicitudes'])->name('secretaria.solicitudes-inscripcion.ciudades');
            Route::get('{id}', [StaffRegistrationController::class, 'show'])->name('secretaria.solicitudes-inscripcion.show');
            Route::post('{id}/validar', [StaffRegistrationController::class, 'approve'])->name('secretaria.solicitudes-inscripcion.approve');
            Route::post('{id}/rechazar', [StaffRegistrationController::class, 'reject'])->name('secretaria.solicitudes-inscripcion.reject');
            Route::post('{id}/cancelar', [StaffRegistrationController::class, 'cancel'])->name('secretaria.solicitudes-inscripcion.cancel');
            Route::patch('{id}/actualizar-pago', [StaffRegistrationController::class, 'updatePago'])->name('secretaria.solicitudes-inscripcion.update-pago');
            Route::delete('{id}', [StaffRegistrationController::class, 'destroy'])->name('secretaria.solicitudes-inscripcion.destroy');
        });

        // Clientes externos
        Route::prefix('clientes-externos')->group(function () {
            Route::get('/', [ClienteExternoController::class, 'index'])->name('secretaria.clientes-externos.index');
            Route::post('/', [ClienteExternoController::class, 'store'])->name('secretaria.clientes-externos.store');
            Route::get('{id}', [ClienteExternoController::class, 'show'])->name('secretaria.clientes-externos.show');
            Route::put('{id}', [ClienteExternoController::class, 'update'])->name('secretaria.clientes-externos.update');
            Route::post('buscar-cedula', [ClienteExternoController::class, 'buscarCedula'])->name('secretaria.clientes-externos.buscar-cedula');
            Route::get('{id}/reservas', [ClienteExternoController::class, 'reservas'])->name('secretaria.clientes-externos.reservas');
            Route::get('{id}/financial', [ClienteExternoController::class, 'financial'])->name('secretaria.clientes-externos.financial');
        });
    });

    // ========================================================================
    // LISTA DE INTERESADOS / PROSPECTOS (CURSOS, TALLERES, PERSONALIZADOS)
    // Accesible para Administrador y Secretaria
    // ========================================================================
    Route::middleware(['auth:sanctum', 'role:Administrador|Secretaria'])->group(function () {
        Route::prefix('interesados')->group(function () {
            Route::post('upload-comprobante', [InteresadosController::class, 'uploadComprobante'])->name('interesados.upload-comprobante');
            Route::put('{id}', [InteresadosController::class, 'update'])->name('interesados.update');
            Route::delete('{id}', [InteresadosController::class, 'destroy'])->name('interesados.destroy');
        });
        Route::get('cursos/{id}/interesados', [InteresadosController::class, 'indexCurso'])->name('cursos.interesados.index');
        Route::post('cursos/{id}/interesados', [InteresadosController::class, 'storeCurso'])->name('cursos.interesados.store');
        Route::get('talleres/{id}/interesados', [InteresadosController::class, 'indexTaller'])->name('talleres.interesados.index');
        Route::post('talleres/{id}/interesados', [InteresadosController::class, 'storeTaller'])->name('talleres.interesados.store');

        // ========================================================================
        // GESTIÓN DE ARCHIVOS Y DOCUMENTOS PDF (MÓDULO AISLADO)
        // ========================================================================
        Route::prefix('documentos')->group(function () {
            Route::get('/', [DocumentoArchivoController::class, 'index'])->name('documentos.index');
            Route::post('/', [DocumentoArchivoController::class, 'store'])->name('documentos.store');
            Route::get('{id}', [DocumentoArchivoController::class, 'show'])->name('documentos.show');
            Route::post('{id}', [DocumentoArchivoController::class, 'update'])->name('documentos.update');
            Route::patch('{id}/toggle-visibilidad', [DocumentoArchivoController::class, 'toggleVisibilidad'])->name('documentos.toggle-visibilidad');
            Route::delete('{id}', [DocumentoArchivoController::class, 'destroy'])->name('documentos.destroy');
        });
    });
