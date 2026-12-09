/**
 * Utilidad global de diálogos SISCON-PST (reemplaza confirm() y alert() nativos).
 * Funciona mediante eventos DOM escuchados por SisconDialogModal.vue montado en app.js.
 */

export function confirmarAccion(mensaje, titulo = "Confirmar acción", opciones = {}) {
    return new Promise((resolve) => {
        window.dispatchEvent(
            new CustomEvent("siscon:dialog", {
                detail: {
                    mode: "confirm",
                    titulo,
                    mensaje,
                    tipo: opciones.tipo || "warning",
                    textoConfirmar: opciones.textoConfirmar || "Confirmar",
                    textoCancelar: opciones.textoCancelar || "Cancelar",
                    resolve,
                },
            })
        );
    });
}

export function alertaSistema(mensaje, titulo = "Atención", tipo = "warning") {
    return new Promise((resolve) => {
        window.dispatchEvent(
            new CustomEvent("siscon:dialog", {
                detail: {
                    mode: "alert",
                    titulo,
                    mensaje,
                    tipo,
                    textoConfirmar: "Entendido",
                    resolve,
                },
            })
        );
    });
}
