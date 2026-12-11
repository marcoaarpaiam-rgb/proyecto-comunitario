<template>
    <div class="d-inline-block position-relative">
        <button
            ref="btnRef"
            type="button"
            :class="buttonClass"
            :aria-expanded="abierto ? 'true' : 'false'"
            @click.stop="toggle"
        >
            <i v-if="icon" :class="icon" class="me-1"></i>
            <span>{{ label }}</span>
            <i class="bi bi-chevron-down ms-1" style="font-size: 0.72rem;"></i>
        </button>

        <Teleport to="body">
            <div
                v-if="abierto"
                ref="menuRef"
                class="siscon-table-dropdown shadow-lg rounded-3 border py-1"
                :style="menuStyle"
                @click.stop
            >
                <slot :cerrar="cerrar" />
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { ref, nextTick, onMounted, onUnmounted } from "vue";

const props = defineProps({
    label: { type: String, default: "Acciones" },
    icon: { type: String, default: "bi bi-three-dots-vertical" },
    buttonClass: { type: String, default: "btn btn-sm btn-outline-secondary fw-semibold" },
});

const abierto = ref(false);
const btnRef = ref(null);
const menuRef = ref(null);
const menuStyle = ref({});

const calcularPosicion = async () => {
    await nextTick();
    const btn = btnRef.value;
    if (!btn) return;
    const rect = btn.getBoundingClientRect();
    const menuEl = menuRef.value;
    const menuW = Math.max(menuEl?.offsetWidth || 220, 210);
    const menuH = menuEl?.offsetHeight || 220;

    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (left + menuW > window.innerWidth - 8) left = window.innerWidth - menuW - 8;

    let top = rect.bottom + 4;
    if (top + menuH > window.innerHeight - 8 && rect.top - menuH - 4 > 8) {
        top = rect.top - menuH - 4;
    }

    menuStyle.value = {
        position: "fixed",
        top: `${top}px`,
        left: `${left}px`,
        minWidth: "215px",
        zIndex: 10880,
    };
};

const abrir = () => {
    abierto.value = true;
    calcularPosicion();
};

const cerrar = () => {
    abierto.value = false;
};

const toggle = () => {
    if (abierto.value) cerrar();
    else abrir();
};

const onClickOutside = (ev) => {
    if (!abierto.value) return;
    if (btnRef.value?.contains(ev.target) || menuRef.value?.contains(ev.target)) return;
    cerrar();
};

const onKeyDown = (ev) => {
    if (ev.key === "Escape" && abierto.value) cerrar();
};

const onScrollOrResize = () => {
    if (abierto.value) cerrar();
};

onMounted(() => {
    document.addEventListener("click", onClickOutside, true);
    window.addEventListener("keydown", onKeyDown);
    window.addEventListener("scroll", onScrollOrResize, true);
    window.addEventListener("resize", onScrollOrResize);
});

onUnmounted(() => {
    document.removeEventListener("click", onClickOutside, true);
    window.removeEventListener("keydown", onKeyDown);
    window.removeEventListener("scroll", onScrollOrResize, true);
    window.removeEventListener("resize", onScrollOrResize);
});
</script>

<style scoped>
.siscon-table-dropdown {
    background: #ffffff;
    border-color: rgba(148, 163, 184, 0.35) !important;
    max-width: 280px;
}

.siscon-table-dropdown :deep(.dropdown-item) {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.48rem 0.9rem;
    font-size: 0.84rem;
    color: #1e293b;
    background: transparent;
    border: 0;
    width: 100%;
    text-align: left;
    text-decoration: none;
    cursor: pointer;
}

.siscon-table-dropdown :deep(.dropdown-item:hover) {
    background: rgba(200, 16, 46, 0.08);
    color: #c8102e;
}

.siscon-table-dropdown :deep(.dropdown-divider) {
    margin: 0.25rem 0;
    border-color: rgba(148, 163, 184, 0.22);
}

:global([data-theme="dark"]) .siscon-table-dropdown,
:global([data-bs-theme="dark"]) .siscon-table-dropdown {
    background: #1e222a;
    border-color: rgba(255, 255, 255, 0.14) !important;
}

:global([data-theme="dark"]) .siscon-table-dropdown :deep(.dropdown-item),
:global([data-bs-theme="dark"]) .siscon-table-dropdown :deep(.dropdown-item) {
    color: #f1f5f9;
}

:global([data-theme="dark"]) .siscon-table-dropdown :deep(.dropdown-item:hover),
:global([data-bs-theme="dark"]) .siscon-table-dropdown :deep(.dropdown-item:hover) {
    background: rgba(220, 53, 69, 0.18);
    color: #fda4af;
}
</style>
