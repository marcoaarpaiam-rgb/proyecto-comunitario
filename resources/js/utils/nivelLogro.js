/**
 * Calcula automáticamente el Nivel de Logro Institucional (escala oficial PST 2018, 1–20 pts).
 */
export function calcularNivelLogro(promedio20) {
    const n = Number(promedio20) || 0;
    if (n >= 18) {
        return {
            valor: 'Logrado con Excelencia',
            rango: '18.00 – 20.00 pts',
            badgeClass: 'bg-success text-white',
            alertClass: 'alert-success border-success',
        };
    }
    if (n >= 16) {
        return {
            valor: 'Logrado',
            rango: '16.00 – 17.99 pts',
            badgeClass: 'bg-primary text-white',
            alertClass: 'alert-primary border-primary',
        };
    }
    if (n >= 10) {
        return {
            valor: 'En Proceso',
            rango: '10.00 – 15.99 pts',
            badgeClass: 'bg-warning text-dark',
            alertClass: 'alert-warning border-warning',
        };
    }
    return {
        valor: 'No Logrado',
        rango: '< 10.00 pts',
        badgeClass: 'bg-danger text-white',
        alertClass: 'alert-danger border-danger',
    };
}
