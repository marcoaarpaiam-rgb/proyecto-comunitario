<template>
    <Teleport to="body">
        <div
            v-if="visible"
            class="siscon-dialog-backdrop"
            role="dialog"
            aria-modal="true"
            @click.self="onBackdropClick"
        >
            <div class="siscon-dialog-card shadow-lg">
                <div class="siscon-dialog-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="siscon-dialog-icon" :class="iconBgClass">
                            <i class="bi" :class="iconClass"></i>
                        </span>
                        <h6 class="m-0 fw-bold siscon-dialog-title">{{ titulo }}</h6>
                    </div>
                    <button
                        type="button"
                        class="btn-close btn-sm"
                        aria-label="Cerrar"
                        @click="cerrar(false)"
                    ></button>
                </div>

                <div class="siscon-dialog-body">
                    <p class="mb-0 siscon-dialog-msg">{{ mensaje }}</p>
                </div>

                <div class="siscon-dialog-footer">
                    <button
                        v-if="mode === 'confirm'"
                        type="button"
                        class="btn btn-outline-secondary btn-sm px-3 rounded-pill fw-semibold"
                        @click="cerrar(false)"
                    >
                        {{ textoCancelar }}
                    </button>
                    <button
                        ref="btnConfirmar"
                        type="button"
                        class="btn btn-sm px-4 rounded-pill fw-bold text-white siscon-btn-confirm"
                        @click="cerrar(true)"
                    >
                        <i v-if="mode === 'confirm'" class="bi bi-check-circle me-1"></i>
                        {{ textoConfirmar }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from "vue";

const visible = ref(false);
const mode = ref("confirm"); // 'confirm' | 'alert'
const titulo = ref("Confirmar acción");
const mensaje = ref("");
const tipo = ref("warning");
const textoConfirmar = ref("Confirmar");
const textoCancelar = ref("Cancelar");
const btnConfirmar = ref(null);

let currentResolve = null;

const iconClass = computed(() => {
    if (tipo.value === "danger") return "bi-exclamation-octagon-fill text-danger";
    if (tipo.value === "info") return "bi-info-circle-fill text-primary";
    if (tipo.value === "success") return "bi-check-circle-fill text-success";
    return "bi-exclamation-triangle-fill text-warning";
});

const iconBgClass = computed(() => {
    if (tipo.value === "danger") return "bg-danger bg-opacity-10";
    if (tipo.value === "info") return "bg-primary bg-opacity-10";
    if (tipo.value === "success") return "bg-success bg-opacity-10";
    return "bg-warning bg-opacity-15";
});

const cerrar = (resultado) => {
    visible.value = false;
    const cb = currentResolve;
    currentResolve = null;
    if (typeof cb === "function") {
        cb(mode.value === "confirm" ? Boolean(resultado) : undefined);
    }
};

const onBackdropClick = () => {
    cerrar(mode.value === "alert");
};

const onKeyDown = (e) => {
    if (!visible.value) return;
    if (e.key === "Escape") {
        e.preventDefault();
        cerrar(false);
    }
};

const onDialogEvent = async (ev) => {
    const d = ev?.detail;
    if (!d) return;
    if (typeof currentResolve === "function") {
        currentResolve(false);
    }
    mode.value = d.mode || "confirm";
    titulo.value = d.titulo || (mode.value === "confirm" ? "Confirmar acción" : "Aviso del Sistema");
    mensaje.value = d.mensaje || "";
    tipo.value = d.tipo || "warning";
    textoConfirmar.value = d.textoConfirmar || (mode.value === "confirm" ? "Confirmar" : "Entendido");
    textoCancelar.value = d.textoCancelar || "Cancelar";
    currentResolve = d.resolve || null;
    visible.value = true;
    await nextTick();
    btnConfirmar.value?.focus();
};

onMounted(() => {
    window.addEventListener("siscon:dialog", onDialogEvent);
    window.addEventListener("keydown", onKeyDown);
});

onUnmounted(() => {
    window.removeEventListener("siscon:dialog", onDialogEvent);
    window.removeEventListener("keydown", onKeyDown);
});
</script>

<style scoped>
.siscon-dialog-backdrop {
    position: fixed;
    inset: 0;
    z-index: 20500;
    background: rgba(15, 23, 42, 0.58);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    animation: sisconFadeIn 0.16s ease-out;
}

.siscon-dialog-card {
    width: 100%;
    max-width: 440px;
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    color: #1e293b;
    border: 1px solid rgba(148, 163, 184, 0.25);
    animation: sisconPopIn 0.18s ease-out;
}

.siscon-dialog-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.9rem 1.15rem;
    border-bottom: 1px solid rgba(148, 163, 184, 0.2);
}

.siscon-dialog-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
}

.siscon-dialog-title {
    font-size: 0.98rem;
}

.siscon-dialog-body {
    padding: 1.1rem 1.2rem;
}

.siscon-dialog-msg {
    font-size: 0.9rem;
    line-height: 1.5;
    white-space: pre-line;
}

.siscon-dialog-footer {
    padding: 0.8rem 1.15rem;
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    background: rgba(248, 250, 252, 0.7);
    border-top: 1px solid rgba(148, 163, 184, 0.2);
}

.siscon-btn-confirm {
    background-color: #c8102e;
    border-color: #c8102e;
}

.siscon-btn-confirm:hover,
.siscon-btn-confirm:focus {
    background-color: #a10d24;
    border-color: #a10d24;
}

:global([data-theme="dark"]) .siscon-dialog-card,
:global([data-bs-theme="dark"]) .siscon-dialog-card {
    background: #1e222a;
    color: #f1f5f9;
    border-color: rgba(255, 255, 255, 0.12);
}

:global([data-theme="dark"]) .siscon-dialog-footer,
:global([data-bs-theme="dark"]) .siscon-dialog-footer {
    background: rgba(15, 18, 24, 0.55);
}

@keyframes sisconFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes sisconPopIn {
    from { opacity: 0; transform: scale(0.95) translateY(6px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
</style>
