<template>
    <div
        :data-theme="tema"
        style="
            min-height: 100vh;
            background: var(--bg-body);
            color: var(--text-main);
        "
    >
        <div
            class="sb-overlay"
            :class="{ show: sidebarOpen }"
            @click="sidebarOpen = false"
        ></div>

        <!-- SIDEBAR LIDER UNIFICADO -->
        <SidebarLider :sidebar-open="sidebarOpen" @close="sidebarOpen = false" />

        <!-- MAIN -->
        <div class="main-lid">
            <div class="topbar-lid">
                <div class="d-flex align-items-center gap-3">
                    <button
                        class="btn btn-outline-danger btn-sm toggle-btn px-2"
                        @click="sidebarOpen = true"
                    >
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div class="topbar-title">
                        <i
                            class="bi bi-speedometer2 me-2 text-danger d-none d-sm-inline"
                        ></i
                        >Mi Dashboard
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button class="tb-btn" @click="toggleTema">
                        <i
                            class="bi"
                            :class="
                                tema === 'dark' ? 'bi-sun' : 'bi-moon-stars'
                            "
                        ></i>
                    </button>
                    <button class="tb-btn" @click="mostrarNotif = !mostrarNotif" style="position: relative" title="Notificaciones">
                        <i class="bi bi-bell"></i>
                        <span
                            v-if="notifNoLeidas > 0"
                            class="nd"
                        ></span>
                    </button>

                    <!-- Dropdown de Notificaciones -->
                    <div
                        v-if="mostrarNotif"
                        style="
                            position: absolute;
                            top: 56px;
                            right: 16px;
                            width: 330px;
                            z-index: 1050;
                            background: var(--bg-card);
                            border: 1px solid var(--border);
                            border-radius: 12px;
                            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                padding: 0.75rem 1rem;
                                border-bottom: 1px solid var(--border);
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                            "
                        >
                            <span style="font-weight: 800; font-size: 0.9rem">
                                Notificaciones
                                <span v-if="notifNoLeidas > 0" class="badge bg-danger rounded-pill ms-1">{{ notifNoLeidas }}</span>
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <button
                                    v-if="notifNoLeidas > 0"
                                    @click="marcarTodasLeidas"
                                    class="btn btn-link p-0 text-decoration-none"
                                    style="font-size: 0.75rem; color: #dc3545;"
                                >
                                    Marcar leídas
                                </button>
                                <button
                                    @click="mostrarNotif = false"
                                    style="background: none; border: none; color: var(--text-muted); cursor: pointer;"
                                >
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                        <div style="max-height: 320px; overflow-y: auto">
                            <div
                                v-if="!notificaciones?.length"
                                class="text-center py-4"
                                style="color: var(--text-muted); font-size: 0.85rem;"
                            >
                                <i class="bi bi-bell-slash d-block fs-3 mb-1"></i>
                                Sin notificaciones
                            </div>
                            <div
                                v-for="n in notificaciones"
                                :key="n.not_id"
                                class="p-2 border-bottom"
                                :class="{ 'border-start border-4 border-danger': !n.not_leida }"
                                :style="{
                                    background: n.not_leida ? 'transparent' : 'rgba(220, 53, 69, 0.08)',
                                    cursor: n.not_url || !n.not_leida ? 'pointer' : 'default',
                                    transition: 'background 0.2s'
                                }"
                                @click="marcarLeida(n)"
                                :title="n.not_url ? 'Clic para ir al módulo correspondiente' : (n.not_leida ? '' : 'Clic para marcar como leída')"
                            >
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-bell-fill text-danger mt-1 flex-shrink-0"></i>
                                    <div class="flex-grow-1" style="font-size: 0.82rem;">
                                        <div :class="{ 'fw-bold': !n.not_leida }">{{ n.not_mensaje }}</div>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                            {{ n.not_fecha_generacion ? String(n.not_fecha_generacion).slice(0, 16).replace('T', ' ') : '' }}
                                        </small>
                                    </div>
                                    <i v-if="n.not_url" class="bi bi-arrow-right-circle text-muted mt-1 flex-shrink-0" title="Ir al módulo"></i>
                                    <span v-if="!n.not_leida" class="badge bg-danger rounded-circle p-1" style="width: 8px; height: 8px;" title="No leída"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content-lid">
                <BannerComunidadPendiente />

                <!-- BANNER CAMBIO DE CONTRASEÑA OBLIGATORIO -->
                <div v-if="debeCambiarPassword" class="alert alert-warning alert-dismissible border-0 shadow-sm mb-3 d-flex align-items-center gap-3" role="alert" style="border-left: 4px solid #fd7e14 !important;">
                    <i class="bi bi-shield-lock-fill fs-4 text-warning flex-shrink-0"></i>
                    <div class="flex-grow-1">
                        <strong>Contraseña temporal activa.</strong>
                        Tu contraseña por defecto es tu número de cédula. Debes cambiarla antes de continuar.
                    </div>
                    <button class="btn btn-warning btn-sm fw-bold" @click="abrirModalPassword">
                        <i class="bi bi-key-fill me-1"></i>Cambiar ahora
                    </button>
                </div>

                <!-- MODAL CAMBIO DE CONTRASEÑA -->
                <div class="modal fade" id="mCambiarPassword" tabindex="-1" aria-labelledby="mCambiarPasswordLabel" aria-hidden="true" ref="modalPasswordEl">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content" :data-theme="tema">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold" id="mCambiarPasswordLabel">
                                    <i class="bi bi-key-fill text-warning me-2"></i>Cambiar Contraseña
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <form @submit.prevent="guardarPassword">
                                <div class="modal-body">
                                    <div v-if="page.props.flash?.success" class="alert alert-success py-2 small">
                                        <i class="bi bi-check-circle me-1"></i>{{ page.props.flash.success }}
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Contraseña actual (tu cédula)</label>
                                        <input v-model="formPass.password_actual" type="password" class="form-control" :class="{ 'is-invalid': errPass.password_actual }" placeholder="Ingresa tu contraseña actual" required />
                                        <div v-if="errPass.password_actual" class="invalid-feedback">{{ errPass.password_actual }}</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Nueva contraseña</label>
                                        <input v-model="formPass.password" type="password" class="form-control" :class="{ 'is-invalid': errPass.password }" placeholder="Mínimo 6 caracteres" required />
                                        <div v-if="errPass.password" class="invalid-feedback">{{ errPass.password }}</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Confirmar nueva contraseña</label>
                                        <input v-model="formPass.password_confirmation" type="password" class="form-control" placeholder="Repite la nueva contraseña" required />
                                    </div>
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" class="btn btn-warning btn-sm fw-bold" :disabled="formPass.processing">
                                        <span v-if="formPass.processing" class="spinner-border spinner-border-sm me-1"></span>
                                        <i v-else class="bi bi-save me-1"></i>Guardar Contraseña
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- BANNER -->
                <div class="banner-lid" v-if="equipo">
                    <div>
                        <div class="b-title">
                            <i
                                class="bi bi-star-fill me-2"
                                style="color: #ffd700"
                            ></i
                            >Eres el Líder — {{ equipo.equ_codigo }}
                        </div>
                        <div class="b-sub">{{ equipo.equ_titulo }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <a
                            v-if="socFinalAprobada"
                            href="/lider/equipo/paquete-cierre"
                            class="btn btn-success btn-sm rounded-pill px-3 fw-bold"
                            title="Descargar carpeta ZIP para Repositorio Institucional"
                        >
                            <i class="bi bi-file-earmark-zip me-1"></i>Descargar ZIP
                        </a>
                        <Link
                            href="/lider/entregables"
                            class="btn btn-light btn-sm rounded-pill px-3 fw-bold"
                            style="color: #1a1a1a"
                        >
                            <i class="bi bi-cloud-arrow-up me-1 text-danger"></i
                            >Subir Entregable
                        </Link>
                    </div>
                </div>

                <div class="row g-3">
                    <!-- IZQUIERDA -->
                    <div class="col-lg-5">
                        <!-- Progreso del equipo -->
                        <div class="sc mb-3">
                            <div class="sh">
                                <i
                                    class="bi bi-signpost-split me-2 text-danger"
                                ></i
                                >Estado del Proyecto
                            </div>
                            <div class="p-3">
                                <div
                                    class="d-flex align-items-center gap-0 overflow-x-auto pb-2"
                                >
                                    <div
                                        v-for="(paso, idx) in pasos"
                                        :key="idx"
                                        class="d-flex align-items-center"
                                        style="flex-shrink: 0"
                                    >
                                        <div
                                            class="text-center"
                                            style="min-width: 80px"
                                        >
                                            <div
                                                :style="`width:36px;height:36px;border-radius:50%;margin:0 auto 4px;
                                  display:flex;align-items:center;justify-content:center;
                                  font-size:.85rem;font-weight:800;
                                  background:${paso.completado ? '#198754' : paso.actual ? '#dc3545' : 'var(--bg-th)'};
                                  color:${paso.completado || paso.actual ? '#fff' : 'var(--text-muted)'}
                                  ;border:2px solid ${paso.completado ? '#198754' : paso.actual ? '#dc3545' : 'var(--border)'}`"
                                            >
                                                <i
                                                    v-if="paso.completado"
                                                    class="bi bi-check2"
                                                ></i>
                                                <i
                                                    v-else
                                                    :class="paso.icono"
                                                ></i>
                                            </div>
                                            <div
                                                style="
                                                    font-size: 0.7rem;
                                                    line-height: 1.2;
                                                "
                                                :style="`color:${paso.actual ? '#dc3545' : 'var(--text-muted)'};font-weight:${paso.actual ? '700' : '400'}`"
                                            >
                                                {{ paso.label }}
                                            </div>
                                        </div>
                                        <div
                                            v-if="idx < pasos.length - 1"
                                            :style="`flex:1;height:2px;min-width:20px;
                               background:${paso.completado ? '#198754' : 'var(--border)'}`"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Alerta fecha límite -->
                        <div
                            v-if="alertaFechaLimite"
                            class="alert mb-3 py-2 d-flex align-items-center gap-2"
                            style="
                                background: rgba(255, 193, 7, 0.12);
                                border: 1px solid rgba(255, 193, 7, 0.4);
                                border-radius: 10px;
                            "
                        >
                            <i
                                class="bi bi-exclamation-triangle-fill"
                                style="
                                    color: #ffc107;
                                    font-size: 1.1rem;
                                    flex-shrink: 0;
                                "
                            ></i>
                            <div class="small">
                                <strong style="color: #b8860b"
                                    >Atención:</strong
                                >
                                {{ alertaFechaLimite }}
                            </div>
                        </div>
                        <!-- Info proyecto -->
                        <div class="sc">
                            <div class="sh">
                                <h6>
                                    <i
                                        class="bi bi-info-circle me-2 text-danger"
                                    ></i
                                    >Mi Proyecto
                                </h6>
                            </div>
                            <div class="p-3" v-if="equipo?.proyecto_comunidad">
                                <div class="info-row">
                                    <span class="info-label">Código</span
                                    ><strong>{{ equipo.equ_codigo }}</strong>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Comunidad</span
                                    ><span>{{
                                        equipo.proyecto_comunidad.comunidad
                                            ?.com_nombre
                                    }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Línea de Investigación</span
                                    ><span>{{
                                        equipo.proyecto_comunidad.tipo_proyecto
                                            ?.tpr_nombre
                                    }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Modalidad</span>
                                    <span>{{
                                        equipo.proyecto_comunidad.modalidad?.mpr_nombre ||
                                        equipo.proyecto_comunidad.modalidad_proyecto?.mpr_nombre ||
                                        'No especificada'
                                    }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Fecha límite</span
                                    ><strong style="color: #dc3545">{{
                                        equipo.proyecto_comunidad
                                            .pco_fecha_limite
                                    }}</strong>
                                </div>
                                <div class="info-row">
                                    <span class="info-label"
                                        >Aprobación comunidad</span
                                    >
                                    <span
                                        v-if="
                                            equipo.proyecto_comunidad
                                                .pco_fecha_aprobacion
                                        "
                                        class="bs ba"
                                        >✓ Aprobada</span
                                    >
                                    <span v-else class="bs bw">Pendiente</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label"
                                        >Carta presentación</span
                                    >
                                    <span
                                        v-if="carta?.cpr_fecha_aprobacion"
                                        class="bs ba"
                                        >✓ Generada</span
                                    >
                                    <span
                                        v-else-if="carta?.cpr_solicitada"
                                        class="bs bw"
                                        >En revisión</span
                                    >
                                    <Link
                                        v-else-if="
                                            equipo.proyecto_comunidad
                                                .pco_fecha_aprobacion
                                        "
                                        href="/lider/carta"
                                        class="bs bd"
                                        >Solicitar</Link
                                    >
                                    <span
                                        v-else
                                        class="bs"
                                        style="
                                            background: var(--bg-th);
                                            color: var(--text-muted);
                                        "
                                        >No disponible</span
                                    >
                                </div>
                            </div>
                            <div
                                v-else
                                class="p-3 text-center text-muted small py-4"
                            >
                                Sin proyecto asignado
                            </div>
                        </div>

                        <!-- Mi equipo -->
                        <div class="sc">
                            <div class="sh">
                                <h6>
                                    <i class="bi bi-people me-2 text-danger"></i
                                    >Mi Equipo
                                </h6>
                            </div>
                            <div class="p-3">
                                <div
                                    v-if="!equipo?.integrantes?.length"
                                    class="text-center text-muted small py-3"
                                >
                                    Sin integrantes
                                </div>
                                <div v-else class="d-flex flex-wrap">
                                    <span
                                        v-for="int in equipo.integrantes"
                                        :key="int.ein_id"
                                        class="member-chip"
                                    >
                                        <div
                                            class="mdot"
                                            :style="{
                                                background: int.ein_es_lider
                                                    ? '#dc3545'
                                                    : '#495057',
                                            }"
                                        >
                                            {{
                                                int.usuario
                                                    ?.usu_primer_nombre?.[0]
                                            }}{{
                                                int.usuario
                                                    ?.usu_primer_apellido?.[0]
                                            }}
                                        </div>
                                        {{ int.usuario?.usu_primer_nombre }}
                                        {{ int.usuario?.usu_primer_apellido }}
                                        <i
                                            v-if="int.ein_es_lider"
                                            class="bi bi-star-fill ms-1"
                                            style="
                                                color: #ffd700;
                                                font-size: 0.6rem;
                                            "
                                        ></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DERECHA -->
                    <div class="col-lg-7">
                        <!-- Progreso -->
                        <div class="sc">
                            <div class="sh">
                                <h6>
                                    <i
                                        class="bi bi-list-check me-2 text-danger"
                                    ></i
                                    >Mis Puntos de Control
                                </h6>
                                <span class="bs bp"
                                    >{{
                                        puntosControl.filter(
                                            (p) => p.seguimiento?.seq_cumplido,
                                        ).length
                                    }}/{{
                                        puntosControl.length
                                    }}
                                    cumplidos</span
                                >
                            </div>
                            <div
                                v-if="!equipo?.proyecto_comunidad || !carta?.cpr_fecha_aprobacion"
                                class="p-4 text-center text-muted small"
                            >
                                <i class="bi bi-lock-fill text-warning fs-4 d-block mb-2"></i>
                                <strong>Puntos de Control bloqueados.</strong>
                                <div class="mt-1">Debes vincular tu proyecto comunitario y contar con la <strong>Carta de Presentación aprobada</strong> para acceder a los puntos de control.</div>
                            </div>
                            <div
                                v-else-if="puntosControl.length === 0"
                                class="p-3 text-center text-muted small py-4"
                            >
                                Sin puntos de control
                            </div>
                            <div
                                v-else
                                v-for="(punto, idx) in puntosControl"
                                :key="punto.puc_id"
                                class="step-row"
                            >
                                <div class="step-num" :class="estadoNum(punto)">
                                    <i
                                        v-if="estadoNum(punto) === 'sn-done'"
                                        class="bi bi-check-lg"
                                    ></i>
                                    <span v-else>{{ idx + 1 }}</span>
                                </div>
                                <div class="step-info flex-grow-1">
                                    <div class="s-name">
                                        {{ punto.puc_nombre }}
                                    </div>
                                    <div
                                        class="s-label"
                                        :style="{ color: colorLabel(punto) }"
                                    >
                                        {{ textoLabel(punto) }}
                                    </div>
                                </div>
                                <span class="bs" :class="badgePunto(punto)">{{
                                    labelBadge(punto)
                                }}</span>
                            </div>
                        </div>

                        <!-- Entregables -->
                        <div class="sc">
                            <div class="sh">
                                <h6>
                                    <i
                                        class="bi bi-file-earmark me-2 text-danger"
                                    ></i
                                    >Mis Entregables
                                </h6>
                                <Link
                                    href="/lider/entregables"
                                    class="btn btn-sm btn-danger rounded-pill px-3 fw-bold"
                                >
                                    <i class="bi bi-plus me-1"></i>Subir
                                </Link>
                            </div>
                            <div
                                v-if="entregables.length === 0"
                                class="p-3 text-center text-muted small py-4"
                            >
                                Sin entregables subidos
                            </div>
                            <div
                                v-for="ent in entregables"
                                :key="ent.entr_id"
                                class="ent-row"
                            >
                                <div class="d-flex align-items-center gap-2">
                                    <i
                                        class="bi fs-5"
                                        :class="
                                            ent.entr_aprobado
                                                ? 'bi-file-pdf text-danger'
                                                : ent.entr_aprobado === false
                                                  ? 'bi-file-x text-secondary'
                                                  : 'bi-file-earmark text-muted'
                                        "
                                    ></i>
                                    <div>
                                        <div
                                            style="
                                                font-weight: 700;
                                                font-size: 0.9rem;
                                            "
                                        >
                                            {{ ent.entr_nombre_archivo }}
                                        </div>
                                        <div
                                            style="
                                                font-size: 0.78rem;
                                                color: var(--text-muted);
                                            "
                                        >
                                            {{
                                                ent.tipo_entregable?.tet_nombre
                                            }}
                                        </div>
                                    </div>
                                </div>
                                <span
                                    class="bs"
                                    :class="
                                        ent.entr_aprobado === null
                                            ? 'bp'
                                            : ent.entr_aprobado
                                              ? 'ba'
                                              : 'bd'
                                    "
                                >
                                    {{
                                        ent.entr_aprobado === null
                                            ? "En revisión"
                                            : ent.entr_aprobado
                                              ? "Aprobado"
                                              : "Rechazado"
                                    }}
                                </span>
                            </div>
                        </div>

                        <!-- Notificaciones -->
                        <div class="sc" v-if="notificaciones.length > 0">
                            <div class="sh">
                                <h6>
                                    <i class="bi bi-bell me-2 text-danger"></i
                                    >Notificaciones
                                </h6>
                            </div>
                            <div
                                v-for="not in notificaciones.slice(0, 4)"
                                :key="not.not_id"
                                class="notif-item"
                            >
                                <div
                                    class="ni"
                                    :class="tipoNI(not.not_mensaje)"
                                >
                                    <i
                                        class="bi"
                                        :class="iconNI(not.not_mensaje)"
                                    ></i>
                                </div>
                                <div>
                                    <div class="nt">{{ not.not_mensaje }}</div>
                                    <div class="ntm">
                                        {{
                                            formatFecha(
                                                not.not_fecha_generacion,
                                            )
                                        }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Confirmación Cerrar Sesión -->
        <ModalConfirmar
            ref="modalLogout"
            titulo="Cerrar Sesión"
            mensaje="¿Estás seguro de que deseas cerrar sesión en el sistema?"
            icono="🚪"
            textoConfirmar="Sí, cerrar sesión"
            textoCancelar="Cancelar"
            colorConfirmar="#dc3545"
            @confirmar="ejecutarLogout"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { router, usePage, useForm } from "@inertiajs/vue3";
import { Link } from "@inertiajs/vue3";
import ModalConfirmar from "@/Components/ModalConfirmar.vue";
import SidebarLider from "@/Components/SidebarLider.vue";
import BannerComunidadPendiente from "@/Components/BannerComunidadPendiente.vue";

const props = defineProps({
    equipo: { type: Object, default: null },
    puntosControl: { type: Array, default: () => [] },
    entregables: { type: Array, default: () => [] },
    carta: { type: Object, default: null },
    socializaciones: { type: Array, default: () => [] },
});

const page = usePage();
const sidebarOpen = ref(false);
const tema = ref(localStorage.getItem("lid-theme") || "light");
const notificaciones = ref([]);

// --- Cambio de contraseña ---
const debeCambiarPassword = computed(() => page.props.debeCambiarPassword ?? false);
const modalPasswordEl = ref(null);
const formPass = useForm({ password_actual: "", password: "", password_confirmation: "" });
const errPass = computed(() => page.props.errors ?? {});

const abrirModalPassword = () => {
    if (modalPasswordEl.value) {
        const m = new bootstrap.Modal(modalPasswordEl.value);
        m.show();
    }
};
const guardarPassword = () => {
    formPass.post(route("lider.cambiar-password"), {
        onSuccess: () => {
            formPass.reset();
            const modalEl = modalPasswordEl.value;
            if (modalEl) bootstrap.Modal.getInstance(modalEl)?.hide();
        },
    });
};

const iniciales = computed(() => {
    const u = page.props.auth.user;
    return (
        (u?.usu_primer_nombre?.[0] || "") + (u?.usu_primer_apellido?.[0] || "")
    );
});

const toggleTema = () => {
    tema.value = tema.value === "dark" ? "light" : "dark";
    localStorage.setItem("lid-theme", tema.value);
};

const modalLogout = ref(null);
const socFinalAprobada = computed(() =>
    (props.socializaciones || []).some(
        (s) =>
            Boolean(s.soc_aprobado) &&
            (s.tipo_socializacion?.tso_orden === 2 ||
                s.soc_id_tso == 2 ||
                (Number(props.equipo?.equ_id_tra) === 1 &&
                    (s.tipo_socializacion?.tso_nombre || "").toLowerCase().includes("alfabet")))
    )
);
const logout = () => {
    modalLogout.value?.abrir();
};
const ejecutarLogout = () => {
    router.post("/logout");
};

const estadoNum = (p) => {
    if (p.seguimiento?.seq_cumplido) return "sn-done";
    if (new Date(p.puc_fecha_limite) < new Date()) return "sn-active";
    return "sn-pending";
};

const colorLabel = (p) => {
    if (p.seguimiento?.seq_cumplido) return "#198754";
    if (new Date(p.puc_fecha_limite) < new Date()) return "#dc3545";
    return "var(--text-muted)";
};

const textoLabel = (p) => {
    if (p.seguimiento?.seq_cumplido) return "✓ Cumplido";
    const vencido = new Date(p.puc_fecha_limite) < new Date();
    return (
        (p.puc_fecha_reprogramada || p.puc_fecha_limite) +
        (vencido ? " — Pendiente" : "")
    );
};

const badgePunto = (p) => {
    if (p.seguimiento?.seq_cumplido) return "ba";
    if (new Date(p.puc_fecha_limite) < new Date()) return "bw";
    return "bp";
};

const labelBadge = (p) => {
    if (p.seguimiento?.seq_cumplido) return "Cumplido";
    if (new Date(p.puc_fecha_limite) < new Date()) return "Pendiente";
    return "Próximo";
};

const tipoNI = (msg) => {
    if (msg?.includes("vencido")) return "d";
    if (msg?.includes("vence")) return "w";
    return "i";
};

const iconNI = (msg) => {
    if (msg?.includes("vencido")) return "bi-exclamation-triangle";
    if (msg?.includes("vence")) return "bi-clock";
    return "bi-info-circle";
};

const formatFecha = (f) => {
    const d = new Date(f),
        diff = Math.floor((new Date() - d) / 1000);
    if (diff < 60) return "Hace un momento";
    if (diff < 3600) return `Hace ${Math.floor(diff / 60)} min`;
    if (diff < 86400) return `Hace ${Math.floor(diff / 3600)} h`;
    return d.toLocaleDateString("es-VE");
};

const mostrarNotif = ref(false);
const notifNoLeidas = ref(page.props.notificacionesNoLeidas || 0);

const cargarNotificaciones = async () => {
    try {
        const res = await window.axios.get("/notificaciones/lista");
        notificaciones.value = res.data;
        notifNoLeidas.value = (res.data || []).filter((n) => !n.not_leida).length;
    } catch (e) {}
};

const marcarTodasLeidas = async () => {
    try {
        await window.axios.post("/notificaciones/leer-todas");
        notificaciones.value.forEach((n) => (n.not_leida = true));
        notifNoLeidas.value = 0;
    } catch (e) {}
};

const marcarLeida = async (n) => {
    if (!n.not_leida) {
        try {
            await window.axios.post(`/notificaciones/${n.not_id}/leer`);
            n.not_leida = true;
            notifNoLeidas.value = Math.max(0, notifNoLeidas.value - 1);
        } catch (e) {}
    }
    if (n.not_url) {
        router.visit(n.not_url);
    }
};

onMounted(() => {
    cargarNotificaciones();
});
const pasos = computed(() => {
    const e = props.equipo;
    const c = props.carta;
    const pcs = props.puntosControl ?? [];
    const ents = props.entregables ?? [];
    const socs = props.socializaciones ?? [];

    const tieneEquipo = !!e;
    const tieneProyecto = !!(e?.proyecto_comunidad?.pco_comunidad_aprobada || e?.proyecto_comunidad?.pco_fecha_aprobacion);
    const tieneCartaAprobada = !!c?.cpr_fecha_aprobacion;
    const tienePuntos = pcs.length > 0;
    const tieneEntregables = ents.some((en) => en.entr_aprobado === 1);
    const tienePreSoc = socs.some(
        (s) => s.tipo_socializacion?.tso_orden === 1 && s.soc_apto,
    );
    const tieneSocFinal = socs.some(
        (s) => s.tipo_socializacion?.tso_orden === 2 && s.soc_aprobado,
    );
    const tieneResultado = !!e?.resultado_proyecto;

    const lista = [
        {
            label: "Equipo Formado",
            icono: "bi-people",
            completado: tieneEquipo,
            actual: tieneEquipo && !tieneProyecto,
        },
        {
            label: "Proyecto Asignado",
            icono: "bi-folder",
            completado: tieneProyecto,
            actual: tieneProyecto && !tieneCartaAprobada,
        },
        {
            label: "Carta Aprobada",
            icono: "bi-file-earmark-check",
            completado: tieneCartaAprobada,
            actual: tieneCartaAprobada && !tienePuntos,
        },
        {
            label: "Pts. Control",
            icono: "bi-check2-square",
            completado: tienePuntos,
            actual: tienePuntos && !tieneEntregables,
        },
        {
            label: "Entregables",
            icono: "bi-file-earmark-arrow-up",
            completado: tieneEntregables,
            actual: tieneEntregables && !tienePreSoc,
        },
        {
            label: "Pre-Soc.",
            icono: "bi-mic",
            completado: tienePreSoc,
            actual: tienePreSoc && !tieneSocFinal,
        },
        {
            label: "Soc. Final",
            icono: "bi-trophy",
            completado: tieneSocFinal,
            actual: tieneSocFinal && !tieneResultado,
        },
        {
            label: "Resultado",
            icono: "bi-award",
            completado: tieneResultado,
            actual: tieneResultado,
        },
    ];
    // Solo uno puede ser "actual"
    let encontrado = false;
    return lista.map((p) => {
        if (!encontrado && p.actual) {
            encontrado = true;
            return p;
        }
        if (encontrado) return { ...p, actual: false };
        return p;
    });
});
const alertaFechaLimite = computed(() => {
    const fecha = props.equipo?.proyecto_comunidad?.pco_fecha_limite;
    if (!fecha) return null;
    const hoy = new Date();
    const limite = new Date(fecha);
    const diffDias = Math.ceil((limite - hoy) / (1000 * 60 * 60 * 24));
    if (diffDias < 0)
        return `La fecha límite del proyecto venció hace ${Math.abs(diffDias)} día(s).`;
    if (diffDias <= 7)
        return `La fecha límite del proyecto es en ${diffDias} día(s) — ${fecha}.`;
    return null;
});

</script>
<style>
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
    --notif-border: #e9ecef;
    --border-side: rgba(220, 53, 69, 0.25);
    --row-border: #dee2e6;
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
    --notif-border: #2d3139;
    --border-side: rgba(220, 53, 69, 0.5);
    --row-border: #2d3139;
}
.sb-lid {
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
.sb-avatar {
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
.sb-link {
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
.sb-link:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
}
.sb-link.active {
    background: rgba(220, 53, 69, 0.18);
    color: #fff;
    border-left-color: #dc3545;
    font-weight: 700;
}
.sb-link i {
    font-size: 1rem;
    width: 20px;
    text-align: center;
}
.main-lid {
    transition: margin-left 0.3s;
}
.topbar-lid {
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
.topbar-title {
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
    position: relative;
    transition: color 0.2s;
}
.tb-btn:hover {
    color: #dc3545;
}
.nd {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 8px;
    height: 8px;
    background: #dc3545;
    border-radius: 50%;
    border: 2px solid var(--bg-topbar);
}
.content-lid {
    padding: 1.4rem 1.25rem;
}
.banner-lid {
    background: linear-gradient(135deg, #1e2227, #090a0c);
    border-radius: 13px;
    padding: 1.3rem 1.5rem;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    border: 1px solid var(--border-side);
    margin-bottom: 1.2rem;
}
.banner-lid .b-title {
    font-weight: 800;
    font-size: 1.05rem;
}
.banner-lid .b-sub {
    opacity: 0.85;
    font-size: 0.85rem;
    margin-top: 3px;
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
.sh {
    padding: 1rem 1.3rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}
.sh h6 {
    margin: 0;
    font-weight: 800;
    color: var(--text-main);
    font-size: 0.97rem;
}
.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.7rem 0;
    border-bottom: 1px solid var(--row-border);
    font-size: 0.9rem;
    flex-wrap: wrap;
    gap: 6px;
    transition: border-color 0.3s;
}
.info-row:last-child {
    border-bottom: none;
}
.info-label {
    color: var(--text-muted);
    font-weight: 700;
    font-size: 0.85rem;
}
.step-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0.75rem 1.3rem;
    border-bottom: 1px solid var(--border);
}
.step-row:last-child {
    border-bottom: none;
}
.step-num {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.85rem;
    flex-shrink: 0;
}
.sn-done {
    background: #dc3545;
    color: #fff;
}
.sn-active {
    background: var(--bg-card);
    border: 2px solid #dc3545;
    color: #dc3545;
}
.sn-pending {
    background: var(--bg-th);
    color: var(--text-muted);
    border: 2px solid var(--border);
}
.step-info .s-name {
    font-weight: 700;
    color: var(--text-main);
    font-size: 0.9rem;
}
.step-info .s-label {
    font-size: 0.78rem;
    margin-top: 1px;
}
.ent-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 1.3rem;
    border-bottom: 1px solid var(--border);
    flex-wrap: wrap;
    gap: 8px;
}
.ent-row:last-child {
    border-bottom: none;
}
.bs {
    padding: 4px 11px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
}
.ba {
    background: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
}
.bp {
    background: #cff4fc;
    color: #055160;
    border: 1px solid #b6effb;
}
.bw {
    background: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
}
.bd {
    background: #f8d7da;
    color: #842029;
    border: 1px solid #f5c2c7;
}
[data-theme="dark"] .ba {
    background: rgba(25, 135, 84, 0.25);
    color: #a3cfbb;
    border-color: rgba(25, 135, 84, 0.4);
}
[data-theme="dark"] .bp {
    background: rgba(13, 110, 253, 0.25);
    color: #9ec5fe;
    border-color: rgba(13, 110, 253, 0.4);
}
[data-theme="dark"] .bw {
    background: rgba(255, 193, 7, 0.25);
    color: #ffe69c;
    border-color: rgba(255, 193, 7, 0.4);
}
[data-theme="dark"] .bd {
    background: rgba(220, 53, 69, 0.25);
    color: #f8d7da;
    border-color: rgba(220, 53, 69, 0.4);
}
.member-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 20px;
    background: var(--bg-th);
    border: 1px solid var(--border);
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-main);
    margin: 2px;
}
.mdot {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    font-weight: 800;
    color: #fff;
}
.notif-item {
    display: flex;
    gap: 10px;
    padding: 0.8rem 1.3rem;
    border-bottom: 1px solid var(--notif-border);
    align-items: flex-start;
}
.notif-item:last-child {
    border-bottom: none;
}
.ni {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
}
.ni.w {
    background: #fff3cd;
    color: #664d03;
}
.ni.d {
    background: #f8d7da;
    color: #842029;
}
.ni.i {
    background: #cff4fc;
    color: #055160;
}
[data-theme="dark"] .ni.w {
    background: rgba(255, 193, 7, 0.2);
    color: #ffe69c;
}
[data-theme="dark"] .ni.d {
    background: rgba(220, 53, 69, 0.2);
    color: #f8d7da;
}
[data-theme="dark"] .ni.i {
    background: rgba(13, 110, 253, 0.2);
    color: #9ec5fe;
}
.nt {
    font-size: 0.86rem;
    color: var(--text-main);
    font-weight: 500;
    line-height: 1.5;
}
.ntm {
    font-size: 0.74rem;
    color: var(--text-muted);
    font-weight: 600;
    margin-top: 2px;
}
.sb-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1035;
    display: none;
}
@media (min-width: 992px) {
    .sb-lid {
        transform: translateX(0) !important;
    }
    .main-lid {
        margin-left: 250px;
    }
    .toggle-btn {
        display: none !important;
    }
}
@media (max-width: 991.98px) {
    .sb-lid {
        transform: translateX(-100%);
    }
    .main-lid {
        margin-left: 0;
    }
    .sb-lid.show {
        transform: translateX(0);
    }
    .sb-overlay.show {
        display: block !important;
    }
    .content-lid {
        padding: 1rem;
    }
    .banner-lid {
        text-align: center;
        justify-content: center;
    }
}
</style>
