<template>
    <div class="input-group" :class="groupSizeClass">
        <select
            v-model="prefijo"
            class="form-select flex-grow-0 fw-bold text-center"
            :style="{ width: prefijoWidth }"
            :disabled="disabled"
            aria-label="Prefijo de cédula"
            @change="emitirValor"
        >
            <option value="V">V-</option>
            <option value="E">E-</option>
        </select>
        <input
            type="text"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="10"
            class="form-control"
            :value="digitos"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            @input="onDigitosInput"
            @blur="$emit('blur', $event)"
        />
        <slot name="append" />
    </div>
</template>

<script setup>
import { ref, computed, watch } from "vue";

const props = defineProps({
    modelValue: { type: [String, Number], default: "" },
    size: { type: String, default: "md" }, // 'sm' | 'md' | 'lg'
    placeholder: { type: String, default: "Solo números (Ej: 12345678)" },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue", "blur"]);

const parsear = (val) => {
    const str = String(val ?? "").trim().toUpperCase();
    const m = str.match(/^(V|E)-?(\d*)$/);
    if (m) {
        return { p: m[1], d: m[2].slice(0, 10) };
    }
    return { p: "V", d: str.replace(/\D/g, "").slice(0, 10) };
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
    emit("update:modelValue", digitos.value ? `${prefijo.value}-${digitos.value}` : "");
};

const onDigitosInput = (e) => {
    const limpio = String(e?.target?.value || "").replace(/\D/g, "").slice(0, 10);
    digitos.value = limpio;
    if (e?.target && e.target.value !== limpio) {
        e.target.value = limpio;
    }
    emitirValor();
};
</script>
