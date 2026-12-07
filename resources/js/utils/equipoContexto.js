/**
 * Helpers compartidos para mostrar contexto claro de un equipo en vistas de Profesor
 * (código oficial, sección, título corto del proyecto y nombre del líder).
 */

export function obtenerLiderEquipo(equipo) {
    if (!equipo) return 'Sin líder';
    const integrantes = Array.isArray(equipo.integrantes) ? equipo.integrantes : [];
    const lider = integrantes.find((i) => i?.ein_es_lider) || integrantes[0];
    const u = lider?.usuario;
    if (!u) return 'Sin líder';
    const nombre = `${u.usu_primer_nombre || ''} ${u.usu_primer_apellido || ''}`.trim();
    return nombre || 'Sin líder';
}

export function tituloCortoEquipo(equipo, max = 48) {
    const tit = String(equipo?.equ_titulo || 'Proyecto Sociotecnológico').trim();
    if (tit.length <= max) return tit;
    return tit.substring(0, max - 1).trimEnd() + '…';
}

export function obtenerCodigoSeccion(equipo, secciones = []) {
    if (equipo?.seccion?.sec_codigo) return equipo.seccion.sec_codigo;
    const sec = (secciones || []).find((s) => String(s.sec_id) === String(equipo?.equ_id_sec));
    return sec?.sec_codigo || '—';
}

export function opcionesEquiposPorSeccion(equipos = [], filtroSeccion = '', secciones = []) {
    const filtrados = filtroSeccion
        ? (equipos || []).filter((eq) => String(eq.equ_id_sec) === String(filtroSeccion))
        : (equipos || []);

    return [
        { value: '', label: filtroSeccion ? 'Todos los equipos de la sección' : 'Todos los equipos' },
        ...filtrados.map((eq) => ({
            value: eq.equ_id,
            label: `${eq.equ_codigo} — ${tituloCortoEquipo(eq, 32)}`,
            sublabel: `Sec. ${obtenerCodigoSeccion(eq, secciones)} · Líder: ${obtenerLiderEquipo(eq)}`,
        })),
    ];
}
