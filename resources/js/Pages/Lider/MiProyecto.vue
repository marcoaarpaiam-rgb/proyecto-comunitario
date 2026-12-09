<template>
    <div
        :data-theme="tema"
        style="
            min-height: 100vh;
            background: var(--bg-body);
            color: var(--text-main);
        "
    >
        <SidebarLider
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
                        >Mi Comunidad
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
                <BannerComunidadPendiente />
                <div v-if="actaCerrada" class="alert alert-dark border-start border-4 border-danger shadow-sm mb-3">
                    <i class="bi bi-shield-lock-fill text-danger me-2"></i>
                    <strong>Modo Solo Lectura:</strong> El Acta Final del proyecto fue cerrada. No se permiten modificaciones en la comunidad ni postulación.
                </div>
                <div style="margin-bottom: 1.25rem">
                    <h4
                        style="
                            font-weight: 800;
                            font-size: 1.25rem;
                            color: var(--text-main);
                            margin: 0;
                        "
                    >
                        Mi Proyecto
                    </h4>
                    <p
                        style="
                            color: var(--text-muted);
                            font-size: 0.85rem;
                            margin-top: 2px;
                        "
                    >
                        Información del proyecto comunitario
                    </p>
                </div>

                <!-- Alertas de errores y mensajes flash -->
                <div v-if="$page.props.flash?.error || Object.keys($page.props.errors || {}).length" class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <span v-if="$page.props.flash?.error">{{ $page.props.flash.error }}</span>
                    <ul v-else class="mb-0 ps-3">
                        <li v-for="(err, k) in $page.props.errors" :key="k">{{ err }}</li>
                    </ul>
                </div>
                <div v-if="$page.props.flash?.success" class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="!equipo" class="sc">
                    <div
                        class="p-5 text-center"
                        style="color: var(--text-muted)"
                    >
                        <i class="bi bi-building fs-1 d-block mb-3"></i>No tienes un equipo activo asignado
                    </div>
                </div>

                <!-- Etapa 2: Formulario de Postulación Comunitaria (cuando pco_comunidad_aprobada = false) -->
                <div v-else-if="!comunidadAprobada">
                    <!-- Vista de estado Pendiente de Aprobación Docente -->
                    <div
                        v-if="estadoPostulacion === 'pendiente_aprobacion' && !editandoPostulacion"
                        class="sc mb-3 p-4"
                    >
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                            <div>
                                <span class="badge bg-info text-dark px-3 py-2 rounded-pill mb-2">
                                    <i class="bi bi-hourglass-split me-1"></i>
                                    Estado: Pendiente de Aprobación Docente
                                </span>
                                <h5 class="fw-bold mb-1">Postulación Comunitaria Enviada</h5>
                                <p class="small text-muted mb-0">
                                    Tu Docente de Proyecto revisará la no duplicidad y aprobará los datos para desbloquear la Carta de Presentación y Entregables.
                                </p>
                            </div>
                            <button
                                type="button"
                                class="btn btn-outline-warning btn-sm fw-bold rounded-pill px-3"
                                @click="editandoPostulacion = true"
                            >
                                <i class="bi bi-pencil me-1"></i>Editar Postulación
                            </button>
                        </div>

                        <div class="row g-3 small mt-1">
                            <div class="col-md-6">
                                <div class="p-3 rounded border">
                                    <div class="text-muted">Comunidad Beneficiada</div>
                                    <div class="fw-bold fs-6">{{ equipo.proyecto_comunidad?.comunidad?.com_nombre || '—' }}</div>
                                    <div class="text-muted">{{ equipo.proyecto_comunidad?.comunidad?.com_ubicacion || '' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded border">
                                    <div class="text-muted">Responsable de la Comunidad</div>
                                    <div class="fw-bold fs-6">{{ responsable?.rco_nombre || '—' }}</div>
                                    <div class="text-muted">
                                        CI: {{ responsable?.rco_cedula || '—' }} · Tel: {{ responsable?.rco_telefono || '—' }}
                                        <span v-if="responsable?.rco_cargo"> · {{ responsable.rco_cargo }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded border">
                                    <div class="text-muted">Modalidad y Línea de Investigación</div>
                                    <div class="fw-bold">Modalidad: {{ equipo.proyecto_comunidad?.modalidad?.mpr_nombre || '—' }}</div>
                                    <div class="text-muted">Línea: {{ equipo.proyecto_comunidad?.tipo_proyecto?.tpr_nombre || '—' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded border">
                                    <div class="text-muted">Resumen del Proyecto</div>
                                    <div>{{ equipo.proyecto_comunidad?.pco_resumen || '—' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario completo de Postulación Comunitaria -->
                    <div v-else class="sc mb-3">
                        <div class="sh d-flex justify-content-between align-items-center">
                            <h6>
                                <i class="bi bi-building-add text-danger me-2"></i>
                                Postulación de Vinculación Comunitaria (Etapa 2)
                            </h6>
                            <button
                                v-if="estadoPostulacion === 'pendiente_aprobacion'"
                                type="button"
                                class="btn btn-sm btn-outline-secondary rounded-pill"
                                @click="editandoPostulacion = false"
                            >
                                Cancelar edición
                            </button>
                        </div>
                        <form class="p-4" @submit.prevent="enviarPostulacion">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                    <label class="form-label fw-bold small text-uppercase text-muted mb-0">
                                        1. Comunidad Beneficiada <span class="text-danger">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                        @click="abrirSolicitudCatalogo('comunidad')"
                                    >
                                        <i class="bi bi-send-plus me-1"></i>¿No aparece? Solicitar creación
                                    </button>
                                </div>

                                <!-- Solicitud de creación de comunidad (pendiente aprobación docente/coordinador) -->
                                <div v-if="mostrarFormSolicitud === 'comunidad'" class="p-3 mb-3 rounded-3 border bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong class="small text-danger"><i class="bi bi-envelope-paper me-1"></i>Solicitar Nueva Comunidad al Docente / Coordinador</strong>
                                        <button type="button" class="btn-close btn-sm" @click="mostrarFormSolicitud = ''"></button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-5">
                                            <input v-model="formSolicitud.sol_nombre" type="text" class="form-control form-control-sm" placeholder="Nombre de la comunidad u organización *" />
                                        </div>
                                        <div class="col-md-4">
                                            <input v-model="formSolicitud.sol_ubicacion" type="text" class="form-control form-control-sm" placeholder="Ubicación / Dirección *" />
                                        </div>
                                        <div class="col-md-3">
                                            <SelectBuscable v-model="formSolicitud.sol_id_tor" :options="opcionesTiposOrganizacion" size="sm" placeholder="Tipo org. *" />
                                        </div>
                                    </div>
                                    <div class="mt-2 d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" @click="mostrarFormSolicitud = ''">Cancelar</button>
                                        <button type="button" class="btn btn-sm btn-danger fw-bold" :disabled="enviandoSolicitud" @click="enviarSolicitudCatalogo">
                                            <i class="bi bi-send me-1"></i>Enviar Solicitud
                                        </button>
                                    </div>
                                </div>

                                <div v-if="(solicitudesCatalogo || []).length > 0" class="mb-3">
                                    <div v-for="sol in solicitudesCatalogo.slice(0, 3)" :key="sol.sol_id" class="alert py-1 px-2 mb-1 small d-flex justify-content-between align-items-center" :class="sol.sol_estado === 'aprobada' ? 'alert-success' : (sol.sol_estado === 'rechazada' ? 'alert-danger' : 'alert-warning')">
                                        <span>
                                            <strong>Solicitud ({{ sol.sol_tipo }}):</strong> {{ sol.sol_nombre }}
                                            <span v-if="sol.sol_observacion_revision" class="text-muted"> — {{ sol.sol_observacion_revision }}</span>
                                        </span>
                                        <span class="badge" :class="sol.sol_estado === 'aprobada' ? 'bg-success' : (sol.sol_estado === 'rechazada' ? 'bg-danger' : 'bg-warning text-dark')">{{ sol.sol_estado }}</span>
                                    </div>
                                </div>

                                <div>
                                    <SelectBuscable
                                        v-model="formPost.pco_id_com"
                                        :options="opcionesComunidadesCatalogo"
                                        placeholder="Seleccionar comunidad..."
                                        search-placeholder="Buscar comunidad..."
                                    />

                                    <!-- Radar de Comunidad e Historial Comunitario -->
                                    <div v-if="formPost.pco_id_com" class="mt-3">
                                        <div class="p-3 rounded-3 border bg-light small">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="fw-bold text-dark text-uppercase">
                                                    <i class="bi bi-radar text-danger me-1"></i>
                                                    Radar Comunitario: {{ radarLider?.comunidad?.com_nombre || 'Consultando...' }}
                                                </span>
                                                <span v-if="loadingRadarLider" class="spinner-border spinner-border-sm text-danger"></span>
                                                <span v-else-if="radarLider" class="badge bg-dark">
                                                    {{ radarLider.proyectos_activos?.length || 0 }} activos &bull; {{ radarLider.proyectos_culminados?.length || 0 }} culminados
                                                </span>
                                            </div>
                                            <p class="text-muted mb-2" style="font-size: 0.74rem; line-height: 1.35;">
                                                <strong>¿Cómo funciona el Radar?</strong> Trayecto I solo muestra alerta preventiva; Trayectos II–IV permiten <strong>Nuevo</strong> si el Tipo de Proyecto es distinto al existente y exigen <strong>Continuación</strong>, <strong>Reingeniería</strong> o <strong>Reactivación</strong> cuando coincide el mismo tipo o título.
                                            </p>

                                            <!-- Alerta de Similitud / Duplicidad -->
                                            <div
                                                v-if="radarLider?.alerta_similitud?.existe"
                                                class="alert p-2 mb-2 rounded-3"
                                                :class="radarLider.alerta_similitud.es_critico ? 'alert-danger border-danger' : 'alert-warning border-warning'"
                                            >
                                                <div class="fw-bold mb-1">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                    Posible Proyecto Repetido (Similitud del {{ radarLider.alerta_similitud.porcentaje }}%)
                                                </div>
                                                <p class="mb-2">{{ radarLider.alerta_similitud.mensaje }}</p>

                                                <div class="mt-2 pt-2 border-top">
                                                    <label class="form-label fw-bold text-dark small mb-1">
                                                        <i class="bi bi-shield-fill-exclamation text-danger me-1"></i>
                                                        Justificación contra Duplicidad (Escalamiento / Nueva Fase) <span class="text-danger">*</span>
                                                    </label>
                                                    <textarea
                                                        class="form-control form-control-sm bg-white"
                                                        rows="2"
                                                        v-model="formPost.pco_justificacion_duplicidad"
                                                        placeholder="Explique el motivo (ej. Fase II, módulo complementario, nuevo alcance o usuarios distintos)..."
                                                    ></textarea>
                                                </div>
                                            </div>

                                            <!-- Acordeón / Historial de Proyectos en esta Comunidad -->
                                            <div v-if="radarLider && radarLider.total_historico > 0" class="mt-2">
                                                <div class="card border border-light-subtle shadow-sm">
                                                    <div
                                                        class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#collapseHistorialLider"
                                                        style="cursor: pointer;"
                                                    >
                                                        <span class="fw-bold text-dark small">
                                                            <i class="bi bi-clock-history text-primary me-1"></i>
                                                            Historial de Proyectos en esta Comunidad ({{ radarLider.total_historico }})
                                                        </span>
                                                        <span class="badge bg-light text-dark border">
                                                            Ver detalle <i class="bi bi-chevron-down ms-1"></i>
                                                        </span>
                                                    </div>
                                                    <div id="collapseHistorialLider" class="collapse show">
                                                        <div class="card-body p-2 bg-light">
                                                            <div class="table-responsive">
                                                                <table class="table table-sm table-hover align-middle mb-0 bg-white rounded border">
                                                                    <thead class="table-light small">
                                                                        <tr>
                                                                            <th>Código / Título</th>
                                                                            <th>Año / Lapso</th>
                                                                            <th>Trayecto</th>
                                                                            <th>Modalidad</th>
                                                                            <th class="text-center">Estatus</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody class="small">
                                                                        <tr v-for="proj in [...(radarLider.proyectos_activos || []), ...(radarLider.proyectos_culminados || [])]" :key="proj.pco_id">
                                                                            <td>
                                                                                <div class="fw-bold text-dark">{{ proj.equ_titulo }}</div>
                                                                                <div class="text-muted font-monospace" style="font-size: 0.75rem;">{{ proj.equ_codigo }}</div>
                                                                            </td>
                                                                            <td>
                                                                                <span class="badge bg-secondary">{{ proj.anio_lapso || '—' }}</span>
                                                                            </td>
                                                                            <td>{{ proj.trayecto || '—' }}</td>
                                                                            <td>
                                                                                <span class="badge bg-light text-dark border">{{ proj.modalidad || 'General' }}</span>
                                                                            </td>
                                                                            <td class="text-center">
                                                                                <span v-if="proj.es_culminado" class="badge bg-success">
                                                                                    <i class="bi bi-check-circle me-1"></i>Culminado
                                                                                </span>
                                                                                <span v-else class="badge bg-primary">
                                                                                    <i class="bi bi-gear-wide-connected me-1"></i>Activo
                                                                                </span>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div v-else-if="radarLider && !loadingRadarLider" class="text-success fw-semibold mt-1">
                                                <i class="bi bi-check-circle-fill me-1"></i> Comunidad sin otros proyectos registrados.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-3" />

                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                    <label class="form-label fw-bold small text-uppercase text-muted mb-0">
                                        2. Responsable de la Comunidad <span class="text-danger">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold"
                                        @click="abrirCargoRapido('post')"
                                    >
                                        <i class="bi bi-plus-circle me-1"></i>Nuevo Cargo Comunitario
                                    </button>
                                </div>

                                <!-- Creación directa e instantánea de nuevo cargo comunitario -->
                                <div v-if="mostrarFormCargoRapido === 'post'" class="p-3 mb-3 rounded-3 border border-danger-subtle bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong class="small text-danger"><i class="bi bi-briefcase-fill me-1"></i>Agregar Nuevo Cargo Comunitario al Catálogo</strong>
                                        <button type="button" class="btn-close btn-sm" @click="mostrarFormCargoRapido = ''"></button>
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <input
                                            v-model="nuevoCargoRapidoNombre"
                                            type="text"
                                            class="form-control"
                                            placeholder="Ej: Presidente de Junta Comunal, Director(a)..."
                                            @keydown.enter.prevent="guardarCargoRapido('post')"
                                        />
                                        <button type="button" class="btn btn-danger fw-bold" :disabled="guardandoCargoRapido" @click="guardarCargoRapido('post')">
                                            <span v-if="guardandoCargoRapido" class="spinner-border spinner-border-sm me-1"></span>
                                            Guardar y Seleccionar
                                        </button>
                                    </div>
                                    <div v-if="errorCargoRapido" class="text-danger small mt-1">{{ errorCargoRapido }}</div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">Cédula (Búsqueda auto.) *</label>
                                        <div class="input-group input-group-sm">
                                            <input
                                                v-model="formPost.rco_cedula"
                                                type="text"
                                                inputmode="numeric"
                                                pattern="[0-9]*"
                                                maxlength="15"
                                                class="form-control"
                                                placeholder="Solo números (Ej: 15123456)"
                                                @input="formPost.rco_cedula = sanitizarDigitos($event.target.value, 15)"
                                                @blur="buscarPersonaPorCedula(formPost.rco_cedula, 'post')"
                                                required
                                            />
                                            <button class="btn btn-outline-secondary" type="button" @click="buscarPersonaPorCedula(formPost.rco_cedula, 'post')" title="Buscar por cédula">
                                                <i class="bi bi-search"></i>
                                            </button>
                                        </div>
                                        <small v-if="mensajeBusquedaResp" class="text-success d-block mt-1" style="font-size: 0.72rem;">{{ mensajeBusquedaResp }}</small>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">RIF *</label>
                                        <input
                                            v-model="formPost.rco_rif"
                                            type="text"
                                            maxlength="15"
                                            class="form-control form-control-sm"
                                            placeholder="Ej: V-15123456-0"
                                            @input="formPost.rco_rif = sanitizarRif($event.target.value)"
                                            required
                                        />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">Nombre *</label>
                                        <input
                                            v-model="formPost.rco_nombre"
                                            type="text"
                                            class="form-control form-control-sm"
                                            placeholder="Nombre *"
                                            required
                                        />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">Apellido</label>
                                        <input
                                            v-model="formPost.rco_apellido"
                                            type="text"
                                            class="form-control form-control-sm"
                                            placeholder="Apellido"
                                        />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">Teléfono *</label>
                                        <input
                                            v-model="formPost.rco_telefono"
                                            type="text"
                                            inputmode="numeric"
                                            pattern="[0-9]*"
                                            maxlength="15"
                                            class="form-control form-control-sm"
                                            placeholder="Solo números (04121234567)"
                                            @input="formPost.rco_telefono = sanitizarDigitos($event.target.value, 15)"
                                            required
                                        />
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Correo Electrónico *</label>
                                        <input
                                            v-model="formPost.rco_email"
                                            type="email"
                                            class="form-control form-control-sm"
                                            placeholder="correo@ejemplo.com"
                                            required
                                        />
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold mb-1">Cargo Comunitario (Catálogo) *</label>
                                        <SelectBuscable
                                            v-model="formPost.rco_cargo"
                                            :options="opcionesCargosComunitarios"
                                            size="sm"
                                            placeholder="Seleccionar cargo..."
                                            search-placeholder="Buscar cargo..."
                                        />
                                    </div>
                                </div>
                            </div>

                            <hr class="my-3" />

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-uppercase text-muted">
                                    3. Datos del Proyecto y Modalidad <span class="text-danger">*</span>
                                </label>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Modalidad del Proyecto *</label>
                                        <SelectBuscable
                                            v-model="formPost.pco_id_mpr"
                                            :options="opcionesModalidadesProyecto"
                                            placeholder="Seleccionar modalidad..."
                                        />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Línea de Investigación (Institucional PNFI) *</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light text-danger fw-bold">
                                                <i class="bi bi-shield-check me-1"></i> Trayecto {{ trayectoNumero }}
                                            </span>
                                            <input
                                                type="text"
                                                class="form-control bg-light fw-bold text-dark"
                                                :value="lineaAutomatica"
                                                readonly
                                                disabled
                                            />
                                        </div>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                            Asignada automáticamente por PNFI: Trayecto I = Alfabetización Tecnológica; Trayectos II, III y IV = Desarrollo de Software.
                                        </small>
                                    </div>

                                    <!-- Alerta amarilla Trayecto I (Alfabetización): NO bloquea, advierte al docente -->
                                    <div v-if="alertaAmarillaNuevoTrayecto1" class="col-12">
                                        <div class="alert alert-warning border-warning mb-0 small">
                                            <div class="fw-bold mb-1">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                Atención: Esta comunidad ya registra proyectos en el historial
                                            </div>
                                            <div>{{ alertaAmarillaNuevoTrayecto1 }}</div>
                                            <div class="mt-1 text-muted">En Trayecto I (Alfabetización Tecnológica) puedes enviar la postulación; el Docente de Proyecto decidirá si aprueba.</div>
                                        </div>
                                    </div>

                                    <!-- Bloqueo estricto Trayectos II-IV modalidad Nuevo -->
                                    <div v-if="bloqueoNuevoSoftware" class="col-12">
                                        <div class="alert alert-danger mb-0 small">
                                            <i class="bi bi-shield-x me-1"></i>
                                            <strong>Bloqueado:</strong> {{ bloqueoNuevoSoftware }}
                                        </div>
                                    </div>

                                    <!-- Selector de Proyecto Previo (Continuación / Reingeniería / Reactivación) -->
                                    <div v-if="requiereProyectoPrevio" class="col-12">
                                        <label class="form-label small fw-semibold">
                                            Proyecto Previo Relacionado <span class="text-danger">*</span>
                                            <span class="text-muted fw-normal ms-1">({{ etiquetaFiltroProyectoPrevio }})</span>
                                        </label>
                                        <SelectBuscable
                                            v-model="formPost.pco_id_pco_previo"
                                            :options="opcionesProyectosPrevios"
                                            placeholder="Seleccionar proyecto previo..."
                                        />
                                        <div v-if="proyectosPreviosFiltrados.length === 0" class="form-text text-danger small">
                                            No hay proyectos {{ etiquetaFiltroProyectoPrevio.toLowerCase() }} en la comunidad seleccionada.
                                        </div>
                                        <div v-if="bloqueoIntegranteAplazado" class="alert alert-danger mt-2 mb-0 small">
                                            <i class="bi bi-person-x-fill me-1"></i>
                                            <strong>Bloqueado:</strong> {{ bloqueoIntegranteAplazado }}
                                        </div>
                                    </div>

                                    <!-- Justificación técnica obligatoria en Reingeniería -->
                                    <div v-if="esReingenieria" class="col-12">
                                        <label class="form-label small fw-semibold">
                                            Justificación Técnica de Reingeniería <span class="text-danger">*</span>
                                            <span class="text-muted fw-normal">(Requiere aprobación docente, mín. 15 caracteres)</span>
                                        </label>
                                        <textarea
                                            v-model="formPost.pco_justificacion_duplicidad"
                                            class="form-control"
                                            rows="2"
                                            minlength="15"
                                            placeholder="Explica los motivos técnicos de la reingeniería sobre el proyecto aprobado anterior..."
                                            required
                                        ></textarea>
                                    </div>

                                    <!-- Componente de Investigación -->
                                    <div class="col-12">
                                        <div class="p-3 rounded border" style="background: var(--bg-th);">
                                            <div class="fw-bold small text-uppercase text-muted mb-2">
                                                <i class="bi bi-journal-text text-danger me-1"></i>Componente de Investigación *
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        Proceso de Investigación *
                                                        <i class="bi bi-info-circle text-muted ms-1" title="Modo en que el equipo y la comunidad abordan la problemática."></i>
                                                    </label>
                                                    <select
                                                        v-model="selProceso"
                                                        class="form-select form-select-sm"
                                                        @change="onSelectInvestigacion('proceso', selProceso)"
                                                        required
                                                    >
                                                        <option value="">Seleccionar proceso...</option>
                                                        <option v-for="op in opcionesProcesoInv" :key="op" :value="op">{{ op }}</option>
                                                        <option value="__OTRO__">Otro (especificar)...</option>
                                                    </select>
                                                    <input
                                                        v-if="selProceso === '__OTRO__'"
                                                        v-model="formPost.pco_proceso_investigacion"
                                                        type="text"
                                                        class="form-control form-control-sm mt-1"
                                                        maxlength="150"
                                                        placeholder="Escribe el proceso de investigación..."
                                                        required
                                                    />
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                                        Define el abordaje participativo junto a la comunidad (ej. IAPT o Proyecto Factible).
                                                    </small>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        Tipo de Investigación *
                                                        <i class="bi bi-info-circle text-muted ms-1" title="Alcance y naturaleza técnica del estudio realizado."></i>
                                                    </label>
                                                    <select
                                                        v-model="selTipo"
                                                        class="form-select form-select-sm"
                                                        @change="onSelectInvestigacion('tipo', selTipo)"
                                                        required
                                                    >
                                                        <option value="">Seleccionar tipo...</option>
                                                        <option v-for="op in opcionesTipoInv" :key="op" :value="op">{{ op }}</option>
                                                        <option value="__OTRO__">Otro (especificar)...</option>
                                                    </select>
                                                    <input
                                                        v-if="selTipo === '__OTRO__'"
                                                        v-model="formPost.pco_tipo_investigacion"
                                                        type="text"
                                                        class="form-control form-control-sm mt-1"
                                                        maxlength="150"
                                                        placeholder="Escribe el tipo de investigación..."
                                                        required
                                                    />
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                                        Naturaleza del estudio: tecnológico aplicado, descriptivo de campo o diagnóstico.
                                                    </small>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        Enfoque de Investigación *
                                                        <span v-if="etiquetaSemestreEnfoque" class="badge bg-info-subtle text-info-emphasis border ms-1" style="font-size: 0.65rem;">
                                                            Sugerido ({{ etiquetaSemestreEnfoque }})
                                                        </span>
                                                    </label>
                                                    <select
                                                        v-model="formPost.pco_enfoque_investigacion"
                                                        class="form-select form-select-sm"
                                                        required
                                                    >
                                                        <option value="">Seleccionar enfoque...</option>
                                                        <option value="Cualitativo">Cualitativo</option>
                                                        <option value="Cuantitativo">Cuantitativo</option>
                                                        <option value="Mixto">Mixto</option>
                                                        <option value="Sociocrítico">Sociocrítico</option>
                                                    </select>
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                                        Cualitativo en semestre impar, Cuantitativo en par (editable si aplica Mixto o Sociocrítico).
                                                    </small>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        Metodología Empleada *
                                                        <i class="bi bi-info-circle text-muted ms-1" title="Marco de desarrollo de software o gestión técnica aplicado."></i>
                                                    </label>
                                                    <select
                                                        v-model="selMetodologia"
                                                        class="form-select form-select-sm"
                                                        @change="onSelectInvestigacion('metodologia', selMetodologia)"
                                                        required
                                                    >
                                                        <option value="">Seleccionar metodología...</option>
                                                        <option v-for="op in opcionesMetodologiaInv" :key="op" :value="op">{{ op }}</option>
                                                        <option value="__OTRO__">Otro (especificar)...</option>
                                                    </select>
                                                    <input
                                                        v-if="selMetodologia === '__OTRO__'"
                                                        v-model="formPost.pco_metodologia_investigacion"
                                                        type="text"
                                                        class="form-control form-control-sm mt-1"
                                                        maxlength="150"
                                                        placeholder="Escribe la metodología empleada..."
                                                        required
                                                    />
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                                        Marco de trabajo para construir la solución (ej. MeRinde, Scrum, RUP o Cascada).
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Resumen del Proyecto *</label>
                                        <textarea
                                            v-model="formPost.pco_resumen"
                                            class="form-control"
                                            rows="3"
                                            maxlength="255"
                                            minlength="10"
                                            placeholder="Describe brevemente el problema detectado en la comunidad y la solución sociotecnológica propuesta..."
                                            required
                                        ></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-4">
                                <button
                                    type="submit"
                                    class="btn btn-danger fw-bold rounded-pill px-4"
                                    :disabled="enviandoPostulacion"
                                >
                                    <span v-if="enviandoPostulacion" class="spinner-border spinner-border-sm me-2"></span>
                                    <i v-else class="bi bi-send-check me-2"></i>
                                    Enviar Postulación para Aprobación Docente
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div v-else class="row g-3">
                    <div class="col-md-7">
                        <div class="sc h-100">
                            <div class="sh">
                                <h6>
                                    <i class="bi bi-folder text-danger me-2"></i
                                    >Datos del Proyecto
                                </h6>
                            </div>
                            <div class="p-3">
                                <div class="info-row">
                                    <span class="info-label">Título</span
                                    ><span class="fw-semibold">{{
                                        equipo.equ_titulo
                                    }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Comunidad</span
                                    ><span>{{
                                        equipo.proyecto_comunidad.comunidad
                                            ?.com_nombre
                                    }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Ubicación</span
                                    ><span style="color: var(--text-muted)">{{
                                        equipo.proyecto_comunidad.comunidad
                                            ?.com_ubicacion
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
                                    <span class="info-label">Fecha Límite</span
                                    ><span
                                        class="fw-bold"
                                        style="color: var(--rojo)"
                                        >{{
                                            equipo.proyecto_comunidad
                                                .pco_fecha_limite
                                        }}</span
                                    >
                                </div>
                                <div class="info-row">
                                    <span class="info-label"
                                        >Aprobación Comunidad</span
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
                                <div
                                    class="info-row"
                                    v-if="equipo.proyecto_comunidad.pco_resumen"
                                >
                                    <span class="info-label">Resumen</span>
                                    <span
                                        style="
                                            max-width: 220px;
                                            font-size: 0.85rem;
                                            text-align: right;
                                        "
                                        >{{
                                            equipo.proyecto_comunidad
                                                .pco_resumen
                                        }}</span
                                    >
                                </div>
                                <div class="info-row" v-if="equipo.proyecto_comunidad.pco_proceso_investigacion">
                                    <span class="info-label">Proceso de Investigación</span>
                                    <span>{{ equipo.proyecto_comunidad.pco_proceso_investigacion }}</span>
                                </div>
                                <div class="info-row" v-if="equipo.proyecto_comunidad.pco_tipo_investigacion">
                                    <span class="info-label">Tipo de Investigación</span>
                                    <span>{{ equipo.proyecto_comunidad.pco_tipo_investigacion }}</span>
                                </div>
                                <div class="info-row" v-if="equipo.proyecto_comunidad.pco_enfoque_investigacion">
                                    <span class="info-label">Enfoque</span>
                                    <span class="badge bg-info-subtle text-info-emphasis border">{{ equipo.proyecto_comunidad.pco_enfoque_investigacion }}</span>
                                </div>
                                <div class="info-row" v-if="equipo.proyecto_comunidad.pco_metodologia_investigacion">
                                    <span class="info-label">Metodología Empleada</span>
                                    <span>{{ equipo.proyecto_comunidad.pco_metodologia_investigacion }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="sc h-100 text-center">
                            <div class="sh">
                                <h6>
                                    <i
                                        class="bi bi-building text-danger me-2"
                                    ></i
                                    >La Comunidad
                                </h6>
                            </div>
                            <div class="p-4">
                                <div
                                    style="
                                        width: 64px;
                                        height: 64px;
                                        border-radius: 50%;
                                        background: rgba(220, 53, 69, 0.1);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        margin: 0 auto 1rem;
                                    "
                                >
                                    <i
                                        class="bi bi-building fs-2"
                                        style="color: var(--rojo)"
                                    ></i>
                                </div>
                                <h5 class="fw-bold mb-1">
                                    {{
                                        equipo.proyecto_comunidad.comunidad
                                            ?.com_nombre
                                    }}
                                </h5>
                                <p
                                    style="
                                        font-size: 0.85rem;
                                        color: var(--text-muted);
                                    "
                                >
                                    {{
                                        equipo.proyecto_comunidad.comunidad
                                            ?.com_ubicacion
                                    }}
                                </p>
                                <div class="mt-3">
                                    <span
                                        v-if="
                                            equipo.proyecto_comunidad
                                                .pco_fecha_aprobacion
                                        "
                                        class="bs ba"
                                        style="
                                            font-size: 0.82rem;
                                            padding: 6px 16px;
                                        "
                                    >
                                        <i class="bi bi-patch-check me-1"></i
                                        >Comunidad Aprobada
                                    </span>
                                    <span
                                        v-else
                                        class="bs bw"
                                        style="
                                            font-size: 0.82rem;
                                            padding: 6px 16px;
                                        "
                                    >
                                        <i class="bi bi-clock me-1"></i
                                        >Pendiente de aprobación
                                    </span>
                                </div>
                                <div
                                    v-if="
                                        equipo.proyecto_comunidad
                                            .pco_fecha_aprobacion
                                    "
                                    class="mt-4 p-3 rounded"
                                    style="
                                        background: rgba(25, 135, 84, 0.08);
                                        border: 1px solid rgba(25, 135, 84, 0.2);
                                    "
                                >
                                    <div
                                        style="
                                            font-size: 0.78rem;
                                            color: #0f5132;
                                            font-weight: 700;
                                        "
                                    >
                                        <i class="bi bi-info-circle me-1"></i>Ya
                                        puedes solicitar la carta de
                                        presentación
                                    </div>
                                    <a
                                        href="/lider/carta"
                                        class="btn btn-sm btn-success rounded-pill px-3 mt-2 fw-bold"
                                        >Solicitar Carta</a
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Personal de la comunidad -->
                <div class="sc mt-3" v-if="equipo?.proyecto_comunidad">
                    <div
                        class="sh d-flex align-items-center justify-content-between"
                    >
                        <span
                            ><i class="bi bi-people me-2 text-danger"></i
                            >Responsable de la Comunidad</span
                        >
                        <button
                            class="btn btn-sm btn-danger rounded-pill fw-bold"
                            @click="
                                mostrarFormResponsable = !mostrarFormResponsable
                            "
                        >
                            <i class="bi bi-plus-circle me-1"></i>
                            {{ responsable ? "Actualizar" : "Registrar" }}
                        </button>
                    </div>
                    <div class="p-3">
                        <!-- Datos actuales -->
                        <div
                            v-if="responsable && !mostrarFormResponsable"
                            class="row g-2"
                        >
                            <div class="col-6">
                                <div
                                    class="small fw-bold"
                                    style="color: var(--text-muted)"
                                >
                                    Nombre
                                </div>
                                <div>{{ responsable.rco_nombre }}</div>
                            </div>
                            <div class="col-6">
                                <div
                                    class="small fw-bold"
                                    style="color: var(--text-muted)"
                                >
                                    Cargo
                                </div>
                                <div>{{ responsable.rco_cargo ?? "—" }}</div>
                            </div>
                            <div class="col-6">
                                <div
                                    class="small fw-bold"
                                    style="color: var(--text-muted)"
                                >
                                    Teléfono
                                </div>
                                <div>{{ responsable.rco_telefono ?? "—" }}</div>
                            </div>
                            <div class="col-12">
                                <div
                                    class="small fw-bold"
                                    style="color: var(--text-muted)"
                                >
                                    Email
                                </div>
                                <div>{{ responsable.rco_email ?? "—" }}</div>
                            </div>
                        </div>

                        <!-- Sin responsable -->
                        <div
                            v-else-if="!responsable && !mostrarFormResponsable"
                            class="text-center py-3"
                            style="color: var(--text-muted)"
                        >
                            <i class="bi bi-person-x fs-3 d-block mb-1"></i>
                            No hay responsable registrado
                        </div>

                        <!-- Formulario -->
                        <div v-if="mostrarFormResponsable">
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Cédula (Búsqueda auto.) *</label>
                                    <div class="input-group input-group-sm">
                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            pattern="[0-9]*"
                                            maxlength="15"
                                            class="form-control"
                                            v-model="formResponsable.rco_cedula"
                                            placeholder="Solo números (Ej: 15123456)"
                                            @input="formResponsable.rco_cedula = sanitizarDigitos($event.target.value, 15)"
                                            @blur="buscarPersonaPorCedula(formResponsable.rco_cedula, 'resp')"
                                        />
                                        <button class="btn btn-outline-secondary" type="button" @click="buscarPersonaPorCedula(formResponsable.rco_cedula, 'resp')">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">RIF *</label>
                                    <input
                                        type="text"
                                        maxlength="15"
                                        class="form-control form-control-sm"
                                        v-model="formResponsable.rco_rif"
                                        placeholder="Ej: V-15123456-0"
                                        @input="formResponsable.rco_rif = sanitizarRif($event.target.value)"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Nombre *</label>
                                    <input
                                        type="text"
                                        class="form-control form-control-sm"
                                        v-model="formResponsable.rco_nombre"
                                        placeholder="Nombre"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Apellido *</label>
                                    <input
                                        type="text"
                                        class="form-control form-control-sm"
                                        v-model="formResponsable.rco_apellido"
                                        placeholder="Apellido"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-bold mb-0">Cargo Comunitario *</label>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-danger fw-bold text-decoration-none" style="font-size: 0.72rem;" @click="abrirCargoRapido('resp')">
                                            + Nuevo Cargo
                                        </button>
                                    </div>
                                    <div v-if="mostrarFormCargoRapido === 'resp'" class="input-group input-group-sm mb-1">
                                        <input v-model="nuevoCargoRapidoNombre" type="text" class="form-control" placeholder="Nombre del cargo..." @keydown.enter.prevent="guardarCargoRapido('resp')" />
                                        <button type="button" class="btn btn-danger fw-bold" :disabled="guardandoCargoRapido" @click="guardarCargoRapido('resp')">Guardar</button>
                                    </div>
                                    <SelectBuscable
                                        v-model="formResponsable.rco_cargo"
                                        :options="opcionesCargosComunitarios"
                                        size="sm"
                                        placeholder="Seleccionar cargo..."
                                        search-placeholder="Buscar cargo..."
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Teléfono *</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        maxlength="15"
                                        class="form-control form-control-sm"
                                        v-model="formResponsable.rco_telefono"
                                        placeholder="Solo números (04121234567)"
                                        @input="formResponsable.rco_telefono = sanitizarDigitos($event.target.value, 15)"
                                    />
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Correo Electrónico *</label>
                                    <input
                                        type="email"
                                        class="form-control form-control-sm"
                                        v-model="formResponsable.rco_email"
                                        placeholder="correo@ejemplo.com"
                                    />
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button
                                    class="btn btn-sm btn-danger fw-bold"
                                    @click="guardarResponsable"
                                >
                                    <i class="bi bi-check2 me-1"></i> Guardar
                                </button>
                                <button
                                    class="btn btn-sm btn-outline-secondary"
                                    @click="mostrarFormResponsable = false"
                                >
                                    Cancelar
                                </button>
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
import { ref, computed, onMounted, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { Link } from "@inertiajs/vue3";
import SidebarLider from "@/Components/SidebarLider.vue";
import ModalConfirmar from "@/Components/ModalConfirmar.vue";
import BannerComunidadPendiente from "@/Components/BannerComunidadPendiente.vue";
import SelectBuscable from "@/Components/SelectBuscable.vue";
import { alertaSistema } from "@/utils/dialogo";

const page = usePage();
const sidebarOpen = ref(false);
const tema = ref(localStorage.getItem("lid-theme") || "light");
const toggleTema = () => {
    tema.value = tema.value === "dark" ? "light" : "dark";
    localStorage.setItem("lid-theme", tema.value);
};

const modalLogout = ref(null);
const logout = () => {
    modalLogout.value?.abrir();
};
const ejecutarLogout = () => {
    router.post("/logout");
};
const iniciales = computed(() => {
    const u = page.props.auth.user;
    return (
        (u?.usu_primer_nombre?.[0] || "") + (u?.usu_primer_apellido?.[0] || "")
    );
});
const props = defineProps({
    equipo: Object,
    actaCerrada: { type: Boolean, default: false },
    responsable: Object,
    comunidades: { type: Array, default: () => [] },
    cargosComunitarios: { type: Array, default: () => [] },
    solicitudesCatalogo: { type: Array, default: () => [] },
    tiposOrganizacion: { type: Array, default: () => [] },
    tiposProyecto: { type: Array, default: () => [] },
    modalidades: { type: Array, default: () => [] },
});

const cargosLocales = ref([...(props.cargosComunitarios || [])]);
watch(() => props.cargosComunitarios, (nv) => {
    cargosLocales.value = [...(nv || [])];
});

const opcionesCargosComunitarios = computed(() => [
    { value: "", label: "Seleccionar cargo..." },
    ...(cargosLocales.value || []).map((c) => ({
        value: c.ccc_nombre,
        label: c.ccc_nombre,
    })),
]);

const sanitizarDigitos = (val, maxLen = 15) => String(val || "").replace(/\D/g, "").slice(0, maxLen);
const sanitizarRif = (val) => String(val || "").toUpperCase().replace(/[^VEJGP0-9-]/g, "").slice(0, 15);

const mostrarFormCargoRapido = ref("");
const nuevoCargoRapidoNombre = ref("");
const guardandoCargoRapido = ref(false);
const errorCargoRapido = ref("");

const abrirCargoRapido = (destino) => {
    mostrarFormCargoRapido.value = mostrarFormCargoRapido.value === destino ? "" : destino;
    nuevoCargoRapidoNombre.value = "";
    errorCargoRapido.value = "";
};

const guardarCargoRapido = async (destino) => {
    const nom = nuevoCargoRapidoNombre.value.trim();
    if (nom.length < 3) {
        errorCargoRapido.value = "Ingresa al menos 3 caracteres para el cargo.";
        return;
    }
    const ya = cargosLocales.value.find((c) => (c.ccc_nombre || "").trim().toLowerCase() === nom.toLowerCase());
    if (ya) {
        if (destino === "post") formPost.value.rco_cargo = ya.ccc_nombre;
        else formResponsable.value.rco_cargo = ya.ccc_nombre;
        mostrarFormCargoRapido.value = "";
        return;
    }
    guardandoCargoRapido.value = true;
    errorCargoRapido.value = "";
    try {
        const res = await window.axios.post("/lider/cargos-comunitarios", { nombre: nom });
        if (res.data?.success) {
            if (!cargosLocales.value.some((c) => (c.ccc_nombre || "").trim().toLowerCase() === res.data.nombre.toLowerCase())) {
                cargosLocales.value.push({ ccc_id: res.data.id, ccc_nombre: res.data.nombre });
            }
            if (destino === "post") formPost.value.rco_cargo = res.data.nombre;
            else formResponsable.value.rco_cargo = res.data.nombre;
            mostrarFormCargoRapido.value = "";
            window.dispatchEvent(new CustomEvent("siscon:feedback", {
                detail: { type: "success", title: "Cargo disponible", message: res.data.message || "Cargo agregado y seleccionado." },
            }));
        }
    } catch (e) {
        errorCargoRapido.value = e.response?.data?.message || e.response?.data?.errors?.nombre?.[0] || "Error al registrar el cargo.";
    } finally {
        guardandoCargoRapido.value = false;
    }
};

const mostrarFormSolicitud = ref("");
const enviandoSolicitud = ref(false);
const formSolicitud = ref({ sol_tipo: "", sol_nombre: "", sol_ubicacion: "", sol_id_tor: "" });
const abrirSolicitudCatalogo = (tipo) => {
    mostrarFormSolicitud.value = mostrarFormSolicitud.value === tipo ? "" : tipo;
    formSolicitud.value = { sol_tipo: tipo, sol_nombre: "", sol_ubicacion: "", sol_id_tor: "" };
};
const enviarSolicitudCatalogo = () => {
    enviandoSolicitud.value = true;
    router.post("/lider/solicitudes-catalogo", formSolicitud.value, {
        preserveScroll: true,
        onSuccess: () => {
            enviandoSolicitud.value = false;
            mostrarFormSolicitud.value = "";
        },
        onError: () => {
            enviandoSolicitud.value = false;
        },
    });
};

const mensajeBusquedaResp = ref("");
const buscarPersonaPorCedula = async (cedula, destino) => {
    const ced = String(cedula || "").trim();
    if (!ced) return;
    try {
        const res = await window.axios.get(`/api/personas/buscar-cedula/${encodeURIComponent(ced)}`);
        if (res.data?.encontrado && res.data.usuario) {
            const u = res.data.usuario;
            const target = destino === "post" ? formPost.value : formResponsable.value;
            target.rco_nombre = u.usu_primer_nombre || target.rco_nombre;
            target.rco_apellido = u.usu_primer_apellido || target.rco_apellido;
            target.rco_rif = u.usu_rif || target.rco_rif;
            target.rco_telefono = u.usu_telefono || target.rco_telefono;
            target.rco_email = u.usu_email || target.rco_email;
            if (u.cargo_actual) target.rco_cargo = u.cargo_actual;
            mensajeBusquedaResp.value = "Persona encontrada en el sistema y autocompletada.";
        } else {
            mensajeBusquedaResp.value = "";
        }
    } catch {
        mensajeBusquedaResp.value = "";
    }
};

const comunidadAprobada = computed(
    () => Boolean(props.equipo?.proyecto_comunidad?.pco_comunidad_aprobada || props.equipo?.proyecto_comunidad?.pco_fecha_aprobacion),
);
const estadoPostulacion = computed(
    () => props.equipo?.proyecto_comunidad?.pco_estado_postulacion || "sin_postular",
);
const editandoPostulacion = ref(false);
const enviandoPostulacion = ref(false);

const opcionesComunidadesCatalogo = computed(() => [
    { value: "", label: "Seleccionar comunidad..." },
    ...(props.comunidades || []).map((c) => ({
        value: c.com_id,
        label: c.com_nombre,
        sublabel: c.com_ubicacion || "",
    })),
]);

const opcionesTiposOrganizacion = computed(() => [
    { value: "", label: "Tipo organización *" },
    ...(props.tiposOrganizacion || []).map((t) => ({
        value: t.tor_id,
        label: t.tor_nombre,
    })),
]);

const trayectoNumero = computed(() => {
    return Number(props.equipo?.trayecto?.tra_numero || props.equipo?.equ_id_tra || 1);
});

const lineaAutomatica = computed(() => {
    return trayectoNumero.value === 1 ? "Alfabetización Tecnológica" : "Desarrollo de Software";
});

const tipoProyectoAuto = computed(() => {
    const palabra = trayectoNumero.value === 1 ? "alfabet" : "software";
    return (props.tiposProyecto || []).find((tp) =>
        (tp.tpr_nombre || "").toLowerCase().includes(palabra)
    );
});

const opcionesModalidadesProyecto = computed(() => [
    { value: "", label: "Seleccionar modalidad..." },
    ...(props.modalidades || []).map((m) => ({
        value: m.mpr_id,
        label: m.mpr_nombre,
    })),
]);

const opcionesTiposProyecto = computed(() => [
    { value: "", label: "Seleccionar línea..." },
    ...(props.tiposProyecto || []).map((tp) => ({
        value: tp.tpr_id,
        label: tp.tpr_nombre,
    })),
]);

const semestreSeccionNum = computed(() => {
    const s = Number(props.equipo?.seccion?.sec_semestre || 0);
    if (s > 0) return s;
    const cod = String(props.equipo?.seccion?.sec_codigo || "");
    const d = parseInt(cod.charAt(0), 10);
    return Number.isNaN(d) ? 1 : d;
});
const enfoqueSugeridoPorSeccion = computed(() =>
    semestreSeccionNum.value % 2 !== 0 ? "Cualitativo" : "Cuantitativo"
);
const etiquetaSemestreEnfoque = computed(() =>
    semestreSeccionNum.value % 2 !== 0 ? "Semestre Impar" : "Semestre Par"
);

const opcionesProcesoInv = [
    "Investigación Acción Participativa Transformadora (IAPT)",
    "Investigación Acción Participativa (IAP)",
    "Proyecto Factible",
    "Desarrollo Tecnológico e Innovación",
];
const opcionesTipoInv = [
    "Tecnológico Aplicado",
    "Descriptiva de Campo",
    "Proyectiva / Factible",
    "Evaluativa / Diagnóstica",
];
const opcionesMetodologiaInv = [
    "MeRinde (Metodología en Red para la Innovación y Desarrollo)",
    "Scrum / Ágil",
    "RUP (Proceso Unificado Racional)",
    "XP (Programación Extrema)",
    "Cascada / Ciclo de Vida Tradicional",
];

const formPost = ref({
    modo_comunidad: "catalogo",
    pco_id_com: props.equipo?.proyecto_comunidad?.pco_id_com || "",
    pco_justificacion_duplicidad: props.equipo?.proyecto_comunidad?.pco_justificacion_duplicidad || "",
    nueva_comunidad_nombre: "",
    nueva_comunidad_ubicacion: "",
    nueva_comunidad_tor: "",
    rco_nombre: props.responsable?.rco_nombre?.split(" ")[0] || "",
    rco_apellido: props.responsable?.rco_nombre?.split(" ").slice(1).join(" ") || "",
    rco_cedula: props.responsable?.rco_cedula || "",
    rco_rif: props.responsable?.rco_rif || "",
    rco_telefono: props.responsable?.rco_telefono || "",
    rco_email: props.responsable?.rco_email || "",
    rco_cargo: props.responsable?.rco_cargo || "",
    pco_area_comunidad: props.equipo?.proyecto_comunidad?.pco_area_comunidad || "",
    pco_resumen: props.equipo?.proyecto_comunidad?.pco_resumen || "",
    pco_proceso_investigacion: props.equipo?.proyecto_comunidad?.pco_proceso_investigacion || "",
    pco_tipo_investigacion: props.equipo?.proyecto_comunidad?.pco_tipo_investigacion || "",
    pco_enfoque_investigacion: props.equipo?.proyecto_comunidad?.pco_enfoque_investigacion || enfoqueSugeridoPorSeccion.value,
    pco_metodologia_investigacion: props.equipo?.proyecto_comunidad?.pco_metodologia_investigacion || "",
    pco_id_tpr: tipoProyectoAuto.value?.tpr_id || props.equipo?.proyecto_comunidad?.pco_id_tpr || "",
    pco_id_mpr: props.equipo?.proyecto_comunidad?.pco_id_mpr || "",
    pco_id_pco_previo: props.equipo?.proyecto_comunidad?.pco_id_pco_previo || "",
});

const resolverSelInicial = (valor, lista) => {
    if (!valor) return "";
    return lista.includes(valor) ? valor : "__OTRO__";
};
const selProceso = ref(resolverSelInicial(formPost.value.pco_proceso_investigacion, opcionesProcesoInv));
const selTipo = ref(resolverSelInicial(formPost.value.pco_tipo_investigacion, opcionesTipoInv));
const selMetodologia = ref(resolverSelInicial(formPost.value.pco_metodologia_investigacion, opcionesMetodologiaInv));

const onSelectInvestigacion = (campo, valorSel) => {
    const mapa = {
        proceso: { lista: opcionesProcesoInv, field: "pco_proceso_investigacion" },
        tipo: { lista: opcionesTipoInv, field: "pco_tipo_investigacion" },
        metodologia: { lista: opcionesMetodologiaInv, field: "pco_metodologia_investigacion" },
    };
    const cfg = mapa[campo];
    if (!cfg) return;
    if (valorSel === "__OTRO__") {
        if (cfg.lista.includes(formPost.value[cfg.field])) {
            formPost.value[cfg.field] = "";
        }
    } else {
        formPost.value[cfg.field] = valorSel;
    }
};

const modalidadNombre = computed(() => {
    const m = (props.modalidades || []).find((x) => String(x.mpr_id) === String(formPost.value.pco_id_mpr));
    return (m?.mpr_nombre || "").toLowerCase();
});
const esContinuacion = computed(() => modalidadNombre.value.includes("continuaci"));
const esReingenieria = computed(() => modalidadNombre.value.includes("reingenier"));
const esReactivacionAplazado = computed(() => modalidadNombre.value.includes("reactivaci") && modalidadNombre.value.includes("aplazado"));
const esReactivacionNoPres = computed(() => modalidadNombre.value.includes("reactivaci") && modalidadNombre.value.includes("no presentado"));
const esNuevoModalidad = computed(() => !!formPost.value.pco_id_mpr && !esContinuacion.value && !esReingenieria.value && !esReactivacionAplazado.value && !esReactivacionNoPres.value);
const requiereProyectoPrevio = computed(() => esContinuacion.value || esReingenieria.value || esReactivacionAplazado.value || esReactivacionNoPres.value);

const comunidadSeleccionadaObj = computed(() =>
    formPost.value.modo_comunidad === "catalogo" && formPost.value.pco_id_com
        ? (props.comunidades || []).find((c) => String(c.com_id) === String(formPost.value.pco_id_com))
        : null
);

const proyectosComunidadOtros = computed(() =>
    (comunidadSeleccionadaObj.value?.proyectos || []).filter(
        (p) => p.pco_status !== false && p.pco_id_equ !== props.equipo?.equ_id
    )
);

const etiquetaFiltroProyectoPrevio = computed(() => {
    if (esContinuacion.value || esReingenieria.value) return "Solo Proyectos Aprobados";
    if (esReactivacionAplazado.value) return "Solo Proyectos Aplazados";
    if (esReactivacionNoPres.value) return "Solo Proyectos No Presentados";
    return "";
});

const proyectosPreviosFiltrados = computed(() => {
    return proyectosComunidadOtros.value.filter((p) => {
        const est = (p.resultado_proyecto?.estado_proyecto?.epr_nombre || "").toLowerCase();
        if (esContinuacion.value || esReingenieria.value) return est.includes("aprobado");
        if (esReactivacionAplazado.value) return Boolean(p.pco_cerrado_aplazado) || est.includes("aplazado") || est.includes("reprobado");
        if (esReactivacionNoPres.value) return est.includes("no presentado");
        return false;
    });
});

const opcionesProyectosPrevios = computed(() => [
    { value: "", label: "Seleccionar proyecto previo..." },
    ...proyectosPreviosFiltrados.value.map((p) => ({
        value: String(p.pco_id),
        label: `${p.equipo?.equ_codigo || "S/C"} — ${p.equipo?.equ_titulo || "Proyecto"} (Sec. ${p.equipo?.seccion?.sec_codigo || "—"})`,
    })),
]);

const alertaAmarillaNuevoTrayecto1 = computed(() => {
    if (!esNuevoModalidad.value || trayectoNumero.value !== 1 || !comunidadSeleccionadaObj.value) return "";
    const activos = proyectosComunidadOtros.value.filter((p) => !p.pco_cerrado_aplazado);
    if (activos.length === 0) return "";
    return activos
        .map((p) => `${p.equipo?.equ_codigo || "S/C"} (Sec. ${p.equipo?.seccion?.sec_codigo || "—"}): ${p.equipo?.equ_titulo || "Proyecto"}`)
        .join(" | ");
});

const bloqueoNuevoSoftware = computed(() => {
    if (!esNuevoModalidad.value || trayectoNumero.value < 2 || !comunidadSeleccionadaObj.value) return "";
    const tipoObjetivo = Number(tipoProyectoAuto.value?.tpr_id || formPost.value.pco_id_tpr || 0);
    const conflicto = proyectosComunidadOtros.value.find((p) => {
        if (p.pco_cerrado_aplazado) return false;
        const tra = Number(p.equipo?.equ_id_tra || p.equipo?.trayecto?.tra_numero || 0);
        if (tra > 0 && tra < 2) return false;
        const est = (p.resultado_proyecto?.estado_proyecto?.epr_nombre || "").toLowerCase();
        if (est.includes("aplazado") || est.includes("no presentado")) return false;
        const activoOAprobado = Boolean(p.equipo?.equ_status) || est.includes("aprobado") || Boolean(p.pco_comunidad_aprobada);
        if (!activoOAprobado) return false;
        return tipoObjetivo ? Number(p.pco_id_tpr) === tipoObjetivo : true;
    });
    if (!conflicto) return "";
    const tipoNom = conflicto.tipo_proyecto?.tpr_nombre || "mismo tipo de proyecto";
    return `Esta comunidad ya posee un proyecto activo o aprobado del tipo «${tipoNom}» (${conflicto.equipo?.equ_codigo || "Existente"}). Selecciona Continuación, Reingeniería o Reactivación para ese tipo.`;
});

const bloqueoIntegranteAplazado = computed(() => {
    if (!esReactivacionAplazado.value || !formPost.value.pco_id_pco_previo) return "";
    const prev = proyectosPreviosFiltrados.value.find((p) => String(p.pco_id) === String(formPost.value.pco_id_pco_previo));
    if (!prev) return "";
    const prevIds = (prev.equipo?.integrantes || []).map((i) => i.ein_id_usu);
    const actuales = (props.equipo?.integrantes || []).filter((i) => i.ein_status !== false && prevIds.includes(i.ein_id_usu));
    if (actuales.length === 0) return "";
    const nombres = actuales.map((i) => `${i.usuario?.usu_primer_nombre || ""} ${i.usuario?.usu_primer_apellido || ""}`.trim()).join(", ");
    return `Un proyecto aplazado no puede ser retomado por integrantes del equipo anterior (${nombres}).`;
});

watch(() => formPost.value.pco_id_mpr, () => {
    if (!requiereProyectoPrevio.value) {
        formPost.value.pco_id_pco_previo = "";
    }
});

const radarLider = ref(null);
const loadingRadarLider = ref(false);

const consultarRadarLider = async (comId) => {
    if (!comId) {
        radarLider.value = null;
        return;
    }
    loadingRadarLider.value = true;
    try {
        const res = await window.axios.get(`/api/comunidades/${comId}/radar-proyectos`);
        radarLider.value = res.data;
    } catch (e) {
        console.error("Error al consultar radar de proyectos:", e);
        radarLider.value = null;
    } finally {
        loadingRadarLider.value = false;
    }
};

watch(
    () => formPost.value.pco_id_com,
    (newVal) => {
        if (newVal && formPost.value.modo_comunidad === "catalogo") {
            consultarRadarLider(newVal);
        } else {
            radarLider.value = null;
        }
    },
    { immediate: true }
);

const enviarPostulacion = () => {
    if (formPost.value.modo_comunidad === "nueva") {
        const nomLower = (formPost.value.nueva_comunidad_nombre || "").trim().toLowerCase();
        const duplicada = (props.comunidades || []).some(
            (c) => (c.com_nombre || "").trim().toLowerCase() === nomLower
        );
        if (duplicada) {
            alertaSistema("Ya existe una comunidad registrada con ese nombre en el catálogo. Selecciónala del listado existente.", "Comunidad existente");
            return;
        }
    } else {
        if (bloqueoNuevoSoftware.value) {
            window.dispatchEvent(new CustomEvent("siscon:feedback", {
                detail: { type: "error", title: "Modalidad bloqueada", message: bloqueoNuevoSoftware.value },
            }));
            return;
        }
        if (requiereProyectoPrevio.value && !formPost.value.pco_id_pco_previo) {
            window.dispatchEvent(new CustomEvent("siscon:feedback", {
                detail: { type: "error", title: "Proyecto previo requerido", message: "Debes seleccionar el proyecto previo correspondiente a la modalidad." },
            }));
            return;
        }
        if (bloqueoIntegranteAplazado.value) {
            window.dispatchEvent(new CustomEvent("siscon:feedback", {
                detail: { type: "error", title: "Reactivación bloqueada", message: bloqueoIntegranteAplazado.value },
            }));
            return;
        }
        if (esReingenieria.value && (formPost.value.pco_justificacion_duplicidad || "").trim().length < 15) {
            window.dispatchEvent(new CustomEvent("siscon:feedback", {
                detail: { type: "error", title: "Justificación requerida", message: "En Reingeniería debes ingresar una justificación técnica de al menos 15 caracteres." },
            }));
            return;
        }
    }
    if (tipoProyectoAuto.value?.tpr_id) {
        formPost.value.pco_id_tpr = tipoProyectoAuto.value.tpr_id;
    }
    enviandoPostulacion.value = true;
    router.post("/lider/proyecto/postular", formPost.value, {
        preserveScroll: true,
        onSuccess: () => {
            enviandoPostulacion.value = false;
            editandoPostulacion.value = false;
        },
        onError: () => {
            enviandoPostulacion.value = false;
        },
    });
};
const mostrarFormResponsable = ref(false);
const formResponsable = ref({
    rco_cedula: "",
    rco_rif: "",
    rco_nombre: "",
    rco_apellido: "",
    rco_cargo: "",
    rco_telefono: "",
    rco_email: "",
});

const guardarResponsable = () => {
    router.post("/lider/responsable", formResponsable.value, {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFormResponsable.value = false;
        },
    });
};
const notifNoLeidas = ref(0);
onMounted(() => {
    fetch("/notificaciones/lista")
        .then((r) => r.json())
        .then((d) => {
            notifNoLeidas.value = d.filter((n) => !n.not_leida).length;
        })
        .catch(() => {});
});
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
    margin-bottom: 1.2rem;
}
.sh {
    padding: 1rem 1.3rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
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
    padding: 0.65rem 0;
    border-bottom: 1px solid var(--border);
    font-size: 0.9rem;
}
.info-row:last-child {
    border-bottom: none;
}
.info-label {
    color: var(--text-muted);
    font-weight: 700;
    font-size: 0.82rem;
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
.bw {
    background: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
}
[data-theme="dark"] .ba {
    background: rgba(25, 135, 84, 0.25);
    color: #a3cfbb;
    border-color: rgba(25, 135, 84, 0.4);
}
[data-theme="dark"] .bw {
    background: rgba(255, 193, 7, 0.25);
    color: #ffe69c;
    border-color: rgba(255, 193, 7, 0.4);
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
