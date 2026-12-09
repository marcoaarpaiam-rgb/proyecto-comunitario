<template>
    <div class="panel-jurado-page min-vh-100 d-flex flex-column bg-light text-dark">
        <!-- ── HEADER INSTITUCIONAL COMPACTO (<= 64px DESKTOP) ── -->
        <header class="bg-dark text-white py-2 border-bottom border-danger border-3 sticky-top shadow-sm z-3 panel-jurado-header">
            <div class="container d-flex flex-wrap flex-lg-nowrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <img :src="'/images/images.png'" alt="Logo UPTP" class="logo-uptp flex-shrink-0" />
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="badge bg-danger font-monospace flex-shrink-0">{{ equipo.equ_codigo }}</span>
                            <span class="badge bg-secondary bg-opacity-50 text-light border border-secondary d-none d-sm-inline-block flex-shrink-0" style="font-size: 0.68rem;">
                                Socialización Final PST
                            </span>
                            <h1 class="h6 m-0 fw-bold text-white text-truncate" :title="equipo.equ_titulo || 'Proyecto Sociotecnológico'">
                                {{ equipo.equ_titulo || 'Proyecto Sociotecnológico' }}
                            </h1>
                        </div>
                        <div class="text-white-50 text-truncate" style="font-size: 0.72rem; line-height: 1.2;">
                            UPTP Acarigua &bull; {{ equipo.trayecto?.tra_nombre || 'PNFI' }} &bull; Sec. {{ equipo.seccion?.sec_codigo || '—' }}
                        </div>
                    </div>
                </div>

                <!-- Temporizador compacto de Vigencia (12 Horas) -->
                <div
                    class="timer-box d-flex align-items-center gap-2 bg-black px-2 py-1 rounded-3 border border-secondary flex-shrink-0"
                    :title="expira_formateado ? `Expira: ${expira_formateado}` : 'Vigencia de 12 horas'"
                >
                    <i class="bi bi-clock-history text-warning"></i>
                    <span class="text-white-50 d-none d-md-inline" style="font-size: 0.7rem;">Vigencia:</span>
                    <span class="fw-bold font-monospace text-warning small lh-1">{{ tiempoRestanteLocal }}</span>
                    <span v-if="minutosRestantesCalc > 0" class="badge bg-success-subtle text-success border border-success px-2 py-1 text-uppercase fw-bold" style="font-size: 0.65rem;">
                        <i class="bi bi-broadcast me-1 pulse-dot"></i>Activo
                    </span>
                    <span v-else class="badge bg-danger text-white px-2 py-1 text-uppercase fw-bold" style="font-size: 0.65rem;">
                        <i class="bi bi-x-octagon-fill me-1"></i>Expirado
                    </span>
                </div>
            </div>
        </header>

        <!-- ── BARRA DE PESTAÑAS PRINCIPALES (ACCESIBLES, GRANDES Y MODERNAS) ── -->
        <nav class="bg-white border-bottom shadow-sm">
            <div class="container">
                <ul class="nav nav-pills nav-fill py-2 gap-2 flex-column flex-md-row" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link py-3 px-3 fw-bold fs-6 d-flex align-items-center justify-content-center gap-2 border rounded-3 transition-all"
                            :class="{ 'active bg-dark text-white border-dark shadow-sm': tabActiva === 'datos', 'text-dark bg-light': tabActiva !== 'datos' }"
                            @click="tabActiva = 'datos'"
                            type="button"
                            role="tab"
                        >
                            <span class="badge" :class="tabActiva === 'datos' ? 'bg-danger text-white' : 'bg-secondary text-white'">1</span>
                            <i class="bi bi-journal-text fs-5"></i>
                            <span>Ficha del Proyecto</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link py-3 px-3 fw-bold fs-6 d-flex align-items-center justify-content-center gap-2 border rounded-3 transition-all"
                            :class="{ 'active bg-dark text-white border-dark shadow-sm': tabActiva === 'historial', 'text-dark bg-light': tabActiva !== 'historial' }"
                            @click="tabActiva = 'historial'"
                            type="button"
                            role="tab"
                        >
                            <span class="badge" :class="tabActiva === 'historial' ? 'bg-danger text-white' : 'bg-secondary text-white'">2</span>
                            <i class="bi bi-calendar-check fs-5"></i>
                            <span>Historial Académico</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link py-3 px-3 fw-bold fs-6 d-flex align-items-center justify-content-center gap-2 border rounded-3 transition-all"
                            :class="{ 'active bg-dark text-white border-dark shadow-sm': tabActiva === 'expediente', 'text-dark bg-light': tabActiva !== 'expediente' }"
                            @click="tabActiva = 'expediente'"
                            type="button"
                            role="tab"
                        >
                            <span class="badge" :class="tabActiva === 'expediente' ? 'bg-danger text-white' : 'bg-secondary text-white'">3</span>
                            <i class="bi bi-person-vcard fs-5"></i>
                            <span>Expedientes por Integrante</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link py-3 px-3 fw-bold fs-6 d-flex align-items-center justify-content-center gap-2 border rounded-3 transition-all"
                            :class="{ 'active bg-danger text-white border-danger shadow': tabActiva === 'evaluacion', 'text-danger bg-danger-subtle border-danger': tabActiva !== 'evaluacion' }"
                            @click="tabActiva = 'evaluacion'"
                            type="button"
                            role="tab"
                        >
                            <span class="badge" :class="tabActiva === 'evaluacion' ? 'bg-white text-danger' : 'bg-danger text-white'">4</span>
                            <i class="bi bi-award-fill fs-5"></i>
                            <span>Ficha de Rendimiento de Evaluación</span>
                        </button>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- ── PANTALLA DE DESBLOQUEO POR PIN DE 6 DÍGITOS ── -->
        <main v-if="!pin_verificado" class="container py-5 flex-grow-1 d-flex align-items-center justify-content-center">
            <div class="card border-0 shadow-lg rounded-4 bg-white p-4 p-md-5 text-center" style="max-width: 480px; width: 100%;">
                <div class="mb-3">
                    <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill fw-bold">
                        <i class="bi bi-shield-lock-fill me-1"></i>Control de Acceso — Socialización Final
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-2">Desbloquear Panel de Jurado</h4>
                <p class="small text-muted mb-4">
                    Ingresa el PIN de seguridad de 6 dígitos suministrado por el Docente de Proyecto para acceder a la ficha técnica y la rúbrica de evaluación.
                </p>
                <div v-if="$page.props.errors?.pin" class="alert alert-danger py-2 small mb-3">
                    {{ $page.props.errors.pin }}
                </div>
                <form @submit.prevent="verificarPin">
                    <input
                        v-model="pinInput"
                        type="text"
                        maxlength="6"
                        class="form-control form-control-lg text-center font-monospace fw-bold fs-3 tracking-widest mb-3"
                        placeholder="••••••"
                        required
                    />
                    <button type="submit" class="btn btn-danger btn-lg w-100 fw-bold rounded-pill" :disabled="verificandoPin || pinInput.length !== 6">
                        <span v-if="verificandoPin" class="spinner-border spinner-border-sm me-2"></span>
                        <i v-else class="bi bi-unlock-fill me-2"></i>Desbloquear Acceso
                    </button>
                </form>
            </div>
        </main>

        <!-- ── CONTENIDO PRINCIPAL ── -->
        <main v-else class="container py-4 flex-grow-1">
            <!-- Alertas Flash y Errores de Validación -->
            <div v-if="$page.props.flash?.success" class="alert alert-success alert-dismissible fade show p-3 rounded-4 shadow-sm mb-4 border-2 border-success d-flex justify-content-between align-items-center flex-wrap gap-2" role="alert">
                <div>
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <span class="fw-bold">{{ $page.props.flash.success }}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a
                        :href="urlPlanillaBlanco"
                        target="_blank"
                        class="btn btn-sm btn-outline-dark fw-semibold rounded-pill px-3"
                    >
                        <i class="bi bi-file-earmark-pdf me-1"></i>Planilla en Blanco
                    </a>
                    <a
                        :href="urlPlanillaRellena"
                        target="_blank"
                        class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm"
                    >
                        <i class="bi bi-file-earmark-check-fill me-1"></i>Descargar Planilla Rellena (PDF)
                    </a>
                    <button type="button" class="btn-close position-static" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <div v-if="$page.props.flash?.error" class="alert alert-danger alert-dismissible fade show p-3 rounded-4 shadow-sm mb-4 border-2 border-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <span class="fw-bold">{{ $page.props.flash.error }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <div v-if="Object.keys($page.props.errors || {}).length > 0" class="alert alert-danger rounded-4 shadow-sm mb-4 border-2 border-danger p-3" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>No se pudo guardar la evaluación:</div>
                <ul class="mb-0 small ps-3">
                    <li v-for="(err, k) in $page.props.errors" :key="k">{{ err }}</li>
                </ul>
            </div>

            <!-- ════════════════════════════════════════════════════════════ -->
            <!-- PESTAÑA 1: DATOS DEL GRUPO Y PROYECTO EVALUADO -->
            <!-- ════════════════════════════════════════════════════════════ -->
            <section v-show="tabActiva === 'datos'" class="animate-fadeIn">
                <div class="row g-4">
                    <!-- Ficha Técnica Principal -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
                            <div class="card-header bg-dark text-white p-3 d-flex justify-content-between align-items-center border-bottom border-danger border-3">
                                <h5 class="m-0 fw-bold d-flex align-items-center gap-2 text-white">
                                    <i class="bi bi-journal-bookmark-fill text-danger"></i> Ficha Técnica del Proyecto
                                </h5>
                                <span class="badge bg-danger fs-6 px-3 py-1 font-monospace">{{ equipo.equ_codigo }}</span>
                            </div>
                            <div class="card-body p-4 text-dark" style="font-size: 1.05rem; line-height: 1.6;">
                                <div class="mb-3">
                                    <label class="text-muted small fw-bold text-uppercase d-block mb-1">Título Oficial del Proyecto</label>
                                    <h4 class="fw-bold text-dark mb-0">{{ equipo.equ_titulo || 'Sin título asignado' }}</h4>
                                </div>

                                <div class="mb-4">
                                    <label class="text-muted small fw-bold text-uppercase d-block mb-1">Resumen Ejecutivo / Alcance Técnico</label>
                                    <div class="p-3 bg-light rounded-3 border border-start border-4 border-danger text-justify">
                                        {{ proyecto.pco_resumen || 'No se ha registrado un resumen técnico para este proyecto.' }}
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 bg-light border">
                                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Línea de Investigación</label>
                                            <div class="fw-bold text-dark">
                                                <i class="bi bi-diagram-3-fill text-danger me-1"></i>
                                                {{ proyecto.pco_linea_investigacion || 'Sistemas de Información y Desarrollo de Software' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 bg-light border">
                                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Ubicación Académica</label>
                                            <div class="fw-bold text-dark">
                                                <i class="bi bi-mortarboard-fill text-danger me-1"></i>
                                                {{ equipo.trayecto?.tra_nombre || 'Trayecto' }} &bull; Sección {{ equipo.seccion?.sec_codigo }} ({{ equipo.seccion?.turno?.tur_nombre || 'Turno Regular' }})
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Comunidad Beneficiada -->
                        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                            <div class="card-header bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="m-0 fw-bold text-dark d-flex align-items-center gap-2">
                                    <i class="bi bi-geo-alt-fill text-danger"></i> Comunidad Beneficiada y Ámbito
                                </h5>
                                <span class="badge bg-dark">Impacto Territorial</span>
                            </div>
                            <div class="card-body p-4 text-dark">
                                <h5 class="fw-bold text-dark mb-2">
                                    {{ equipo.proyecto_comunidad?.comunidad?.com_nombre || 'Comunidad no registrada' }}
                                </h5>
                                <p class="text-muted mb-3">
                                    <strong><i class="bi bi-pin-map text-danger me-1"></i>Dirección / Sector:</strong>
                                    {{ equipo.proyecto_comunidad?.comunidad?.com_direccion || equipo.proyecto_comunidad?.comunidad?.com_sector || 'Sector no especificado' }}
                                </p>
                                <div v-if="responsable_comunidad" class="alert alert-light border rounded-3 p-3 mb-0">
                                    <strong class="text-dark d-block mb-1">
                                        <i class="bi bi-person-badge-fill text-danger me-1"></i> Responsable de la Comunidad:
                                    </strong>
                                    <div>{{ responsable_comunidad.rco_nombre }} &bull; C.I. {{ responsable_comunidad.rco_cedula }}</div>
                                    <div class="small text-muted" v-if="responsable_comunidad.rco_telefono">Teléfono de contacto: {{ responsable_comunidad.rco_telefono }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Columna Lateral: Asesores e Integrantes -->
                    <div class="col-lg-4">
                        <!-- Docente y Tutor -->
                        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
                            <div class="card-header bg-dark text-white p-3 border-bottom border-danger border-3">
                                <h6 class="m-0 fw-bold text-white"><i class="bi bi-people-fill text-danger me-1"></i> Docente y Tutor Asesor</h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="mb-3 pb-3 border-bottom">
                                    <span class="badge bg-danger-subtle text-danger fw-bold mb-1">Docente de Proyecto</span>
                                    <div class="fw-bold text-dark fs-6" v-if="docente">
                                        {{ docente.usu_primer_nombre }} {{ docente.usu_primer_apellido }}
                                    </div>
                                    <div class="small text-muted" v-if="docente">C.I. {{ docente.usu_cedula }} &bull; {{ docente.usu_email }}</div>
                                    <div class="text-muted small" v-else>No asignado a la sección</div>
                                </div>
                                <div>
                                    <span class="badge bg-dark-subtle text-dark fw-bold mb-1">Tutor de Proyecto</span>
                                    <div class="fw-bold text-dark fs-6" v-if="tutor">
                                        {{ tutor.usu_primer_nombre }} {{ tutor.usu_primer_apellido }}
                                    </div>
                                    <div class="small text-muted" v-if="tutor">C.I. {{ tutor.usu_cedula }} &bull; {{ tutor.usu_email }}</div>
                                    <div class="text-muted small" v-else>No asignado</div>
                                </div>
                            </div>
                        </div>

                        <!-- Integrantes del Equipo -->
                        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                            <div class="card-header bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                <h6 class="m-0 fw-bold text-dark">
                                    <i class="bi bi-mortarboard text-danger me-1"></i> Integrantes ({{ integrantes_detalles.length }})
                                </h6>
                                <span class="badge bg-danger rounded-pill">{{ integrantes_detalles.length }} estudiantes</span>
                            </div>
                            <ul class="list-group list-group-flush">
                                <li
                                    v-for="integ in integrantes_detalles"
                                    :key="integ.usu_id"
                                    class="list-group-item p-3 d-flex align-items-center justify-content-between"
                                >
                                    <div>
                                        <div class="fw-bold text-dark">{{ integ.nombre_completo }}</div>
                                        <div class="small text-muted font-monospace">C.I. {{ integ.cedula }}</div>
                                    </div>
                                    <span v-if="integ.es_lider" class="badge bg-danger text-uppercase px-2 py-1">Líder</span>
                                    <span v-else class="badge bg-light text-dark border px-2 py-1">Integrante</span>
                                </li>
                            </ul>
                            <div class="card-footer bg-light text-center p-3">
                                <button class="btn btn-outline-danger btn-sm w-100 fw-bold" @click="tabActiva = 'expediente'">
                                    Ver Expediente Detallado de Cada Uno &rarr;
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════════════════════════════════════ -->
            <!-- PESTAÑA 2: HISTORIAL ACADÉMICO DEL GRUPO -->
            <!-- ════════════════════════════════════════════════════════════ -->
            <section v-show="tabActiva === 'historial'" class="animate-fadeIn">
                <div class="row g-4">
                    <!-- Calificaciones Acumuladas Semestre 1 y 2 -->
                    <div class="col-12">
                        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
                            <div class="card-header bg-dark text-white p-3 border-bottom border-danger border-3">
                                <h5 class="m-0 fw-bold d-flex align-items-center gap-2 text-white">
                                    <i class="bi bi-bar-chart-steps text-danger"></i> Calificaciones Acumuladas y Trayectoria
                                </h5>
                            </div>
                            <div class="card-body p-4">
                                <div class="row g-3">
                                    <!-- Semestre Impar (Cualitativo) -->
                                    <div class="col-md-6">
                                        <div class="p-3 border-2 border-danger-subtle rounded-4 bg-light h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-dark text-white px-2 py-1">Semestre Impar (Cualitativo)</span>
                                                <span class="badge bg-secondary">Pre-Socialización</span>
                                            </div>
                                            <div class="fw-bold fs-5 text-dark mb-1">
                                                {{ preSocGeneral ? (preSocGeneral.soc_apto ? 'CALIFICADO COMO APTO' : 'NO APTO') : 'Sin registro de Pre-Socialización' }}
                                            </div>
                                            <p class="small text-muted mb-2">
                                                {{ preSocGeneral?.soc_observaciones || 'No se registraron observaciones adicionales en la Pre-Socialización.' }}
                                            </p>
                                            <div class="small text-dark" v-if="preSocGeneral?.soc_fecha">
                                                <strong>Fecha del acto:</strong> {{ preSocGeneral.soc_fecha }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Semestre Par (Cuantitativo) -->
                                    <div class="col-md-6">
                                        <div class="p-3 border-2 border-success-subtle rounded-4 bg-light h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-success text-white px-2 py-1">Semestre Par (Cuantitativo)</span>
                                                <span class="badge bg-dark">Socialización Final (100%)</span>
                                            </div>
                                            <div class="fw-bold fs-5 text-dark mb-1">
                                                Puntos de Control: {{ puntosControl.length }} evaluados
                                            </div>
                                            <p class="small text-muted mb-2">
                                                Ponderación oficial: Docente (40%) + Jurado Evaluador (30%) + Comunidad (20%) + Autoevaluación Estudiantil (10%).
                                            </p>
                                            <div class="small text-dark" v-if="socFinalGeneral?.soc_fecha">
                                                <strong>Fecha programada de defensa:</strong> {{ socFinalGeneral.soc_fecha }} &bull; {{ socFinalGeneral.soc_lugar }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Puntos de Control Evaluados -->
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                            <div class="card-header bg-light p-3 border-bottom">
                                <h5 class="m-0 fw-bold text-dark d-flex align-items-center gap-2">
                                    <i class="bi bi-check2-circle text-danger"></i> Puntos de Control y Seguimiento
                                </h5>
                            </div>
                            <div class="card-body p-3">
                                <div v-if="puntosControl.length === 0" class="text-center text-muted py-5">
                                    <i class="bi bi-clipboard-x fs-1 text-muted d-block mb-2"></i>
                                    No hay puntos de control registrados aún para esta sección.
                                </div>
                                <div v-else class="list-group list-group-flush">
                                    <div
                                        v-for="puc in puntosControl"
                                        :key="puc.puc_id"
                                        class="list-group-item p-3 border rounded-3 mb-2 bg-light"
                                    >
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark">Corte Semana {{ puc.puc_semana_corte }}</span>
                                            <span class="badge bg-dark">{{ puc.puc_fecha || 'Fecha programada' }}</span>
                                        </div>
                                        <div class="small text-muted mb-2">
                                            <strong>Instrumento:</strong> {{ puc.puc_tipo_instrumento || 'Pauta oficial' }}
                                        </div>
                                        <div v-if="puc.seq_observaciones" class="alert alert-white bg-white p-2 border rounded small mb-1">
                                            <strong>Observaciones del docente:</strong> {{ puc.seq_observaciones }}
                                        </div>
                                        <div v-if="puc.seq_cumplio_observaciones_anteriores !== null" class="small mt-1">
                                            <span v-if="puc.seq_cumplio_observaciones_anteriores" class="text-success fw-bold">
                                                <i class="bi bi-check-circle-fill me-1"></i> Cumplió observaciones previas
                                            </span>
                                            <span v-else class="text-danger fw-bold">
                                                <i class="bi bi-x-circle-fill me-1"></i> No cumplió observaciones previas
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Línea de Tiempo de Eventos del Equipo -->
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                            <div class="card-header bg-light p-3 border-bottom">
                                <h5 class="m-0 fw-bold text-dark d-flex align-items-center gap-2">
                                    <i class="bi bi-clock-history text-danger"></i> Línea de Tiempo de Eventos
                                </h5>
                            </div>
                            <div class="card-body p-3" style="max-height: 480px; overflow-y: auto;">
                                <div v-if="historial_eventos.length === 0" class="text-center text-muted py-5">
                                    <i class="bi bi-clock fs-1 text-muted d-block mb-2"></i>
                                    No hay eventos registrados en la bitácora del equipo.
                                </div>
                                <div v-else class="timeline">
                                    <div
                                        v-for="(ev, idx) in historial_eventos"
                                        :key="idx"
                                        class="p-3 mb-2 border rounded-3 bg-white border-start border-4 border-danger shadow-xs"
                                    >
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark">{{ ev.teq_nombre || 'Evento del Equipo' }}</span>
                                            <small class="text-muted font-monospace">{{ ev.heq_fecha_evento }}</small>
                                        </div>
                                        <p class="small text-muted mb-0">{{ ev.heq_motivo || 'Sin detalles' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════════════════════════════════════ -->
            <!-- PESTAÑA 3: EXPEDIENTE INDIVIDUAL POR ESTUDIANTE -->
            <!-- ════════════════════════════════════════════════════════════ -->
            <section v-show="tabActiva === 'expediente'" class="animate-fadeIn">
                <div class="alert alert-dark p-3 rounded-4 mb-4 d-flex align-items-center justify-content-between border-0 shadow-sm">
                    <div>
                        <i class="bi bi-person-lines-fill text-danger me-2 fs-5"></i>
                        <strong>Expediente Individual de Integrantes:</strong> Seleccione a cada estudiante para consultar su récord de asistencia, estado reglamentario y antecedentes académicos.
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Lista de Integrantes (Selector) -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                            <div class="card-header bg-dark text-white p-3 border-bottom border-danger border-3">
                                <h6 class="m-0 fw-bold text-white">Seleccione un Estudiante:</h6>
                            </div>
                            <div class="list-group list-group-flush p-2">
                                <button
                                    v-for="integ in integrantes_detalles"
                                    :key="integ.usu_id"
                                    type="button"
                                    class="list-group-item list-group-item-action p-3 rounded-3 mb-2 border d-flex align-items-center justify-content-between text-start transition-all"
                                    :class="{ 'bg-danger text-white border-danger shadow': estudianteSeleccionado?.usu_id === integ.usu_id, 'bg-light': estudianteSeleccionado?.usu_id !== integ.usu_id }"
                                    @click="estudianteSeleccionado = integ"
                                >
                                    <div>
                                        <div class="fw-bold fs-6" :class="{ 'text-white': estudianteSeleccionado?.usu_id === integ.usu_id, 'text-dark': estudianteSeleccionado?.usu_id !== integ.usu_id }">
                                            {{ integ.nombre_completo }}
                                        </div>
                                        <div class="small font-monospace" :class="{ 'text-white-50': estudianteSeleccionado?.usu_id === integ.usu_id, 'text-muted': estudianteSeleccionado?.usu_id !== integ.usu_id }">
                                            C.I. {{ integ.cedula }} &bull; Asist.: {{ integ.porcentaje_asistencia ?? 100 }}%
                                        </div>
                                        <span
                                            v-if="integ.reprobado_inasistencia"
                                            class="badge mt-1"
                                            :class="estudianteSeleccionado?.usu_id === integ.usu_id ? 'bg-warning text-dark' : 'bg-danger text-white'"
                                        >
                                            <i class="bi bi-exclamation-octagon-fill me-1"></i>&gt;25% Inasistencia
                                        </span>
                                    </div>
                                    <i class="bi bi-chevron-right fs-5"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Ficha Detallada del Estudiante Seleccionado -->
                    <div class="col-lg-8">
                        <div v-if="estudianteSeleccionado" class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                            <div class="card-header bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="fw-bold text-dark m-0">{{ estudianteSeleccionado.nombre_completo }}</h5>
                                    <span class="small text-muted font-monospace">Cédula de Identidad: V-{{ estudianteSeleccionado.cedula }}</span>
                                </div>
                                <span v-if="estudianteSeleccionado.es_lider" class="badge bg-danger fs-6 px-3 py-1">Líder del Equipo</span>
                                <span v-else class="badge bg-secondary fs-6 px-3 py-1">Integrante</span>
                            </div>

                            <div class="card-body p-4 text-dark" style="font-size: 1.05rem;">
                                <!-- Resumen Individual PNF de Asistencia y Alerta de Inasistencia (>25%) -->
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded-3 border bg-light mb-3">
                                    <div>
                                        <span class="small text-muted fw-bold text-uppercase d-block">Asistencia Acumulada en Puntos de Control</span>
                                        <span class="fs-5 fw-bold" :class="estudianteSeleccionado.reprobado_inasistencia ? 'text-danger' : 'text-success'">
                                            {{ estudianteSeleccionado.porcentaje_asistencia ?? 100 }}% Asistencia
                                        </span>
                                        <span class="small text-muted ms-2">
                                            (Inasistencias injustificadas: {{ estudianteSeleccionado.porcentaje_inasistencia ?? 0 }}%)
                                        </span>
                                    </div>
                                    <span
                                        class="badge px-3 py-2 fs-6"
                                        :class="estudianteSeleccionado.reprobado_inasistencia ? 'bg-danger text-white' : 'bg-dark text-white'"
                                    >
                                        {{ estudianteSeleccionado.condicion_pnf || 'En Curso' }}
                                    </span>
                                </div>

                                <div
                                    v-if="estudianteSeleccionado.reprobado_inasistencia"
                                    class="alert alert-danger border-2 border-danger rounded-3 p-3 mb-4"
                                    role="alert"
                                >
                                    <div class="fw-bold d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                                        ALERTA REGLAMENTO PNF: Reprobación Individual por Inasistencia (&gt;25%)
                                    </div>
                                    <p class="small mb-0">
                                        Este estudiante acumula <strong>{{ estudianteSeleccionado.porcentaje_inasistencia }}% de inasistencias injustificadas</strong> (asistencia inferior al 75% reglamentario). Esta penalización aplica <strong>exclusivamente a su expediente individual</strong> y no afecta la calificación ni aprobación de sus compañeros de equipo.
                                    </p>
                                </div>

                                <!-- Récord de Asistencia en Puntos de Control -->
                                <h6 class="fw-bold text-dark mb-3">
                                    <i class="bi bi-calendar-check text-danger me-1"></i> Récord de Asistencia en Puntos de Control:
                                </h6>
                                <div v-if="estudianteSeleccionado.asistencias.length === 0" class="text-muted small mb-4 p-3 bg-light rounded text-center">
                                    No se registran asistencias en los cortes de puntos de control.
                                </div>
                                <div v-else class="table-responsive mb-4">
                                    <table class="table table-bordered table-sm align-middle text-center">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Corte</th>
                                                <th>Fecha</th>
                                                <th>Asistencia</th>
                                                <th>Observación / Justificativo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(asist, i) in estudianteSeleccionado.asistencias" :key="i">
                                                <td class="fw-bold">Semana {{ asist.puc_semana_corte }}</td>
                                                <td>{{ asist.puc_fecha || 'S/F' }}</td>
                                                <td>
                                                    <span v-if="asist.apc_asistio" class="badge bg-success">Asistió</span>
                                                    <span v-else-if="asist.apc_justificacion" class="badge bg-warning text-dark">Justificado</span>
                                                    <span v-else class="badge bg-danger">Inasistente</span>
                                                </td>
                                                <td class="text-start small">{{ asist.apc_observacion || asist.apc_justificacion || 'Sin observaciones' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Condición en Pre-Socialización -->
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="bi bi-signpost-split text-danger me-1"></i> Condición en Pre-Socialización (Semestre Impar):
                                </h6>
                                <div class="p-3 bg-light rounded-3 border mb-4">
                                    <div v-if="estudianteSeleccionado.pre_socializacion">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <strong class="text-dark">Avanza al Semestre Par:</strong>
                                            <span v-if="estudianteSeleccionado.pre_socializacion.iso_avanza" class="badge bg-success fs-6">SÍ AVANZA</span>
                                            <span v-else class="badge bg-danger fs-6">NO AVANZA</span>
                                        </div>
                                        <div class="small text-muted">
                                            {{ estudianteSeleccionado.pre_socializacion.iso_justificacion || 'Cumplió satisfactoriamente con la pre-socialización del proyecto.' }}
                                        </div>
                                    </div>
                                    <div v-else class="text-muted small">
                                        No se registra evaluación previa en pre-socialización para este integrante.
                                    </div>
                                </div>

                                <!-- Calificaciones Previas Registradas -->
                                <h6 class="fw-bold text-dark mb-2">
                                    <i class="bi bi-award text-danger me-1"></i> Calificaciones Previas Asignadas:
                                </h6>
                                <div v-if="estudianteSeleccionado.calificaciones.length === 0" class="text-muted small p-3 bg-light rounded text-center">
                                    Aún no se han registrado calificaciones para este estudiante en este acto.
                                </div>
                                <div v-else class="list-group list-group-flush border rounded-3">
                                    <div
                                        v-for="(calif, idx) in estudianteSeleccionado.calificaciones"
                                        :key="idx"
                                        class="list-group-item p-3 d-flex justify-content-between align-items-center"
                                    >
                                        <div>
                                            <span class="badge bg-dark text-uppercase mb-1">{{ calif.rol_evaluador }}</span>
                                            <div class="fw-bold text-dark">{{ calif.nombre_evaluador }}</div>
                                            <small class="text-muted">{{ calif.observacion_individual || 'Sin nota individual' }}</small>
                                        </div>
                                        <div class="fs-4 fw-bold text-danger font-monospace">
                                            {{ calif.calificacion }} pts
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center text-muted">
                            <i class="bi bi-person-bounding-box text-secondary fs-1 mb-2"></i>
                            <h5 class="fw-bold text-dark">Seleccione un estudiante</h5>
                            <p class="small mb-0">Haga clic en la lista de la izquierda para visualizar el expediente completo.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════════════════════════════════════ -->
            <!-- PESTAÑA 4: FORMULARIO DE CALIFICACIÓN DE SOCIALIZACIÓN -->
            <!-- ════════════════════════════════════════════════════════════ -->
            <section v-show="tabActiva === 'evaluacion'" class="animate-fadeIn">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="card border-0 shadow-lg rounded-4 bg-white overflow-hidden">
                            <!-- Encabezado del Formulario -->
                            <div class="card-header bg-dark text-white p-4 border-bottom border-danger border-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                    <div>
                                        <span class="badge bg-danger text-uppercase px-2 py-1 small">Ficha de Rendimiento Oficial UPTP</span>
                                        <h3 class="h4 fw-bold text-white mb-0 mt-1">Calificación de la Socialización Final</h3>
                                        <p class="text-white-50 small mb-0">Escala Oficial PNF: 1 a 20 puntos &bull; Calificación mínima aprobatoria: <strong>16.00 pts</strong></p>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <a
                                            v-if="equipo?.equ_id"
                                            :href="urlPlanillaBlanco"
                                            target="_blank"
                                            class="btn btn-outline-light btn-sm rounded-pill px-3"
                                        >
                                            <i class="bi bi-file-earmark-pdf me-1"></i>Planilla PDF en Blanco
                                        </a>
                                        <a
                                            v-if="equipo?.equ_id && tienePlanillaRellenaDisponible"
                                            :href="urlPlanillaRellena"
                                            target="_blank"
                                            class="btn btn-warning text-dark fw-bold btn-sm rounded-pill px-3 shadow-sm"
                                        >
                                            <i class="bi bi-file-earmark-check-fill me-1"></i>Descargar Planilla Rellena (PDF)
                                        </a>
                                        <div class="bg-black p-3 rounded-4 border border-secondary text-end font-monospace text-warning shadow-sm">
                                            <small class="d-block text-white-50" style="font-size: 0.72rem; letter-spacing: 0.5px;">PROMEDIO DEL EQUIPO</small>
                                            <span class="fs-3 fw-bold">{{ promedioCalculado }} <small class="fs-6 text-white-50">pts</small></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <form @submit.prevent="consignarCalificacion" class="p-3 p-md-5">
                                <div v-if="acta_cerrada" class="alert alert-danger border-2 fw-bold mb-4">
                                    <i class="bi bi-shield-lock-fill me-2"></i>
                                    Modo Solo Lectura: El Acta Final de este proyecto ya fue cerrada. Las calificaciones son inmutables.
                                </div>
                                <!-- 1. Identificación del Evaluador -->
                                <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                                    <i class="bi bi-person-badge-fill text-danger"></i> 1. Identificación del Evaluador
                                </h5>

                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-dark small">Rol del Evaluador <span class="text-danger">*</span></label>
                                        <SelectBuscable v-model="formCalif.rol_evaluador" :options="opcionesRolJurado" placeholder="Seleccionar rol..." />
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-dark small">
                                            Cédula de Identidad <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group input-group-lg">
                                            <input
                                                v-model="formCalif.cedula_evaluador"
                                                type="text"
                                                inputmode="numeric"
                                                pattern="[0-9]*"
                                                maxlength="15"
                                                class="form-control"
                                                placeholder="Solo números (Ej: 12345678)"
                                                @input="onCedulaEvaluadorInput"
                                                @blur="buscarEvaluadorPorCedula(formCalif.cedula_evaluador)"
                                                required
                                            />
                                            <button
                                                type="button"
                                                class="btn btn-outline-secondary"
                                                title="Buscar persona en el sistema"
                                                :disabled="buscandoEvaluador"
                                                @click="buscarEvaluadorPorCedula(formCalif.cedula_evaluador)"
                                            >
                                                <span v-if="buscandoEvaluador" class="spinner-border spinner-border-sm"></span>
                                                <i v-else class="bi bi-search"></i>
                                            </button>
                                        </div>
                                        <div v-if="evaluadorEncontrado" class="mt-1">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-check-circle-fill me-1"></i>Persona encontrada en el sistema
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-dark small">Nombre y Apellido <span class="text-danger">*</span></label>
                                        <input
                                            v-model="formCalif.nombre_evaluador"
                                            type="text"
                                            class="form-control form-control-lg"
                                            placeholder="Ej: Ing. Pedro Pérez"
                                            required
                                        />
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark small">Institución / Comunidad Representada</label>
                                        <input
                                            v-model="formCalif.institucion_evaluador"
                                            type="text"
                                            class="form-control form-control-lg"
                                            placeholder="Ej: Dpto. de Informática UPTP / Consejo Comunal La Victoria"
                                        />
                                    </div>
                                </div>

                                <!-- 2. Plantilla Oficial PDF por Actor y Trayecto (Indicadores Grupales + Matriz Individual) -->
                                <div v-if="plantillaActivaRol" class="mb-4">
                                    <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <span>
                                            <i class="bi bi-list-check text-danger me-1"></i> 2. Instrumento Oficial ({{ equipo.trayecto?.tra_nombre || 'PST' }} — {{ formCalif.rol_evaluador === 'comunidad' ? 'Comunidad' : 'Jurado / Institución' }})
                                        </span>
                                    </h5>
                                    <InstrumentoEvaluacionForm
                                        :key="formCalif.rol_evaluador + '-' + (previoInstrumentoRol?.updated_at || 'new')"
                                        :plantilla="plantillaActivaRol"
                                        :integrantes="integrantes_detalles"
                                        :respuestas-grupales-iniciales="respuestasGrupalesInicialesEstables"
                                        :respuestas-individuales-iniciales="respuestasIndividualesInicialesEstables"
                                        :readonly="acta_cerrada"
                                        @change="onInstrumentoRolChange"
                                    />
                                </div>
                                <template v-else>
                                <!-- 2. Rúbrica Estructurada por Criterios e Indicadores (Fallback) -->
                                <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span>
                                        <i class="bi bi-list-check text-danger me-1"></i> 2. Rúbrica Estructurada por Criterios e Indicadores
                                    </span>
                                    <span class="badge bg-dark fs-6 px-3 py-2 font-monospace">
                                        Total Rúbrica: {{ totalRubricaCalculada }} / 20.00 pts
                                    </span>
                                </h5>
                                <div class="row g-3 mb-3">
                                    <div v-for="(crit, cIdx) in criteriosEstado" :key="crit.id_criterio || cIdx" class="col-md-6">
                                        <div class="p-3 rounded-3 border bg-light h-100">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <div class="fw-bold text-dark small">
                                                    {{ cIdx + 1 }}. {{ crit.nombre_criterio }}
                                                </div>
                                                <span class="badge bg-secondary flex-shrink-0">Máx. {{ crit.puntaje_maximo }} pts</span>
                                            </div>
                                            <ul v-if="crit.indicadores && crit.indicadores.length" class="small text-muted ps-3 mb-2">
                                                <li v-for="(ind, iIdx) in crit.indicadores" :key="iIdx">{{ ind }}</li>
                                            </ul>
                                            <div class="d-flex align-items-center gap-2 mt-2">
                                                <input
                                                    v-model.number="crit.puntaje_asignado"
                                                    type="range"
                                                    min="0"
                                                    :max="crit.puntaje_maximo"
                                                    step="0.5"
                                                    class="form-range flex-grow-1"
                                                    @input="aplicarRubricaATodos"
                                                />
                                                <input
                                                    v-model.number="crit.puntaje_asignado"
                                                    type="number"
                                                    min="0"
                                                    :max="crit.puntaje_maximo"
                                                    step="0.5"
                                                    class="form-control form-control-sm text-center fw-bold"
                                                    style="width: 75px;"
                                                    @input="aplicarRubricaATodos"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end mb-4">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"
                                        @click="aplicarRubricaATodos"
                                    >
                                        <i class="bi bi-calculator me-1"></i>
                                        Aplicar {{ totalRubricaCalculada }} pts a todos los integrantes (ajustable individualmente abajo)
                                    </button>
                                </div>

                                <!-- 3. Calificación Individualizada por Estudiante -->
                                <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                                    <i class="bi bi-mortarboard-fill text-danger"></i> 3. Calificación Individualizada por Estudiante (1 a 20 pts)
                                </h5>
                                <p class="text-muted small mb-3">
                                    Asigne la nota cuantitativa individual a cada estudiante en función de su defensa oral, dominio del tema y respuestas a las preguntas:
                                </p>

                                <div class="table-responsive mb-4">
                                    <table class="table table-hover table-bordered align-middle">
                                        <thead class="table-dark">
                                            <tr>
                                                <th style="width: 35%;">Estudiante</th>
                                                <th style="width: 25%;" class="text-center">Calificación (1 - 20) <span class="text-danger">*</span></th>
                                                <th style="width: 40%;">Observación Individual (Opcional)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="integ in integrantes_detalles" :key="integ.usu_id">
                                                <td>
                                                    <div class="fw-bold text-dark fs-6">{{ integ.nombre_completo }}</div>
                                                    <div class="small text-muted font-monospace">C.I. {{ integ.cedula }} &bull; Asist.: {{ integ.porcentaje_asistencia ?? 100 }}%</div>
                                                    <span v-if="integ.es_lider" class="badge bg-danger mt-1 me-1">Líder</span>
                                                    <div v-if="integ.reprobado_inasistencia" class="alert alert-danger py-1 px-2 mt-2 mb-0 small fw-bold border-danger">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                        ALERTA PNF: &gt;25% inasistencias (Reprobación individual; no afecta al grupo).
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <div class="input-group input-group-lg justify-content-center">
                                                        <input
                                                            v-model.number="formCalif.calificaciones[integ.usu_id]"
                                                            type="number"
                                                            step="0.5"
                                                            min="1"
                                                            max="20"
                                                            class="form-control text-center fw-bold fs-4 border-2"
                                                            :class="{ 'border-danger text-danger bg-danger-subtle': (formCalif.calificaciones[integ.usu_id] || 0) < 16 || integ.reprobado_inasistencia, 'border-success text-success bg-success-subtle': (formCalif.calificaciones[integ.usu_id] || 0) >= 16 && !integ.reprobado_inasistencia }"
                                                            placeholder="20"
                                                            required
                                                            style="max-width: 140px;"
                                                        />
                                                    </div>
                                                    <div class="small mt-1 fw-bold">
                                                        <span v-if="integ.reprobado_inasistencia" class="badge bg-danger">
                                                            Reprobado por Inasistencia
                                                        </span>
                                                        <span v-else-if="(formCalif.calificaciones[integ.usu_id] || 0) >= 16" class="badge bg-success">
                                                            <i class="bi bi-check-circle-fill me-1"></i>Aprobado (≥ 16 pts)
                                                        </span>
                                                        <span v-else class="badge bg-danger">
                                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Reprobado (&lt; 16 pts)
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <input
                                                        v-model="formCalif.observaciones_individuales[integ.usu_id]"
                                                        type="text"
                                                        class="form-control"
                                                        placeholder="Comentarios sobre el desempeño individual del estudiante..."
                                                    />
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                </template>

                                <!-- 3. Síntesis Cualitativa y Nivel de Logro General -->
                                <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                                    <i class="bi bi-chat-square-quote-fill text-danger"></i> 3. Síntesis y Nivel de Logro Cualitativo de la Socialización
                                </h5>

                                <div class="row g-3 mb-4">
                                    <div class="col-md-8">
                                        <label class="form-label fw-bold text-dark small d-block">
                                            Nivel de Logro Institucional <span class="badge bg-dark-subtle text-dark border ms-1">Cálculo Automático</span>
                                        </label>
                                        <div class="p-3 rounded-3 border bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge fs-6 px-3 py-2" :class="nivelLogroInfo.badgeClass">
                                                    {{ nivelLogroInfo.valor }}
                                                </span>
                                                <span class="small fw-semibold text-dark">({{ nivelLogroInfo.rango }})</span>
                                            </div>
                                            <span class="small text-muted font-monospace">
                                                Promedio calculado: <strong>{{ promedioCalculado }} / 20.00 pts</strong>
                                            </span>
                                        </div>
                                        <div class="form-text small">
                                            Se actualiza automáticamente en tiempo real según los puntajes asignados en los indicadores (escala oficial PST 2018).
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark small">
                                            Observación y Valoración Cualitativa General <span class="text-danger">* (mínimo 15 caracteres)</span>
                                        </label>
                                        <textarea
                                            v-model="formCalif.observacion_cualitativa"
                                            rows="4"
                                            class="form-control form-control-lg"
                                            placeholder="Describa el desenvolvimiento general del equipo, calidad técnica del producto o software, aplicabilidad en la comunidad y solvencia en las respuestas..."
                                            required
                                        ></textarea>
                                        <div class="form-text small" :class="(formCalif.observacion_cualitativa || '').length >= 15 ? 'text-success' : 'text-danger'">
                                            Mínimo 15 caracteres (actual: {{ (formCalif.observacion_cualitativa || '').length }}). Esta valoración se registrará en el Acta Final del Trayecto.
                                        </div>
                                    </div>
                                </div>

                                <!-- Banner Directo de Descarga PDF tras Guardar -->
                                <div v-if="tienePlanillaRellenaDisponible" class="alert alert-success border-2 border-success rounded-4 p-3 mt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <i class="bi bi-check-circle-fill text-success me-1"></i>Evaluación guardada y lista para respaldo oficial
                                        </div>
                                        <div class="small text-muted">Puede descargar la planilla rellena con las calificaciones consignadas o la versión en blanco.</div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a
                                            :href="urlPlanillaBlanco"
                                            target="_blank"
                                            class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3"
                                        >
                                            <i class="bi bi-file-earmark-pdf me-1"></i>Planilla en Blanco (PDF)
                                        </a>
                                        <a
                                            :href="urlPlanillaRellena"
                                            target="_blank"
                                            class="btn btn-success btn-sm fw-bold rounded-pill px-3 shadow-sm"
                                        >
                                            <i class="bi bi-file-earmark-check-fill me-1"></i>Descargar Planilla Rellena (PDF)
                                        </a>
                                    </div>
                                </div>

                                <!-- Botón de Consignación -->
                                <div class="d-grid mt-3">
                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-lg py-3 fw-bold rounded-pill shadow fs-5"
                                        :disabled="loadingSubmit || minutosRestantesCalc <= 0 || acta_cerrada"
                                    >
                                        <span v-if="loadingSubmit" class="spinner-border spinner-border-sm me-2"></span>
                                        <i v-else class="bi bi-check2-circle me-2"></i>
                                        Consignar Calificación de Socialización
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="bg-white border-top py-3 text-center text-muted small mt-auto">
            <div class="container">
                &copy; {{ new Date().getFullYear() }} SISCON-PST &bull; UPTP "Juan de Jesús Montilla". Enlace temporal emitido para evaluación oficial.
            </div>
        </footer>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import SelectBuscable from '@/Components/SelectBuscable.vue';
import InstrumentoEvaluacionForm from '@/Components/InstrumentoEvaluacionForm.vue';
import { calcularNivelLogro } from '@/utils/nivelLogro';
import { alertaSistema, confirmarAccion } from '@/utils/dialogo';

const props = defineProps({
    token: String,
    tiempo_restante_texto: String,
    minutos_restantes: Number,
    expira_formateado: String,
    pin_verificado: { type: Boolean, default: true },
    criterios_rubrica: { type: Array, default: () => [] },
    equipo: Object,
    proyecto: Object,
    tutor: Object,
    docente: Object,
    responsable_comunidad: Object,
    historial_eventos: { type: Array, default: () => [] },
    puntos_control: { type: Array, default: () => [] },
    evaluaciones_semestrales: { type: Array, default: () => [] },
    socializaciones: { type: Array, default: () => [] },
    integrantes_detalles: { type: Array, default: () => [] },
    evaluaciones_token: { type: Array, default: () => [] },
    plantillas_por_rol: { type: Object, default: () => ({}) },
    instrumentos_previos: { type: Array, default: () => [] },
    consolidado_100: { type: Object, default: null },
    acta_cerrada: { type: Boolean, default: false },
});

const pinInput = ref('');
const verificandoPin = ref(false);
const opcionesRolJurado = [
    { value: "jurado", label: "Jurado Evaluador (Ponderación 30%)" },
    { value: "comunidad", label: "Responsable de la Comunidad (Ponderación 20%)" },
];
const opcionesNivelLogroJurado = [
    { value: "Logrado con Excelencia", label: "Logrado con Excelencia (18 - 20 pts)" },
    { value: "Logrado", label: "Logrado (16 - 17.99 pts)" },
    { value: "En Proceso", label: "En Proceso (10 - 15.99 pts)" },
    { value: "No Logrado", label: "No Logrado (< 10 pts)" },
];
const verificarPin = () => {
    verificandoPin.value = true;
    router.post(`/evaluacion-jurado/${props.token}/verificar-pin`, { pin: pinInput.value }, {
        onFinish: () => { verificandoPin.value = false; }
    });
};

const criteriosEstado = ref(
    (props.criterios_rubrica || []).map((c) => ({
        ...c,
        indicadores: Array.isArray(c.indicadores) ? c.indicadores : (c.descripcion ? [c.descripcion] : []),
        puntaje_maximo: Number(c.puntaje_maximo || 5),
        puntaje_asignado: Number(c.puntaje_maximo || 5),
    })),
);

const totalRubricaCalculada = computed(() => {
    const sum = criteriosEstado.value.reduce((acc, c) => acc + Math.min(Number(c.puntaje_maximo), Math.max(0, Number(c.puntaje_asignado) || 0)), 0);
    return Math.min(20, Math.max(1, Number(sum.toFixed(2))));
});

const aplicarRubricaATodos = () => {
    const val = totalRubricaCalculada.value;
    Object.keys(formCalif.value.calificaciones).forEach((k) => {
        formCalif.value.calificaciones[k] = val;
    });
};

const tabActiva = ref('evaluacion');
const puntosControl = computed(() => props.puntos_control || []);
const estudianteSeleccionado = ref(props.integrantes_detalles?.[0] || null);
const loadingSubmit = ref(false);
const guardadaEnSesion = ref(false);

// Cuenta regresiva de 12 horas en vivo
const segundosRestantes = ref(props.minutos_restantes * 60);
let timerInterval = null;

onMounted(() => {
    timerInterval = setInterval(() => {
        if (segundosRestantes.value > 0) {
            segundosRestantes.value--;
        }
    }, 1000);
});

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
});

const minutosRestantesCalc = computed(() => {
    return Math.floor(segundosRestantes.value / 60);
});

const tiempoRestanteLocal = computed(() => {
    if (segundosRestantes.value <= 0) return 'Expirado';
    const hrs = Math.floor(segundosRestantes.value / 3600);
    const mins = Math.floor((segundosRestantes.value % 3600) / 60);
    const secs = segundosRestantes.value % 60;
    return `${hrs}h ${mins < 10 ? '0' : ''}${mins}m ${secs < 10 ? '0' : ''}${secs}s`;
});

// Resumen de pre-socialización y socialización final
const preSocGeneral = computed(() => {
    return (props.socializaciones || []).find(s => s.tso_orden === 1);
});

const socFinalGeneral = computed(() => {
    return (props.socializaciones || []).find(s => s.tso_orden === 2);
});

// Formulario de Calificación
const califIniciales = {};
const obsIniciales = {};
(props.integrantes_detalles || []).forEach(integ => {
    // Si ya tiene calificación en este token, precargarla
    const evalPrevia = (props.evaluaciones_token || []).find(e => e.id_estudiante === integ.usu_id);
    califIniciales[integ.usu_id] = evalPrevia ? parseFloat(evalPrevia.calificacion) : 20;
    obsIniciales[integ.usu_id] = evalPrevia ? evalPrevia.observacion_individual : '';
});

const primerEvalToken = props.evaluaciones_token?.[0] || null;
const rolInicial = primerEvalToken?.rol_evaluador || 'jurado';
const instInicial = (props.instrumentos_previos || []).find((i) => i.einst_actor === rolInicial) || null;
let borradorInit = null;
try {
    const rawInit = sessionStorage.getItem(`siscon_jurado_borrador_${props.token}_${rolInicial}`);
    borradorInit = rawInit ? JSON.parse(rawInit) : null;
} catch {}

const formCalif = ref({
    rol_evaluador: rolInicial,
    codigo_instrumento: '',
    nombre_evaluador: primerEvalToken?.nombre_evaluador || instInicial?.einst_nombre_evaluador || borradorInit?.nombre_evaluador || '',
    cedula_evaluador: primerEvalToken?.cedula_evaluador || instInicial?.einst_cedula_evaluador || borradorInit?.cedula_evaluador || '',
    institucion_evaluador: primerEvalToken?.institucion_evaluador || instInicial?.einst_cargo_institucion || borradorInit?.institucion_evaluador || '',
    calificaciones: califIniciales,
    observaciones_individuales: obsIniciales,
    respuestas_grupales: {},
    respuestas_individuales: {},
    observacion_cualitativa: primerEvalToken?.observacion_general || instInicial?.einst_observaciones || borradorInit?.observacion_cualitativa || '',
    nivel_logro_cualitativo: primerEvalToken?.nivel_logro || 'Logrado con Excelencia',
});

const plantillaActivaRol = computed(() => {
    return props.plantillas_por_rol?.[formCalif.value.rol_evaluador] || null;
});

const previoInstrumentoRol = computed(() => {
    const cod = plantillaActivaRol.value?.codigo;
    if (!cod) return null;
    return (props.instrumentos_previos || []).find((i) => i.einst_codigo_instrumento === cod) || null;
});

const claveBorradorStorage = (rol) => `siscon_jurado_borrador_${props.token}_${rol}`;
const leerBorradorStorage = (rol) => {
    try {
        const raw = sessionStorage.getItem(claveBorradorStorage(rol));
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
};
const guardarBorradorStorage = () => {
    try {
        sessionStorage.setItem(claveBorradorStorage(formCalif.value.rol_evaluador), JSON.stringify({
            nombre_evaluador: formCalif.value.nombre_evaluador,
            cedula_evaluador: formCalif.value.cedula_evaluador,
            institucion_evaluador: formCalif.value.institucion_evaluador,
            observacion_cualitativa: formCalif.value.observacion_cualitativa,
            respuestas_grupales: formCalif.value.respuestas_grupales,
            respuestas_individuales: formCalif.value.respuestas_individuales,
            calificaciones: formCalif.value.calificaciones,
            observaciones_individuales: formCalif.value.observaciones_individuales,
        }));
    } catch {
        // Ignorar si sessionStorage no está disponible
    }
};

// Referencias estables para evitar reinicios de InstrumentoEvaluacionForm al cambiar de pestaña
const borradorActivo = computed(() => leerBorradorStorage(formCalif.value.rol_evaluador));
const objVacio = {};
const respuestasGrupalesInicialesEstables = computed(() => {
    if (previoInstrumentoRol.value?.einst_respuestas_grupales && Object.keys(previoInstrumentoRol.value.einst_respuestas_grupales).length > 0) {
        return previoInstrumentoRol.value.einst_respuestas_grupales;
    }
    return borradorActivo.value?.respuestas_grupales || objVacio;
});
const respuestasIndividualesInicialesEstables = computed(() => {
    if (previoInstrumentoRol.value?.einst_respuestas_individuales && Object.keys(previoInstrumentoRol.value.einst_respuestas_individuales).length > 0) {
        return previoInstrumentoRol.value.einst_respuestas_individuales;
    }
    return borradorActivo.value?.respuestas_individuales || objVacio;
});

const tienePlanillaRellenaDisponible = computed(() => {
    if (guardadaEnSesion.value) return true;
    if (previoInstrumentoRol.value) return true;
    return (props.evaluaciones_token || []).some((e) => e.rol_evaluador === formCalif.value.rol_evaluador);
});

const urlPlanillaBlanco = computed(() => {
    const cod = encodeURIComponent(plantillaActivaRol.value?.codigo || '');
    return `/evaluacion-jurado/${props.token}/planilla-pdf?actor=${formCalif.value.rol_evaluador}&codigo=${cod}&modo=blanco`;
});

const urlPlanillaRellena = computed(() => {
    const cod = encodeURIComponent(plantillaActivaRol.value?.codigo || '');
    return `/evaluacion-jurado/${props.token}/planilla-pdf?actor=${formCalif.value.rol_evaluador}&codigo=${cod}&modo=relleno`;
});

const onInstrumentoRolChange = (data) => {
    formCalif.value.codigo_instrumento = plantillaActivaRol.value?.codigo || '';
    formCalif.value.respuestas_grupales = data.respuestas_grupales || {};
    formCalif.value.respuestas_individuales = data.respuestas_individuales || {};
    formCalif.value.calificaciones = data.calificaciones_20 || formCalif.value.calificaciones;
    formCalif.value.observaciones_individuales = data.observaciones_individuales || formCalif.value.observaciones_individuales;
    guardarBorradorStorage();
};

const promedioCalculado = computed(() => {
    const notas = Object.values(formCalif.value.calificaciones);
    if (!notas.length) return '0.00';
    const suma = notas.reduce((acc, curr) => acc + (parseFloat(curr) || 0), 0);
    return (suma / notas.length).toFixed(2);
});

const nivelLogroInfo = computed(() => calcularNivelLogro(parseFloat(promedioCalculado.value)));
watch(nivelLogroInfo, (info) => {
    formCalif.value.nivel_logro_cualitativo = info.valor;
}, { immediate: true });

watch(() => [
    formCalif.value.nombre_evaluador,
    formCalif.value.cedula_evaluador,
    formCalif.value.institucion_evaluador,
    formCalif.value.observacion_cualitativa,
], () => {
    guardarBorradorStorage();
});

const buscandoEvaluador = ref(false);
const evaluadorEncontrado = ref(false);
let ultimaCedulaBuscada = '';
let timerBusquedaCed = null;

const buscarEvaluadorPorCedula = async (cedulaRaw) => {
    const ced = String(cedulaRaw || '').replace(/\D/g, '').slice(0, 15);
    if (ced.length < 6) {
        evaluadorEncontrado.value = false;
        return;
    }
    if (ced === ultimaCedulaBuscada && evaluadorEncontrado.value) return;
    buscandoEvaluador.value = true;
    try {
        const res = await window.axios.get(`/evaluacion-jurado/${props.token}/buscar-evaluador/${encodeURIComponent(ced)}`);
        if (res.data?.encontrado && res.data.evaluador) {
            const ev = res.data.evaluador;
            evaluadorEncontrado.value = true;
            ultimaCedulaBuscada = ced;
            if (ev.nombre_completo) {
                formCalif.value.nombre_evaluador = ev.nombre_completo;
            }
            if (ev.institucion_sugerida && !formCalif.value.institucion_evaluador) {
                formCalif.value.institucion_evaluador = ev.institucion_sugerida;
            } else if (ev.institucion_sugerida) {
                formCalif.value.institucion_evaluador = ev.institucion_sugerida;
            }
        } else {
            evaluadorEncontrado.value = false;
            ultimaCedulaBuscada = ced;
        }
    } catch {
        evaluadorEncontrado.value = false;
    } finally {
        buscandoEvaluador.value = false;
    }
};

const onCedulaEvaluadorInput = (e) => {
    const limpio = String(e?.target?.value || '').replace(/\D/g, '').slice(0, 15);
    formCalif.value.cedula_evaluador = limpio;
    if (limpio !== ultimaCedulaBuscada) {
        evaluadorEncontrado.value = false;
    }
    clearTimeout(timerBusquedaCed);
    if (limpio.length >= 7) {
        timerBusquedaCed = setTimeout(() => {
            buscarEvaluadorPorCedula(limpio);
        }, 350);
    }
};

const consignarCalificacion = () => {
    if (segundosRestantes.value <= 0) {
        alertaSistema('Este enlace de evaluación ha superado las 12 horas de vigencia y ha expirado.', 'Enlace expirado', 'danger');
        return;
    }

    if (!formCalif.value.observacion_cualitativa || formCalif.value.observacion_cualitativa.trim().length < 15) {
        alertaSistema('Por favor ingrese una valoración cualitativa de al menos 15 caracteres.', 'Observación requerida');
        return;
    }

    formCalif.value.nivel_logro_cualitativo = nivelLogroInfo.value.valor;
    loadingSubmit.value = true;
    router.post(`/evaluacion-jurado/${props.token}/calificar`, formCalif.value, {
        preserveScroll: true,
        onSuccess: async () => {
            loadingSubmit.value = false;
            guardadaEnSesion.value = true;
            try {
                sessionStorage.removeItem(claveBorradorStorage(formCalif.value.rol_evaluador));
            } catch {}

            const descargar = await confirmarAccion(
                'Evaluación guardada correctamente. ¿Deseas descargar ahora tu Planilla de Evaluación Rellena (PDF)?',
                'Evaluación Guardada',
                {
                    tipo: 'success',
                    textoConfirmar: 'Descargar Planilla PDF',
                    textoCancelar: 'Más tarde',
                }
            );
            if (descargar) {
                const a = document.createElement('a');
                a.href = urlPlanillaRellena.value;
                a.setAttribute('download', `Planilla_${props.equipo?.equ_codigo || 'PST'}_${formCalif.value.rol_evaluador}.pdf`);
                a.target = '_blank';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            }
        },
        onError: () => {
            loadingSubmit.value = false;
        }
    });
};
</script>

<style scoped>
.panel-jurado-page {
    font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
}

.logo-uptp {
    height: 36px;
    object-fit: contain;
}

.transition-all {
    transition: all 0.2s ease-in-out;
}

.timer-box {
    min-width: auto;
}

.pulse-dot {
    animation: pulse 1.5s infinite;
}

@keyframes pulse {
    0% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.3;
        transform: scale(0.85);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}

.animate-fadeIn {
    animation: fadeIn 0.22s ease-in-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
