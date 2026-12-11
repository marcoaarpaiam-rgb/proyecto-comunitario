<template>
    <div class="input-group" :class="groupSizeClass">
        <select
            v-model="prefijo"
            class="form-select flex-grow-0 fw-bold text-center"
            :style="{ width: prefijoWidth }"
            :disabled="disabled"
            aria-label="Prefijo de RIF"
            @change="emitirValor"
        >
            <option value="J">J-</option>
            <option value="G">G-</option>
            <option value="V">V-</option>
            <option value="E">E-</option>
            <option value="P">P-</option>
        </select>
        <input
            type="text"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="9"
            class="form-control"
            :value="digitos"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            @input="onDigitosInput"
            @blur="$emit('blur', $event)"
        />
    </div>
</template>

<script setup>
import { ref, computed, watch } from "vue";

const props = defineProps({
    modelValue: { type: [String, Number], default: "" },
    size: { type: String, default: "md" },
    placeholder: { type: String, default: "8 o 9 dígitos (Ej: 123456789)" },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue", "blur"]);

const parsear = (val) => {
    const str = String(val ?? "").trim().toUpperCase();
    const m = str.match(/^(J|G|V|E|P)-?(.*)$/);
    if (m) {
        return { p: m[1], d: m[2].replace(/\D/g, "").slice(0, 9) };
    }
    return { p: "J", d: str.replace(/\D/g, "").slice(0, 9) };
};

const inicial = parsear(props.modelValue);
const prefijo = ref(inicial.p);
const digitos = ref(inicial.d);

watch(
    () => props.modelValue,
    (nv) => {
        const parsed = parsear(nv);
        if (parsed.d !== digitos.value || (parsed.d && parsed.p !== prefijo.value)) {
            prefijo.value = parsed.p;
            digitos.value = parsed.d;
        }
    }
);

const groupSizeClass = computed(() => {
    if (props.size === "sm") return "input-group-sm";
    if (props.size === "lg") return "input-group-lg";
    return "";
});

const prefijoWidth = computed(() => {
    if (props.size === "sm") return "66px";
    if (props.size === "lg") return "78px";
    return "70px";
});

const emitirValor = () => {
    if (!digitos.value) {
        emit("update:modelValue", "");
        return;
    }
    const d = digitos.value;
    const formatted = d.length === 9 ? `${prefijo.value}-${d.slice(0, 8)}-${d.slice(8)}` : `${prefijo.value}-${d}`;
    emit("update:modelValue", formatted);
};

const onDigitosInput = (e) => {
    const limpio = String(e?.target?.value || "").replace(/\D/g, "").slice(0, 9);
    digitos.value = limpio;
    if (e?.target && e.target.value !== limpio) {
        e.target.value = limpio;
    }
    emitirValor();
};
</script>
