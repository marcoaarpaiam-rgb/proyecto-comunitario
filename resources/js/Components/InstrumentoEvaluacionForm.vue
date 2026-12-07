<template>
    <div v-if="plantilla" class="instrumento-oficial">
        <!-- Cabecera resumen con subtotales en tiempo real -->
        <div class="alert alert-dark d-flex flex-wrap justify-content-between align-items-center gap-2 rounded-3 shadow-sm mb-4">
            <div>
                <div class="fw-bold">{{ plantilla.titulo }}</div>
                <div class="small text-white-50">{{ plantilla.subtitulo }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span v-if="plantilla.puntaje_max_grupal > 0" class="badge bg-primary fs-6 px-3 py-2">
                    Grupal: {{ subtotalGrupal.toFixed(2) }} / {{ Number(plantilla.puntaje_max_grupal).toFixed(2) }}
                </span>
                <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                    Escala planilla: {{ Number(plantilla.puntaje_max_total).toFixed(2) }} pts
                </span>
                <span v-if="!plantilla.es_autoevaluacion" class="badge fs-6 px-3 py-2" :class="nivelLogroInstrumento.badgeClass">
                    Prom. {{ promedio20Equipo.toFixed(2) }}/20 &bull; {{ nivelLogroInstrumento.valor }}
                </span>
            </div>
        </div>

        <!-- 1. SECCIONES GRUPALES (si aplican) -->
        <div v-if="plantilla.secciones_grupales?.length" class="mb-4">
            <div
                v-for="sec in plantilla.secciones_grupales"
                :key="sec.codigo"
                class="card border-0 shadow-sm rounded-3 mb-3 overflow-hidden"
            >
                <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-bold text-dark">{{ sec.titulo }}</span>
                    <span class="badge bg-secondary">
                        Subtotal {{ sec.codigo }}: {{ subtotalSeccion(sec).toFixed(2) }} / {{ Number(sec.subtotal_max).toFixed(2) }} pts
                    </span>
                </div>
                <div class="card-body p-2 p-md-3">
                    <!-- Vista Desktop: tabla -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Indicador</th>
                                    <th class="text-center" style="width: 90px;">Máx.</th>
                                    <th class="text-center" style="width: 240px;">Puntaje Asignado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in sec.items" :key="item.codigo">
                                    <td class="small">{{ item.label }}</td>
                                    <td class="text-center fw-bold text-secondary">{{ Number(item.max).toFixed(2) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <input
                                                type="range"
                                                min="0"
                                                :max="item.max"
                                                :step="item.max <= 0.5 ? 0.05 : 0.25"
                                                :disabled="readonly"
                                                :value="respGrupales[item.codigo] ?? 0"
                                                @input="setGrupal(item.codigo, $event.target.value, item.max)"
                                                class="form-range flex-grow-1"
                                            />
                                            <input
                                                type="number"
                                                min="0"
                                                :max="item.max"
                                                step="0.05"
                                                :disabled="readonly"
                                                :value="respGrupales[item.codigo] ?? 0"
                                                @input="setGrupal(item.codigo, $event.target.value, item.max)"
                                                class="form-control form-control-sm text-center fw-bold text-danger"
                                                style="width: 72px;"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Vista Móvil: tarjetas táctiles apiladas -->
                    <div class="d-md-none d-flex flex-column gap-2">
                        <div v-for="item in sec.items" :key="'mob-' + item.codigo" class="p-2 border rounded bg-white">
                            <div class="d-flex justify-content-between gap-2 mb-2">
                                <span class="small fw-semibold">{{ item.label }}</span>
                                <span class="badge bg-light text-dark border flex-shrink-0 align-self-start">Máx {{ item.max }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm px-2"
                                    :disabled="readonly"
                                    @click="setGrupal(item.codigo, 0, item.max)"
                                >0</button>
                                <button
                                    type="button"
                                    class="btn btn-outline-primary btn-sm px-2"
                                    :disabled="readonly"
                                    @click="setGrupal(item.codigo, Number(item.max) / 2, item.max)"
                                >½</button>
                                <button
                                    type="button"
                                    class="btn btn-outline-success btn-sm px-2"
                                    :disabled="readonly"
                                    @click="setGrupal(item.codigo, item.max, item.max)"
                                >Máx</button>
                                <input
                                    type="number"
                                    min="0"
                                    :max="item.max"
                                    step="0.05"
                                    :disabled="readonly"
                                    :value="respGrupales[item.codigo] ?? 0"
                                    @input="setGrupal(item.codigo, $event.target.value, item.max)"
                                    class="form-control form-control-sm text-center fw-bold text-danger ms-auto"
                                    style="max-width: 85px;"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. SECCIÓN INDIVIDUAL (Pertinencia del Estudiante o Autoevaluación) -->
        <div v-if="plantilla.seccion_individual" class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
            <div class="card-header bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <div class="fw-bold">{{ plantilla.seccion_individual.titulo }}</div>
                    <div v-if="plantilla.seccion_individual.nota_actor" class="small text-warning">
                        {{ plantilla.seccion_individual.nota_actor }}
                    </div>
                </div>
                <span class="badge bg-danger">
                    Máx. Individual: {{ Number(plantilla.seccion_individual.subtotal_max).toFixed(2) }} pts
                </span>
            </div>

            <div class="card-body p-2 p-md-3">
                <!-- Caso A: AUTOEVALUACIÓN (10 ítems: Siempre=1, A veces=0.50, Nunca=0) -->
                <div v-if="plantilla.es_autoevaluacion">
                    <div v-if="integrantesFiltrados.length > 1" class="mb-3">
                        <label class="form-label small fw-bold">Estudiante evaluado</label>
                        <select v-model="estudianteAutoActivo" class="form-select form-select-sm" style="max-width: 360px;">
                            <option v-for="est in integrantesFiltrados" :key="est.usu_id" :value="String(est.usu_id)">
                                {{ est.nombre_completo }} (C.I. {{ est.cedula }})
                            </option>
                        </select>
                    </div>

                    <div v-if="estudianteAutoActivo" class="d-flex flex-column gap-2">
                        <div
                            v-for="item in plantilla.seccion_individual.items"
                            :key="item.codigo"
                            class="p-3 border rounded-3 bg-light"
                        >
                            <div class="fw-semibold small mb-2">{{ item.label }}</div>
                            <div class="btn-group w-100" role="group">
                                <button
                                    v-for="op in (plantilla.escala_autoevaluacion || escalaDefault)"
                                    :key="op.label"
                                    type="button"
                                    class="btn btn-sm fw-bold"
                                    :disabled="readonly"
                                    :class="getValorInd(estudianteAutoActivo, item.codigo) === op.valor ? 'btn-danger text-white' : 'btn-outline-secondary bg-white'"
                                    @click="setIndItem(estudianteAutoActivo, item.codigo, op.valor, item.max)"
                                >
                                    {{ op.label }} ({{ op.valor }})
                                </button>
                            </div>
                        </div>

                        <div class="alert alert-info d-flex justify-content-between align-items-center fw-bold mt-2 mb-0">
                            <span>TOTAL AUTOEVALUACIÓN:</span>
                            <span class="fs-5 text-danger">
                                {{ subtotalIndEstudiante(estudianteAutoActivo).toFixed(2) }} / 10.00 pts
                                <small class="text-muted ms-1">(Escala 20: {{ (subtotalIndEstudiante(estudianteAutoActivo) * 2).toFixed(2) }})</small>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Caso B: MATRIZ INDIVIDUAL POR ESTUDIANTE (Comunidad, Jurado/Institución, Docente) -->
                <div v-else>
                    <!-- Vista Desktop: Matriz Tabla -->
                    <div class="table-responsive d-none d-lg-block">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-dark small">
                                <tr>
                                    <th style="min-width: 260px;">Indicador Individual</th>
                                    <th class="text-center" style="width: 70px;">Máx.</th>
                                    <th
                                        v-for="est in integrantesFiltrados"
                                        :key="'th-' + est.usu_id"
                                        class="text-center"
                                        style="min-width: 110px;"
                                    >
                                        <div>{{ est.nombre_completo }}</div>
                                        <small class="text-white-50 font-monospace">V-{{ est.cedula }}</small>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in plantilla.seccion_individual.items" :key="'mat-' + item.codigo">
                                    <td class="small">{{ item.label }}</td>
                                    <td class="text-center fw-bold">{{ Number(item.max).toFixed(2) }}</td>
                                    <td v-for="est in integrantesFiltrados" :key="item.codigo + '-' + est.usu_id" class="text-center">
                                        <input
                                            type="number"
                                            min="0"
                                            :max="item.max"
                                            step="0.25"
                                            :disabled="readonly"
                                            :value="getValorInd(est.usu_id, item.codigo)"
                                            @input="setIndItem(est.usu_id, item.codigo, $event.target.value, item.max)"
                                            class="form-control form-control-sm text-center fw-bold"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="table-light fw-bold small">
                                <tr>
                                    <td>SUB-TOTAL INDIVIDUAL ({{ plantilla.seccion_individual.codigo }})</td>
                                    <td class="text-center">{{ Number(plantilla.seccion_individual.subtotal_max).toFixed(2) }}</td>
                                    <td v-for="est in integrantesFiltrados" :key="'sub-' + est.usu_id" class="text-center text-primary">
                                        {{ subtotalIndEstudiante(est.usu_id).toFixed(2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td>TOTAL PLANILLA (Grupal + Individual)</td>
                                    <td class="text-center">{{ Number(plantilla.puntaje_max_total).toFixed(2) }}</td>
                                    <td v-for="est in integrantesFiltrados" :key="'tot-' + est.usu_id" class="text-center text-danger fs-6">
                                        {{ totalEstudiantePlanilla(est.usu_id).toFixed(2) }}
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            Escala 20: {{ nota20Estudiante(est.usu_id).toFixed(2) }}
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Vista Móvil / Tablet: Tarjetas por Estudiante -->
                    <div class="d-lg-none d-flex flex-column gap-3">
                        <div v-for="est in integrantesFiltrados" :key="'card-' + est.usu_id" class="card border shadow-sm">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <strong class="d-block">{{ est.nombre_completo }}</strong>
                                    <small class="text-muted font-monospace">C.I. {{ est.cedula }}</small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-danger">Total: {{ totalEstudiantePlanilla(est.usu_id).toFixed(2) }} / {{ plantilla.puntaje_max_total }}</span>
                                    <div class="small text-muted">Esc. 20: <strong>{{ nota20Estudiante(est.usu_id).toFixed(2) }}</strong></div>
                                </div>
                            </div>
                            <div class="card-body p-2 d-flex flex-column gap-2">
                                <div v-for="item in plantilla.seccion_individual.items" :key="'m-' + est.usu_id + '-' + item.codigo" class="d-flex justify-content-between align-items-center gap-2 border-bottom pb-1">
                                    <span class="small flex-grow-1">{{ item.label }} <em class="text-muted">(Máx {{ item.max }})</em></span>
                                    <input
                                        type="number"
                                        min="0"
                                        :max="item.max"
                                        step="0.25"
                                        :disabled="readonly"
                                        :value="getValorInd(est.usu_id, item.codigo)"
                                        @input="setIndItem(est.usu_id, item.codigo, $event.target.value, item.max)"
                                        class="form-control form-control-sm text-center fw-bold"
                                        style="width: 74px;"
                                    />
                                </div>
                                <div class="mt-1">
                                    <input
                                        type="text"
                                        :disabled="readonly"
                                        :value="getObsInd(est.usu_id)"
                                        @input="setObsInd(est.usu_id, $event.target.value)"
                                        class="form-control form-control-sm"
                                        placeholder="Observación individual (opcional)..."
                                    />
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
import { ref, computed, watch } from "vue";
import { calcularNivelLogro } from "@/utils/nivelLogro";

const props = defineProps({
    plantilla: { type: Object, default: null },
    integrantes: { type: Array, default: () => [] },
    respuestasGrupalesIniciales: { type: Object, default: () => ({}) },
    respuestasIndividualesIniciales: { type: Object, default: () => ({}) },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(["change"]);

const escalaDefault = [
    { label: "Siempre", valor: 1 },
    { label: "A veces", valor: 0.5 },
    { label: "Nunca", valor: 0 },
];

const respGrupales = ref({});
const respIndividuales = ref({});
const estudianteAutoActivo = ref("");

const integrantesFiltrados = computed(() =>
    (props.integrantes || []).map((i) => ({
        usu_id: i.usu_id ?? i.id_estudiante ?? i.ein_id_usu,
        cedula: i.cedula ?? i.usu_cedula ?? "",
        nombre_completo: i.nombre_completo || `${i.primer_nombre || i.usu_primer_nombre || ""} ${i.primer_apellido || i.usu_primer_apellido || ""}`.trim(),
    })),
);

const inicializar = () => {
    if (!props.plantilla) return;
    const g = {};
    (props.plantilla.secciones_grupales || []).forEach((sec) => {
        (sec.items || []).forEach((it) => {
            const prev = props.respuestasGrupalesIniciales?.[it.codigo];
            g[it.codigo] = prev !== undefined ? Number(prev) : Number(it.max);
        });
    });
    respGrupales.value = g;

    const ind = {};
    integrantesFiltrados.value.forEach((est) => {
        const uid = String(est.usu_id);
        const prevEst = props.respuestasIndividualesIniciales?.[uid];
        const itemsObj = {};
        (props.plantilla.seccion_individual?.items || []).forEach((it) => {
            const prevVal = prevEst?.items?.[it.codigo] ?? prevEst?.[it.codigo];
            itemsObj[it.codigo] = prevVal !== undefined ? Number(prevVal) : (props.plantilla.es_autoevaluacion ? 1 : Number(it.max));
        });
        ind[uid] = {
            items: itemsObj,
            observacion: prevEst?.observacion || "",
        };
    });
    respIndividuales.value = ind;
    if (integrantesFiltrados.value.length > 0 && !estudianteAutoActivo.value) {
        estudianteAutoActivo.value = String(integrantesFiltrados.value[0].usu_id);
    }
    emitirCambio();
};

const subtotalSeccion = (sec) => {
    const sum = (sec.items || []).reduce((acc, it) => acc + (Number(respGrupales.value[it.codigo]) || 0), 0);
    return Math.min(Number(sec.subtotal_max || sum), Math.round(sum * 100) / 100);
};

const subtotalGrupal = computed(() => {
    if (!props.plantilla) return 0;
    const sum = (props.plantilla.secciones_grupales || []).reduce((acc, sec) => acc + subtotalSeccion(sec), 0);
    const maxG = Number(props.plantilla.puntaje_max_grupal || sum);
    return Math.min(maxG, Math.round(sum * 100) / 100);
});

const getValorInd = (uid, codItem) => {
    return Number(respIndividuales.value[String(uid)]?.items?.[codItem] ?? 0);
};

const getObsInd = (uid) => {
    return respIndividuales.value[String(uid)]?.observacion ?? "";
};

const subtotalIndEstudiante = (uid) => {
    const items = respIndividuales.value[String(uid)]?.items || {};
    const sum = Object.values(items).reduce((acc, v) => acc + (Number(v) || 0), 0);
    const maxI = Number(props.plantilla?.seccion_individual?.subtotal_max || sum);
    return Math.min(maxI, Math.round(sum * 100) / 100);
};

const totalEstudiantePlanilla = (uid) => {
    if (!props.plantilla?.seccion_individual?.items?.length) {
        return subtotalGrupal.value;
    }
    return Math.round((subtotalGrupal.value + subtotalIndEstudiante(uid)) * 100) / 100;
};

const nota20Estudiante = (uid) => {
    const maxTot = Number(props.plantilla?.puntaje_max_total || 20);
    if (maxTot <= 0) return 0;
    return Math.min(20, Math.round(((totalEstudiantePlanilla(uid) / maxTot) * 20) * 100) / 100);
};

const promedio20Equipo = computed(() => {
    if (!integrantesFiltrados.value.length) {
        const maxG = Number(props.plantilla?.puntaje_max_grupal || props.plantilla?.puntaje_max_total || 20);
        return maxG > 0 ? Math.min(20, Math.round(((subtotalGrupal.value / maxG) * 20) * 100) / 100) : 0;
    }
    const notas = integrantesFiltrados.value.map((est) => nota20Estudiante(est.usu_id));
    const sum = notas.reduce((a, b) => a + b, 0);
    return Math.round((sum / notas.length) * 100) / 100;
});

const nivelLogroInstrumento = computed(() => calcularNivelLogro(promedio20Equipo.value));

const emitirCambio = () => {
    const calif20 = {};
    const obsInd = {};
    const indivPayload = {};
    integrantesFiltrados.value.forEach((est) => {
        const uid = String(est.usu_id);
        calif20[uid] = Math.max(1, nota20Estudiante(uid));
        obsInd[uid] = getObsInd(uid);
        indivPayload[uid] = {
            items: { ...(respIndividuales.value[uid]?.items || {}) },
            observacion: obsInd[uid],
        };
    });

    emit("change", {
        respuestas_grupales: { ...respGrupales.value },
        respuestas_individuales: indivPayload,
        subtotal_grupal: subtotalGrupal.value,
        promedio_20: promedio20Equipo.value,
        nivel_logro_calculado: nivelLogroInstrumento.value.valor,
        calificaciones_20: calif20,
        observaciones_individuales: obsInd,
    });
};

const setGrupal = (cod, val, max) => {
    const n = Math.min(Number(max), Math.max(0, Number(val) || 0));
    respGrupales.value[cod] = Math.round(n * 100) / 100;
    emitirCambio();
};

const setIndItem = (uid, cod, val, max) => {
    const k = String(uid);
    if (!respIndividuales.value[k]) {
        respIndividuales.value[k] = { items: {}, observacion: "" };
    }
    const n = Math.min(Number(max), Math.max(0, Number(val) || 0));
    respIndividuales.value[k].items[cod] = Math.round(n * 100) / 100;
    emitirCambio();
};

const setObsInd = (uid, val) => {
    const k = String(uid);
    if (!respIndividuales.value[k]) {
        respIndividuales.value[k] = { items: {}, observacion: "" };
    }
    respIndividuales.value[k].observacion = val;
    emitirCambio();
};

watch(() => props.plantilla?.codigo, () => inicializar(), { immediate: true });
watch(() => props.respuestasGrupalesIniciales, () => inicializar(), { deep: true });
watch(() => props.respuestasIndividualesIniciales, () => inicializar(), { deep: true });
watch(() => props.integrantes, () => inicializar(), { deep: true });
</script>
