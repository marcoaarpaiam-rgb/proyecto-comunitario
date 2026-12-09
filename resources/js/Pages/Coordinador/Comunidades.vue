<template>
    <div
        :data-theme="tema"
        style="
            min-height: 100vh;
            background: var(--bg-body);
            color: var(--text-main);
        "
    >
                <SidebarCoordinador
            :sidebar-open="sidebarOpen"
            @close="sidebarOpen = false"
        />

<div class="main">
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button
                        class="btn btn-outline-danger btn-sm toggle-btn px-2"
                        @click="sidebarOpen = true"
                    >
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div class="tb-title">
                        <i
                            class="bi bi-building me-2 text-danger d-none d-sm-inline"
                        ></i
                        >Comunidades
                    </div>
                </div>
                <button class="tb-btn" @click="toggleTema">
                    <i
                        class="bi"
                        :class="tema === 'dark' ? 'bi-sun' : 'bi-moon-stars'"
                    ></i>
                </button>
            </div>

            <div class="content">
                <div
                    style="
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        margin-bottom: 1.25rem;
                        flex-wrap: wrap;
                        gap: 10px;
                    "
                >
                    <div>
                        <h4
                            style="
                                font-weight: 800;
                                font-size: 1.25rem;
                                color: var(--text-main);
                                margin: 0;
                            "
                        >
                            Comunidades
                        </h4>
                        <p
                            style="
                                color: var(--text-muted);
                                font-size: 0.85rem;
                                margin-top: 2px;
                            "
                        >
                            Catálogo permanente de comunidades (Modo Consulta)
                        </p>
                    </div>
                </div>

                <div
                    v-if="$page.props.flash?.error || Object.keys($page.props.errors || {}).length"
                    class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3"
                >
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <span v-if="$page.props.flash?.error">{{ $page.props.flash.error }}</span>
                    <ul v-else class="mb-0 ps-3">
                        <li v-for="(err, k) in $page.props.errors" :key="k">{{ err }}</li>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

                <!-- Solicitudes Pendientes de Catálogo (Comunidades / Cargos) -->
                <div v-if="(solicitudesCatalogo || []).length > 0" class="card border-warning shadow-sm mb-3">
                    <div class="card-header bg-warning-subtle d-flex justify-content-between align-items-center py-2">
                        <span class="fw-bold small text-dark">
                            <i class="bi bi-envelope-exclamation-fill text-warning me-1"></i>
                            Solicitudes Pendientes de Catálogo ({{ solicitudesCatalogo.length }})
                        </span>
                    </div>
                    <div class="list-group list-group-flush">
                        <div v-for="sol in solicitudesCatalogo" :key="sol.sol_id" class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
                            <div>
                                <span class="badge bg-dark me-2 text-uppercase">{{ sol.sol_tipo }}</span>
                                <strong>{{ sol.sol_nombre }}</strong>
                                <span v-if="sol.sol_ubicacion" class="text-muted"> — {{ sol.sol_ubicacion }}</span>
                                <span v-if="sol.tipo_organizacion?.tor_nombre" class="badge bg-light text-dark border ms-1">{{ sol.tipo_organizacion.tor_nombre }}</span>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    Solicitado por: {{ sol.solicitante?.usu_primer_nombre }} {{ sol.solicitante?.usu_primer_apellido }}
                                    <span v-if="sol.equipo"> (Equipo {{ sol.equipo.equ_codigo }})</span>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-success fw-bold" @click="aprobarSolicitud(sol)">
                                    <i class="bi bi-check-lg me-1"></i>Aprobar
                                </button>
                                <button class="btn btn-sm btn-outline-danger" @click="rechazarSolicitud(sol)">
                                    <i class="bi bi-x-lg me-1"></i>Rechazar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sc">
                    <div
                        style="
                            padding: 0.9rem 1rem;
                            border-bottom: 1px solid var(--border);
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 8px;
                        "
                    >
                        <div class="srch">
                            <i class="bi bi-search"></i
                            ><input
                                v-model="busqueda"
                                type="text"
                                placeholder="Buscar por nombre o ubicación..."
                            />
                        </div>
                        <span
                            style="
                                font-size: 0.82rem;
                                color: var(--text-muted);
                                font-weight: 600;
                            "
                            >{{ filtradas.length }} resultado(s)</span
                        >
                    </div>
                    <div class="table-responsive">
                        <table class="ct">
                            <thead>
                                <tr>
                                    <th class="ps-4">Nombre</th>
                                    <th>Ubicación</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                    <th>Equipos / Proyectos</th>
                                    <th class="text-end pe-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="paginadas.length === 0">
                                    <td
                                        colspan="6"
                                        class="text-center py-5"
                                        style="color: var(--text-muted)"
                                    >
                                        Sin resultados
                                    </td>
                                </tr>
                                <tr
                                    v-for="com in paginadas"
                                    :key="com.com_id"
                                    style="cursor: pointer"
                                    @click="abrirDetalleComunidad(com)"
                                >
                                    <td class="ps-4 fw-semibold">
                                        <span class="text-danger text-decoration-underline-hover">{{ com.com_nombre }}</span>
                                    </td>
                                    <td
                                        style="
                                            color: var(--text-muted);
                                            font-size: 0.88rem;
                                        "
                                    >
                                        {{ com.com_ubicacion }}
                                    </td>
                                    <td>
                                        <span
                                            v-if="com.tipo_organizacion?.tor_nombre || com.tipoOrganizacion?.tor_nombre"
                                            class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1"
                                        >
                                            {{ com.tipo_organizacion?.tor_nombre || com.tipoOrganizacion?.tor_nombre }}
                                        </span>
                                        <span v-else class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                            Sin tipo
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="bs"
                                            :class="
                                                com.com_status ? 'ba' : 'bd'
                                            "
                                            >{{
                                                com.com_status
                                                    ? "Activa"
                                                    : "Inactiva"
                                            }}</span
                                        >
                                    </td>
                                    <td>
                                        <span class="badge bg-danger">
                                            {{ com.total_equipos || (com.proyectos_comunidad?.length || 0) }} equipo(s)
                                        </span>
                                        <div
                                            v-if="(com.proyectos_comunidad || com.proyectosComunidad)?.length"
                                            class="small mt-1"
                                            style="color: var(--text-muted)"
                                        >
                                            <div
                                                v-for="p in (com.proyectos_comunidad || com.proyectosComunidad).slice(0, 2)"
                                                :key="p.pco_id"
                                            >
                                                <strong>{{ p.equipo?.equ_codigo }}</strong> — {{ p.equipo?.equ_titulo }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                            @click.stop="abrirDetalleComunidad(com)"
                                        >
                                            <i class="bi bi-eye me-1"></i>Ver Detalle
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div
                        v-if="totalPaginas > 1"
                        style="
                            padding: 0.75rem 1rem;
                            display: flex;
                            flex-wrap: wrap;
                            gap: 0.75rem;
                            justify-content: space-between;
                            align-items: center;
                            border-top: 1px solid var(--border);
                        "
                    >
                        <span
                            style="font-size: 0.82rem; color: var(--text-muted)"
                            >{{ desde + 1 }}–{{
                                Math.min(hasta, filtradas.length)
                            }}
                            de {{ filtradas.length }}</span
                        >
                        <div class="d-flex flex-wrap gap-1">
                            <button
                                class="btn btn-sm btn-outline-secondary"
                                :disabled="pagina === 1"
                                @click="pagina--"
                            >
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <button
                                v-for="p in paginasV"
                                :key="p"
                                class="btn btn-sm"
                                :class="
                                    p === pagina
                                        ? 'btn-danger'
                                        : 'btn-outline-secondary'
                                "
                                @click="pagina = p"
                            >
                                {{ p }}
                            </button>
                            <button
                                class="btn btn-sm btn-outline-secondary"
                                :disabled="pagina === totalPaginas"
                                @click="pagina++"
                            >
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="mCom" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="mh">
                        <h5>
                            {{
                                editando
                                    ? "Editar Comunidad"
                                    : "Nueva Comunidad"
                            }}
                        </h5>
                        <button
                            class="btn btn-sm text-white p-0 fs-5"
                            data-bs-dismiss="modal"
                        >
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                    <form @submit.prevent="guardar">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold"
                                    >Nombre
                                    <span class="text-danger">*</span></label
                                >
                                <input
                                    v-model="form.com_nombre"
                                    type="text"
                                    class="form-control"
                                    :class="{
                                        'is-invalid': errores.com_nombre,
                                    }"
                                    placeholder="Ej: Consejo Comunal Simón Bolívar"
                                />
                                <div
                                    v-if="errores.com_nombre"
                                    class="invalid-feedback"
                                >
                                    {{ errores.com_nombre }}
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold"
                                    >Ubicación
                                    <span class="text-danger">*</span>
                                    <small class="text-muted fw-normal ms-1">(Google Maps Autocomplete)</small>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text" style="background: var(--bg-card); color: var(--text-muted);">
                                        <i class="bi bi-geo-alt-fill text-danger"></i>
                                    </span>
                                    <input
                                        id="inputUbicacionGoogle"
                                        ref="inputUbicacionRef"
                                        v-model="form.com_ubicacion"
                                        type="text"
                                        class="form-control"
                                        :class="{
                                            'is-invalid': errores.com_ubicacion,
                                        }"
                                        placeholder="🔍 Escribe una dirección, sector o ciudad..."
                                    />
                                </div>
                                <div
                                    v-if="errores.com_ubicacion"
                                    class="invalid-feedback d-block"
                                >
                                    {{ errores.com_ubicacion }}
                                </div>
                                <div v-if="form.com_lat && form.com_lng" class="mt-2 p-2 rounded small d-flex align-items-center justify-content-between" style="background: var(--bg-th); border: 1px solid var(--border);">
                                    <span class="text-success fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i>Coordenadas: {{ Number(form.com_lat).toFixed(5) }}, {{ Number(form.com_lng).toFixed(5) }}
                                    </span>
                                    <a
                                        :href="`https://www.google.com/maps?q=${form.com_lat},${form.com_lng}`"
                                        target="_blank"
                                        class="btn btn-sm btn-link text-danger p-0"
                                    >
                                        Ver en Google Maps <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0"
                                        >Tipo de Organización
                                        <span class="text-danger">*</span></label
                                    >
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-link text-danger p-0 fw-semibold text-decoration-none"
                                        @click="creandoOtroTipoOrg = !creandoOtroTipoOrg"
                                    >
                                        <i class="bi bi-plus-circle me-1"></i>Nuevo Tipo
                                    </button>
                                </div>
                                <SelectBuscable
                                    v-model="form.com_id_tor"
                                    :options="opcionesTiposOrgModal"
                                    :has-error="!!errores.com_id_tor"
                                    placeholder="Seleccionar tipo de organización..."
                                />
                                <div v-if="creandoOtroTipoOrg" class="mt-2 p-2 rounded border bg-light">
                                    <label class="small fw-bold text-danger mb-1">Nombre del nuevo Tipo de Organización:</label>
                                    <div class="input-group input-group-sm">
                                        <input
                                            v-model="nuevoTipoOrgNombre"
                                            type="text"
                                            class="form-control"
                                            placeholder="Ej: Fundación, Cooperativa, etc."
                                            @keyup.enter.prevent="guardarNuevoTipoOrg"
                                        />
                                        <button
                                            class="btn btn-danger fw-bold"
                                            type="button"
                                            :disabled="!nuevoTipoOrgNombre.trim() || guardandoTipoOrg"
                                            @click="guardarNuevoTipoOrg"
                                        >
                                            <span v-if="guardandoTipoOrg" class="spinner-border spinner-border-sm me-1"></span>
                                            <i v-else class="bi bi-check-lg me-1"></i>Crear
                                        </button>
                                        <button
                                            class="btn btn-outline-secondary"
                                            type="button"
                                            @click="creandoOtroTipoOrg = false"
                                        >
                                            Cancelar
                                        </button>
                                    </div>
                                </div>
                                <div
                                    v-if="errores.com_id_tor"
                                    class="invalid-feedback"
                                >
                                    {{ errores.com_id_tor }}
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button
                                type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="btn btn-danger fw-bold"
                                :disabled="loading"
                            >
                                <span
                                    v-if="loading"
                                    class="spinner-border spinner-border-sm me-2"
                                ></span
                                >{{ editando ? "Actualizar" : "Guardar" }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="mConf" tabindex="-1">
            <div class="modal-dialog modal-sm modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-body text-center p-4">
                        <div style="font-size: 2.5rem; margin-bottom: 0.75rem">
                            🏢
                        </div>
                        <h6 class="fw-bold" style="color: var(--text-main)">
                            ¿Desactivar Comunidad?
                        </h6>
                        <p
                            style="color: var(--text-muted); font-size: 0.9rem"
                            class="mb-0"
                        >
                            ¿Seguro que deseas desactivar
                            <strong>{{ itemAEliminar?.com_nombre }}</strong
                            >?
                        </p>
                    </div>
                    <div
                        class="modal-footer border-0 justify-content-center pb-4 gap-2"
                    >
                        <button
                            class="btn btn-secondary px-4"
                            data-bs-dismiss="modal"
                        >
                            Cancelar
                        </button>
                        <button
                            class="btn btn-danger fw-bold px-4"
                            @click="confirmarDesactivar"
                        >
                            Sí, desactivar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL DETALLE DE COMUNIDAD (EQUIPOS, SECCIONES, TRAYECTOS Y PROYECTOS ACTIVOS E HISTÓRICOS) -->
        <div class="modal fade" id="mDetalleComunidad" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <div class="mh">
                        <h5>
                            <i class="bi bi-building text-danger me-2"></i>
                            Detalle de Comunidad — {{ comunidadDetalle?.com_nombre }}
                        </h5>
                        <button class="btn btn-sm text-white p-0 fs-5" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="modal-body p-4">
                        <div v-if="comunidadDetalle" class="p-3 rounded border mb-3" style="background: var(--bg-th);">
                            <div class="row g-2 small">
                                <div class="col-md-6">
                                    <strong>Nombre:</strong> {{ comunidadDetalle.com_nombre }}
                                </div>
                                <div class="col-md-6">
                                    <strong>Tipo de Organización:</strong>
                                    <span class="badge bg-info-subtle text-info-emphasis border ms-1">
                                        {{ radarData?.comunidad?.tipo_organizacion || comunidadDetalle.tipo_organizacion?.tor_nombre || "Sin tipo" }}
                                    </span>
                                </div>
                                <div class="col-12">
                                    <strong>Ubicación:</strong> {{ comunidadDetalle.com_ubicacion || "Sin ubicación registrada" }}
                                </div>
                            </div>
                        </div>

                        <div v-if="cargandoDetalle" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-danger me-2"></div>
                            Cargando historial de equipos y proyectos...
                        </div>

                        <template v-else>
                            <h6 class="fw-bold text-success mb-2">
                                <i class="bi bi-lightning-charge-fill me-1"></i>
                                Proyectos Activos ({{ proyectosActivosDetalle.length }})
                            </h6>
                            <div v-if="proyectosActivosDetalle.length === 0" class="alert alert-light border small text-muted mb-3">
                                No hay proyectos activos vinculados actualmente a esta comunidad.
                            </div>
                            <div v-else class="table-responsive mb-4">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 0.82rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Equipo</th>
                                            <th>Sección / Trayecto</th>
                                            <th>Proyecto / Línea</th>
                                            <th>Lapso</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="p in proyectosActivosDetalle" :key="p.pco_id">
                                            <td class="fw-bold font-monospace">{{ p.equ_codigo }}</td>
                                            <td>
                                                <span class="badge bg-dark me-1">Sec. {{ p.seccion || "—" }}</span>
                                                <span class="text-muted">{{ p.trayecto || "—" }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ p.equ_titulo }}</div>
                                                <div class="text-muted small">{{ p.tipo_proyecto || "" }} · {{ p.modalidad || "" }}</div>
                                            </td>
                                            <td>{{ p.anio_lapso || "—" }}</td>
                                            <td>
                                                <Link :href="`/coordinador/equipos/${p.equ_id}/expediente`" class="btn btn-xs btn-outline-primary py-0 px-2">
                                                    Expediente
                                                </Link>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-archive-fill me-1"></i>
                                Proyectos Históricos / Culminados ({{ proyectosCulminadosDetalle.length }})
                            </h6>
                            <div v-if="proyectosCulminadosDetalle.length === 0" class="alert alert-light border small text-muted mb-0">
                                No se registran proyectos culminados anteriores en esta comunidad.
                            </div>
                            <div v-else class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 0.82rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Equipo</th>
                                            <th>Sección / Trayecto</th>
                                            <th>Proyecto</th>
                                            <th>Lapso</th>
                                            <th>Nota</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="p in proyectosCulminadosDetalle" :key="p.pco_id">
                                            <td class="fw-bold font-monospace">{{ p.equ_codigo }}</td>
                                            <td>
                                                <span class="badge bg-secondary me-1">Sec. {{ p.seccion || "—" }}</span>
                                                <span class="text-muted">{{ p.trayecto || "—" }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ p.equ_titulo }}</div>
                                                <div class="text-muted small">{{ p.tipo_proyecto || "" }} · {{ p.modalidad || "" }}</div>
                                            </td>
                                            <td>{{ p.anio_lapso || "—" }}</td>
                                            <td>
                                                <span v-if="p.calificacion" class="badge bg-success">{{ p.calificacion }} pts</span>
                                                <span v-else class="badge bg-success-subtle text-success">Culminado</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </template>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import SidebarCoordinador from "@/Components/SidebarCoordinador.vue";
import SelectBuscable from "@/Components/SelectBuscable.vue";
import { ref, computed, watch, onMounted, nextTick } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { Modal } from "bootstrap";
import { Link } from "@inertiajs/vue3";
import { alertaSistema } from "@/utils/dialogo";
const menuMaestras = ref(false);
const menuAcademico = ref(false);
const menuSistema = ref(false);
const props = defineProps({
    comunidades: Array,
    tiposOrganizacion: Array,
    solicitudesCatalogo: { type: Array, default: () => [] },
});

const aprobarSolicitud = (sol) => {
    router.post(`/coordinador/solicitudes-catalogo/${sol.sol_id}/aprobar`, {}, { preserveScroll: true });
};
const rechazarSolicitud = (sol) => {
    const obs = window.prompt(`Motivo del rechazo para "${sol.sol_nombre}" (opcional):`, "");
    if (obs === null) return;
    router.post(`/coordinador/solicitudes-catalogo/${sol.sol_id}/rechazar`, { sol_observacion_revision: obs }, { preserveScroll: true });
};
const page = usePage();
const sidebarOpen = ref(false);
const tema = ref(localStorage.getItem("coord-theme") || "light");
const toggleTema = () => {
    tema.value = tema.value === "dark" ? "light" : "dark";
    localStorage.setItem("coord-theme", tema.value);
};
const logout = () => router.post("/logout");
const iniciales = computed(() => {
    const u = page.props.auth.user;
    return (
        (u?.usu_primer_nombre?.[0] || "") + (u?.usu_primer_apellido?.[0] || "")
    );
});
const busqueda = ref("");
const pagina = ref(1);
const porPagina = 3;
const form = ref({ com_nombre: "", com_ubicacion: "", com_lat: null, com_lng: null, com_id_tor: "" });
const errores = ref({});
const loading = ref(false);
const editando = ref(null);
const itemAEliminar = ref(null);

const listaTiposOrg = ref([...(props.tiposOrganizacion || [])]);
const opcionesTiposOrgModal = computed(() => [
    { value: "", label: "Seleccionar tipo de organización..." },
    ...listaTiposOrg.value.map((tipo) => ({ value: tipo.tor_id, label: tipo.tor_nombre })),
]);
const creandoOtroTipoOrg = ref(false);
const nuevoTipoOrgNombre = ref("");
const guardandoTipoOrg = ref(false);

const guardarNuevoTipoOrg = async () => {
    const nombre = nuevoTipoOrgNombre.value.trim();
    if (!nombre) return;

    if (["otro", "otros", "otra", "otras"].includes(nombre.toLowerCase())) {
        await alertaSistema("No se permite registrar opciones genéricas como 'Otros'. Debe ingresar un nombre específico.", "Nombre no válido");
        return;
    }

    const existe = listaTiposOrg.value.some(
        (t) => (t.tor_nombre || "").trim().toLowerCase() === nombre.toLowerCase()
    );
    if (existe) {
        await alertaSistema("Ya existe un tipo de organización con este nombre.", "Registro duplicado");
        return;
    }

    guardandoTipoOrg.value = true;
    try {
        const res = await axios.post("/catalogos/crear-opcion", {
            catalogo: "tipo_organizacion",
            nombre: nombre,
        });
        if (res.data.success) {
            listaTiposOrg.value.push({ tor_id: res.data.id, tor_nombre: res.data.nombre });
            form.value.com_id_tor = res.data.id;
            creandoOtroTipoOrg.value = false;
            nuevoTipoOrgNombre.value = "";
        }
    } catch (e) {
        console.error("Error al crear tipo de organización:", e);
        await alertaSistema(e.response?.data?.message || "Error al crear tipo de organización.", "Error", "danger");
    } finally {
        guardandoTipoOrg.value = false;
    }
};
let modal = null;
let modalConf = null;
let modalDetalle = null;
const comunidadDetalle = ref(null);
const cargandoDetalle = ref(false);
const radarData = ref(null);

const proyectosActivosDetalle = computed(() => {
    if (radarData.value?.proyectos_activos) return radarData.value.proyectos_activos;
    return (comunidadDetalle.value?.proyectos_comunidad || []).map((p) => ({
        pco_id: p.pco_id,
        equ_id: p.equipo?.equ_id,
        equ_codigo: p.equipo?.equ_codigo,
        equ_titulo: p.equipo?.equ_titulo,
        seccion: p.equipo?.seccion?.sec_codigo,
        trayecto: p.equipo?.seccion?.trayecto?.tra_nombre || p.equipo?.trayecto?.tra_nombre,
        tipo_proyecto: p.tipo_proyecto?.tpr_nombre,
        modalidad: p.modalidad?.mpr_nombre,
        anio_lapso: "Actual",
    }));
});

const proyectosCulminadosDetalle = computed(() => {
    return radarData.value?.proyectos_culminados || [];
});

const abrirDetalleComunidad = async (com) => {
    comunidadDetalle.value = com;
    radarData.value = null;
    cargandoDetalle.value = true;
    const el = document.getElementById("mDetalleComunidad");
    if (el) {
        modalDetalle = modalDetalle || new Modal(el);
        modalDetalle.show();
    }
    try {
        const res = await window.axios.get(`/coordinador/comunidades/${com.com_id}/radar-proyectos`);
        radarData.value = res.data;
    } catch (e) {
        console.error("Error cargando detalle de comunidad:", e);
    } finally {
        cargandoDetalle.value = false;
    }
};
const inputUbicacionRef = ref(null);
let autocompleteInstance = null;

const cargarGoogleMaps = () => {
    const apiKey = page.props.googleMapsApiKey;
    if (!apiKey || apiKey === "TU_API_KEY_AQUI") return;
    if (window.google && window.google.maps && window.google.maps.places) {
        inicializarAutocomplete();
        return;
    }
    if (document.getElementById("google-maps-script")) return;

    const script = document.createElement("script");
    script.id = "google-maps-script";
    script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places`;
    script.async = true;
    script.defer = true;
    script.onload = () => inicializarAutocomplete();
    document.head.appendChild(script);
};

const inicializarAutocomplete = () => {
    if (!window.google || !window.google.maps || !window.google.maps.places) return;
    const input = document.getElementById("inputUbicacionGoogle");
    if (!input) return;

    // Evitar reinicializar si ya existe listener
    if (autocompleteInstance) {
        window.google.maps.event.clearInstanceListeners(autocompleteInstance);
    }

    autocompleteInstance = new window.google.maps.places.Autocomplete(input, {
        fields: ["formatted_address", "geometry", "name"],
    });

    autocompleteInstance.addListener("place_changed", () => {
        const place = autocompleteInstance.getPlace();
        if (place && place.geometry && place.geometry.location) {
            form.value.com_ubicacion = place.formatted_address || place.name || input.value;
            form.value.com_lat = place.geometry.location.lat();
            form.value.com_lng = place.geometry.location.lng();
        } else if (input.value) {
            form.value.com_ubicacion = input.value;
        }
    });
};

onMounted(() => {
    cargarGoogleMaps();
});
watch(busqueda, () => {
    pagina.value = 1;
});
const listaComunidades = computed(() => {
    if (Array.isArray(props.comunidades)) return props.comunidades;
    if (props.comunidades?.data && Array.isArray(props.comunidades.data)) return props.comunidades.data;
    return [];
});

const filtradas = computed(() => {
    const list = listaComunidades.value;
    if (!busqueda.value.trim()) return list;
    const q = busqueda.value.toLowerCase();
    return list.filter(
        (c) =>
            c.com_nombre?.toLowerCase().includes(q) ||
            c.com_ubicacion?.toLowerCase().includes(q),
    );
});
const totalPaginas = computed(() =>
    Math.ceil(filtradas.value.length / porPagina),
);
const desde = computed(() => (pagina.value - 1) * porPagina);
const hasta = computed(() => desde.value + porPagina);
const paginadas = computed(() =>
    filtradas.value.slice(desde.value, hasta.value),
);
const paginasV = computed(() => {
    const t = totalPaginas.value,
        a = pagina.value,
        p = [],
        i = Math.max(1, a - 2),
        f = Math.min(t, a + 2);
    for (let x = i; x <= f; x++) p.push(x);
    return p;
});
const abrirModal = (com = null) => {
    editando.value = com;
    form.value = {
        com_nombre: com?.com_nombre || "",
        com_ubicacion: com?.com_ubicacion || "",
        com_lat: com?.com_lat || null,
        com_lng: com?.com_lng || null,
        com_id_tor: com?.com_id_tor || "",
    };
    errores.value = {};
    modal = modal || new Modal(document.getElementById("mCom"));
    modal.show();
    nextTick(() => {
        inicializarAutocomplete();
    });
};
const guardar = () => {
    loading.value = true;
    const url = editando.value
        ? `/coordinador/comunidades/${editando.value.com_id}`
        : "/coordinador/comunidades";
    const method = editando.value ? "put" : "post";
    router[method](url, form.value, {
        onError: (e) => {
            errores.value = e;
            loading.value = false;
        },
        onSuccess: () => {
            loading.value = false;
            modal?.hide();
        },
    });
};
const desactivar = (com) => {
    itemAEliminar.value = com;
    modalConf = modalConf || new Modal(document.getElementById("mConf"));
    modalConf.show();
};
const confirmarDesactivar = () => {
    router.delete(`/coordinador/comunidades/${itemAEliminar.value.com_id}`);
    modalConf?.hide();
};
</script>
<style scoped>
:root {
    --rojo: #dc3545;
    --bg-body: #f0f2f5;
    --bg-card: #fff;
    --bg-sidebar: #1a1d23;
    --bg-topbar: #fff;
    --border: #dee2e6;
    --text-main: #1a1a1a;
    --text-muted: #6c757d;
    --bg-th: #f8f9fa;
    --bg-hover: #fff8f8;
    --border-side: rgba(220, 53, 69, 0.25);
}
[data-theme="dark"] {
    --bg-body: #111317;
    --bg-card: #1e2128;
    --bg-sidebar: #0d0e11;
    --bg-topbar: #1e2128;
    --border: #2d3139;
    --text-main: #f1f3f5;
    --text-muted: #adb5bd;
    --bg-th: #252830;
    --bg-hover: #252830;
    --border-side: rgba(220, 53, 69, 0.5);
}
.sb {
    position: fixed;
    top: 0;
    left: 0;
    width: 250px;
    height: 100vh;
    background: var(--bg-sidebar);
    display: flex;
    flex-direction: column;
    z-index: 1040;
    box-shadow: 3px 0 15px rgba(0, 0, 0, 0.15);
    border-right: 2px solid var(--border-side);
    transition: transform 0.3s;
}
.sb-brand {
    padding: 1.3rem 1.4rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    gap: 10px;
}
.sb-title {
    font-weight: 800;
    font-size: 1rem;
    color: #fff;
}
.sb-sub {
    font-size: 0.75rem;
    font-weight: 700;
    color: #ff4d5e;
}
.sb-user {
    padding: 1rem 1.4rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 10px;
}
.sb-av {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #dc3545;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-weight: 800;
    font-size: 0.85rem;
    flex-shrink: 0;
}
.sb-name {
    color: #fff;
    font-size: 0.88rem;
    font-weight: 700;
}
.sb-role {
    color: #94a3b8;
    font-size: 0.73rem;
    font-weight: 600;
    margin-top: 1px;
}
.sb-nav {
    flex: 1;
    overflow-y: auto;
    padding: 0.4rem 0;
    scrollbar-width: none;
}
.sb-nav::-webkit-scrollbar {
    display: none;
}
.sb-sec {
    padding: 0.8rem 1.4rem 0.25rem;
    color: #64748b;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: 700;
}
.sb-lnk {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0.65rem 1.4rem;
    color: #cbd5e1;
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 500;
    border-left: 3px solid transparent;
    transition: all 0.15s;
}
.sb-lnk:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
}
.sb-lnk.active {
    background: rgba(220, 53, 69, 0.18);
    color: #fff;
    border-left-color: #dc3545;
    font-weight: 700;
}
.sb-lnk i {
    font-size: 1rem;
    width: 20px;
    text-align: center;
}
.main {
    transition: margin-left 0.3s;
}
.topbar {
    background: var(--bg-topbar);
    padding: 0.85rem 1.4rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    position: sticky;
    top: 0;
    z-index: 1030;
    border-bottom: 2px solid rgba(220, 53, 69, 0.1);
    transition: background 0.3s;
}
.tb-title {
    font-weight: 800;
    color: var(--text-main);
    font-size: 1.15rem;
}
.tb-btn {
    background: none;
    border: none;
    color: var(--text-muted);
    font-size: 1.3rem;
    cursor: pointer;
    padding: 4px;
    transition: color 0.2s;
}
.tb-btn:hover {
    color: #dc3545;
}
.content {
    padding: 1.4rem 1.25rem;
}
.sc {
    background: var(--bg-card);
    border-radius: 13px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.04);
    border: 1px solid var(--border);
    overflow: hidden;
    transition:
        background 0.3s,
        border-color 0.3s;
    margin-bottom: 1.2rem;
}
.ct {
    width: 100%;
    border-collapse: collapse;
}
.ct thead th {
    padding: 0.7rem 1rem;
    background: var(--bg-th);
    color: var(--text-muted);
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--border);
}
.ct tbody td {
    padding: 0.7rem 1rem;
    border-bottom: 1px solid var(--border);
    color: var(--text-main);
    font-size: 0.9rem;
}
.ct tbody tr:hover td {
    background: var(--bg-hover);
}
.bs {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.76rem;
    font-weight: 700;
}
.ba {
    background: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
}
.bd {
    background: #f8d7da;
    color: #842029;
    border: 1px solid #f5c2c7;
}
.bp {
    background: #cff4fc;
    color: #055160;
    border: 1px solid #b6effb;
}
[data-theme="dark"] .ba {
    background: rgba(25, 135, 84, 0.25);
    color: #a3cfbb;
    border-color: rgba(25, 135, 84, 0.4);
}
[data-theme="dark"] .bd {
    background: rgba(220, 53, 69, 0.25);
    color: #f8d7da;
    border-color: rgba(220, 53, 69, 0.4);
}
[data-theme="dark"] .bp {
    background: rgba(13, 110, 253, 0.25);
    color: #9ec5fe;
    border-color: rgba(13, 110, 253, 0.4);
}
.srch {
    position: relative;
    max-width: 280px;
}
.srch input {
    padding: 0.45rem 1rem 0.45rem 2.2rem;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--bg-card);
    color: var(--text-main);
    font-size: 0.9rem;
    width: 100%;
}
.srch input:focus {
    outline: none;
    border-color: #dc3545;
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}
.srch i {
    position: absolute;
    left: 0.7rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
}
.mh {
    background: #1a1d23;
    padding: 1rem 1.3rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.mh h5 {
    color: #fff;
    font-weight: 800;
    margin: 0;
    font-size: 1rem;
}
.form-control,
.form-select {
    background: var(--bg-card) !important;
    color: var(--text-main) !important;
    border-color: var(--border) !important;
}
.form-label {
    color: var(--text-main);
}
.modal-content {
    background: var(--bg-card) !important;
    border: 1px solid var(--border) !important;
}
.modal-footer,
.modal-body {
    background: var(--bg-card);
}
.sb-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1035;
    display: none;
}
@media (min-width: 992px) {
    .sb {
        transform: translateX(0) !important;
    }
    .main {
        margin-left: 250px;
    }
    .toggle-btn {
        display: none !important;
    }
}
@media (max-width: 991.98px) {
    .sb {
        transform: translateX(-100%);
    }
    .main {
        margin-left: 0;
    }
    .sb.show {
        transform: translateX(0);
    }
    .sb-overlay.show {
        display: block !important;
    }
    .content {
        padding: 1rem;
    }
}
</style>
