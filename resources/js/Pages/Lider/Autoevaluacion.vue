<template>
    <div :data-theme="tema" style="min-height: 100vh; background: var(--bg-body); color: var(--text-main);">
        <SidebarLider :sidebar-open="sidebarOpen" @close="sidebarOpen = false" />
        <div class="main">
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-danger btn-sm toggle-btn px-2" @click="sidebarOpen = true">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div class="tb-title">
                        <i class="bi bi-clipboard2-check-fill me-2 text-danger d-none d-sm-inline"></i>
                        Autoevaluación Estudiantil (10%) y Planillas Oficiales
                    </div>
                </div>
                <button class="tb-btn" @click="toggleTema">
                    <i class="bi" :class="tema === 'dark' ? 'bi-sun' : 'bi-moon-stars'"></i>
                </button>
            </div>

            <div class="content p-3 p-md-4">
                <div v-if="$page.props.flash?.success" class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ $page.props.flash.success }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <div v-if="Object.keys($page.props.errors || {}).length" class="alert alert-danger">
                    <div v-for="(err, k) in $page.props.errors" :key="k">{{ err }}</div>
                </div>
                <div v-if="actaCerrada" class="alert alert-dark border-start border-4 border-danger">
                    <i class="bi bi-lock-fill text-danger me-2"></i>
                    <strong>Modo Solo Lectura:</strong> El Acta Final de tu proyecto ya fue cerrada. No se pueden modificar notas.
                </div>

                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-3 mb-4">
                            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold mb-0">Planilla Oficial de Autoevaluación — PST {{ trayecto }}</h5>
                                    <small class="text-muted">Escala oficial: Siempre = 1 | A veces = 0,50 | Nunca = 0 (Total 10 pts = 10%)</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <a :href="`/evaluaciones/planilla-pdf/${equipo.equ_id}?actor=estudiante&codigo=autoevaluacion&modo=blanco`" target="_blank" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-file-pdf me-1"></i>PDF en Blanco
                                    </a>
                                    <a :href="`/evaluaciones/planilla-pdf/${equipo.equ_id}?actor=estudiante&codigo=autoevaluacion&modo=relleno`" target="_blank" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-file-earmark-check me-1"></i>PDF Rellena
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div v-if="!proyecto" class="alert alert-warning mb-0">
                                    Tu equipo aún no tiene un proyecto comunitario postulado.
                                </div>
                                <div v-else-if="!autoevaluacionHabilitada" class="alert alert-warning border-2 border-warning rounded-3 mb-0 p-4">
                                    <div class="d-flex align-items-start gap-3">
                                        <i class="bi bi-shield-lock-fill text-warning fs-2 flex-shrink-0"></i>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1">Autoevaluación aún no habilitada</h6>
                                            <p class="mb-2 small text-dark">
                                                La autoevaluación estudiantil (10%) se habilitará automáticamente una vez que el docente apruebe la <strong>Pre-socialización</strong> y autorice la <strong>Socialización Final</strong> del equipo.
                                            </p>
                                            <div v-if="motivoBloqueoAutoevaluacion" class="small text-muted fw-semibold">
                                                <i class="bi bi-info-circle me-1"></i>{{ motivoBloqueoAutoevaluacion }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <form v-else @submit.prevent="guardar">
                                    <InstrumentoEvaluacionForm
                                        :plantilla="plantilla"
                                        :integrantes="integrantes"
                                        :respuestas-individuales-iniciales="respuestasGuardadas"
                                        :readonly="actaCerrada"
                                        @change="onInstrumentoChange"
                                    />
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Reflexión / Observación Estudiantil (opcional)</label>
                                        <textarea
                                            v-model="observaciones"
                                            class="form-control form-control-sm"
                                            rows="2"
                                            :disabled="actaCerrada"
                                            placeholder="Logros, aprendizajes o aportes relevantes..."
                                        ></textarea>
                                    </div>
                                    <div v-if="!actaCerrada" class="text-end">
                                        <button type="submit" class="btn btn-danger fw-bold px-4" :disabled="saving">
                                            <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>
                                            <i v-else class="bi bi-check2-circle me-1"></i>Guardar Autoevaluación
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Resumen consolidado al 100% y Planillas de Vinculación / Respaldo -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-3 mb-4">
                            <div class="card-header bg-dark text-white py-2 px-3 fw-bold">
                                <i class="bi bi-award me-1 text-warning"></i>Consolidado de Notas (100%)
                            </div>
                            <div class="card-body p-3">
                                <div v-if="consolidado100?.estudiantes?.length" class="d-flex flex-column gap-2">
                                    <div v-for="est in consolidado100.estudiantes" :key="est.usu_id" class="p-2 border rounded bg-light small">
                                        <div class="d-flex justify-content-between fw-bold">
                                            <span>{{ est.nombre_completo }}</span>
                                            <span :class="est.definitiva_100 >= 16 ? 'text-success' : 'text-danger'">
                                                {{ Number(est.definitiva_100 || 0).toFixed(2) }} / 20
                                            </span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.74rem;">
                                            Doc(40%): {{ est.nota_docente ?? '—' }} ·
                                            Jur(30%): {{ est.nota_jurado ?? '—' }} ·
                                            Com(20%): {{ est.nota_comunidad ?? '—' }} ·
                                            Auto(10%): {{ est.nota_autoevaluacion_10 ?? '—' }}/10
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="text-muted small">Aún no hay evaluaciones registradas.</div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-header bg-white py-2 px-3 fw-bold">
                                <i class="bi bi-printer me-1 text-danger"></i>Planillas Oficiales PDF (Respaldo)
                            </div>
                            <div class="card-body p-3 d-flex flex-column gap-2 small">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                    <span><strong>Planilla Resumen PST {{ trayecto }}</strong></span>
                                    <div class="btn-group btn-group-sm">
                                        <a :href="`/evaluaciones/planilla-pdf/${equipo.equ_id}?tipo=resumen&modo=blanco`" target="_blank" class="btn btn-outline-secondary">Blanco</a>
                                        <a :href="`/evaluaciones/planilla-pdf/${equipo.equ_id}?tipo=resumen&modo=relleno`" target="_blank" class="btn btn-outline-danger">Rellena</a>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                    <span><strong>Control de Visitas</strong></span>
                                    <div class="btn-group btn-group-sm">
                                        <a :href="`/evaluaciones/planilla-pdf/${equipo.equ_id}?tipo=visitas&modo=blanco`" target="_blank" class="btn btn-outline-secondary">Blanco</a>
                                        <a :href="`/evaluaciones/planilla-pdf/${equipo.equ_id}?tipo=visitas&modo=relleno`" target="_blank" class="btn btn-outline-danger">Rellena</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import SidebarLider from "@/Components/SidebarLider.vue";
import InstrumentoEvaluacionForm from "@/Components/InstrumentoEvaluacionForm.vue";

const props = defineProps({
    equipo: Object,
    proyecto: Object,
    trayecto: Number,
    plantilla: Object,
    integrantes: Array,
    respuestasGuardadas: Object,
    consolidado100: Object,
    actaCerrada: Boolean,
    autoevaluacionHabilitada: { type: Boolean, default: false },
    motivoBloqueoAutoevaluacion: { type: String, default: "" },
    plantillasPdf: Array,
});

const sidebarOpen = ref(false);
const tema = ref(localStorage.getItem("lider-theme") || "light");
const toggleTema = () => {
    tema.value = tema.value === "dark" ? "light" : "dark";
    localStorage.setItem("lider-theme", tema.value);
};

const observaciones = ref("");
const payloadRespuestas = ref({});
const saving = ref(false);

const onInstrumentoChange = (data) => {
    payloadRespuestas.value = data.respuestas_individuales || {};
};

const guardar = () => {
    saving.value = true;
    router.post("/lider/autoevaluacion", {
        respuestas_individuales: payloadRespuestas.value,
        observaciones: observaciones.value,
    }, {
        onFinish: () => { saving.value = false; },
    });
};
</script>

<style scoped>
.main { margin-left: 250px; min-height: 100vh; }
.topbar { height: 65px; background: var(--bg-topbar, #fff); border-bottom: 1px solid var(--border, #dee2e6); display: flex; align-items: center; justify-content: space-between; padding: 0 1.5rem; position: sticky; top: 0; z-index: 1020; }
.tb-title { font-size: 1.05rem; font-weight: 700; }
.tb-btn { background: none; border: none; color: var(--text-muted, #6c757d); font-size: 1.2rem; cursor: pointer; }
@media (max-width: 991.98px) { .main { margin-left: 0; } }
</style>
