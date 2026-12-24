/**
 * Motor universal de ordenamiento inteligente en cliente para tablas HTML estáticas.
 *
 * Complementa el ordenamiento SQL en servidor (<x-th-ordenable data-server-sort="true">)
 * habilitando ordenamiento instantáneo por nombre, fecha, precio, cantidad, código,
 * porcentaje y moneda en tablas HTML estáticas fuera de componentes Livewire.
 *
 * - 100% offline (compilado por Vite).
 * - Excluye tablas dentro de componentes Livewire ([wire\:id]) para evitar desincronizar
 *   marcadores de morphing y wire:key en re-renders.
 * - Respeta <tfoot>, filas vacías (colspan) y tablas con inputs editables.
 */

const COLLATOR_ES = new Intl.Collator('es', { numeric: true, sensitivity: 'base' });

const CABECERAS_NO_ORDENABLES = new Set([
    '',
    'accion',
    'acciones',
    'quitar',
    'eliminar',
    'detalle',
    'detalles',
    'inspeccion',
    'recibos',
    'reposicion',
    'opciones',
    'ver',
]);

const SELECTOR_IMPRESION_EXCLUIDA = '#seccion-impresion-pos, #seccion-impresion-cierre, [data-no-sort="true"]';
const SELECTOR_INPUT_EDITABLE = 'input:not([type="hidden"]):not([readonly]):not([disabled]), select:not([disabled]), textarea:not([readonly]):not([disabled])';

function normalizarCabecera(texto) {
    return (texto || '')
        .replace(/[▲▼⇅]/g, '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^\p{L}\p{N}#%]/gu, ' ')
        .trim()
        .replace(/\s+/g, ' ')
        .toLowerCase();
}

function limpiarTextoCelda(td) {
    if (!td) return '';
    if (td.dataset && td.dataset.sortValue !== undefined) {
        return String(td.dataset.sortValue).trim();
    }

    const raw = (typeof td.innerText === 'string' && td.innerText.trim() !== '')
        ? td.innerText
        : (td.textContent || '');

    // En celdas multilínea (ej. USD arriba / Bs. abajo o Fecha arriba / Hora cierre abajo),
    // usar la primera línea significativa como clave principal de ordenamiento.
    const lineas = raw
        .split(/\r?\n/)
        .map((l) => l.trim())
        .filter((l) => l !== '');

    const principal = lineas.length > 0 ? lineas[0] : '';

    // Eliminar emojis o símbolos decorativos iniciales (👤, 📦, 🛡️, ⚠️, etc.)
    return principal
        .replace(/^[\p{Extended_Pictographic}\uFE0F\u200D•·|]+\s*/gu, '')
        .trim();
}

function parseFecha(str) {
    if (!str) return null;

    // Formato DD/MM/YYYY con hora opcional 24h o 12h AM/PM
    const mDmy = str.match(
        /^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM|a\.?\s*m\.?|p\.?\s*m\.?)?)?$/i
    );
    if (mDmy) {
        const dia = parseInt(mDmy[1], 10);
        const mes = parseInt(mDmy[2], 10);
        const anio = parseInt(mDmy[3], 10);
        if (mes < 1 || mes > 12 || dia < 1 || dia > 31) return null;

        let hora = mDmy[4] !== undefined ? parseInt(mDmy[4], 10) : 0;
        const min = mDmy[5] !== undefined ? parseInt(mDmy[5], 10) : 0;
        const seg = mDmy[6] !== undefined ? parseInt(mDmy[6], 10) : 0;
        const ampm = mDmy[7] ? mDmy[7].replace(/[\s.]/g, '').toUpperCase() : null;

        if (ampm === 'PM' && hora < 12) hora += 12;
        if (ampm === 'AM' && hora === 12) hora = 0;

        return Date.UTC(anio, mes - 1, dia, hora, min, seg);
    }

    // Formato ISO YYYY-MM-DD con hora opcional
    const mIso = str.match(
        /^(\d{4})-(\d{1,2})-(\d{1,2})(?:[T\s](\d{1,2}):(\d{2})(?::(\d{2}))?)?$/
    );
    if (mIso) {
        const anio = parseInt(mIso[1], 10);
        const mes = parseInt(mIso[2], 10);
        const dia = parseInt(mIso[3], 10);
        if (mes < 1 || mes > 12 || dia < 1 || dia > 31) return null;

        const hora = mIso[4] !== undefined ? parseInt(mIso[4], 10) : 0;
        const min = mIso[5] !== undefined ? parseInt(mIso[5], 10) : 0;
        const seg = mIso[6] !== undefined ? parseInt(mIso[6], 10) : 0;

        return Date.UTC(anio, mes - 1, dia, hora, min, seg);
    }

    return null;
}

function parseNumero(str) {
    if (!str) return null;

    const limpioBase = str.trim();
    if (/^[-—–]+$/.test(limpioBase) || /^cuadrado$/i.test(limpioBase)) {
        return { kind: 'zero', value: 0 };
    }

    // Evitar confundir direcciones IPv4 con números
    if (/^\d{1,3}(?:\.\d{1,3}){3}$/.test(limpioBase)) {
        return null;
    }

    // Extraer posibles prefijos fiscales tipo "(G) 16%" o "(E) 0%" y símbolos de moneda/unidades
    let s = limpioBase
        .replace(/^\([A-Z]\)\s*/i, '')
        .replace(/^(?:bs\.?|ves|usd|eur|us\$|\$|€|#)\s*/i, '')
        .replace(/\s*(?:bs\.?|ves|usd|eur|\$|€|%|und\.?|unid\.?|kg\.?|g\.?|gr\.?|lt\.?|l\.?|ml\.?|m\.?|cm\.?|cajas?|paq\.?|platos?|porciones?|d[ií]as?|hrs?|h|⚠️)\s*$/i, '')
        .replace(/\s+/g, '')
        .trim();

    // Soportar signo antes de símbolo de moneda (ej. "-Bs. 150.00" o "+$25.00")
    s = s.replace(/^([+-])(?:bs\.?|ves|usd|eur|\$|€)/i, '$1');

    if (!/^[+-]?\d[\d.,]*$/.test(s)) {
        return null;
    }

    const tienePunto = s.includes('.');
    const tieneComa = s.includes(',');

    let normalizado = s;

    if (tienePunto && tieneComa) {
        if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
            // Formato venezolano/europeo: 1.234,56
            normalizado = s.replace(/\./g, '').replace(',', '.');
        } else {
            // Formato anglosajón: 1,234.56
            normalizado = s.replace(/,/g, '');
        }
    } else if (tieneComa) {
        const partes = s.split(',');
        if (partes.length > 2) {
            normalizado = s.replace(/,/g, '');
        } else if (partes[1].length === 3 && !/^[+-]?0$/.test(partes[0])) {
            normalizado = s.replace(/,/g, '');
        } else {
            normalizado = s.replace(',', '.');
        }
    } else if (tienePunto) {
        const partes = s.split('.');
        if (partes.length > 2) {
            // Múltiples puntos como separador de miles (ej. 1.234.567)
            const todosGruposDeTres = partes.slice(1).every((p) => p.length === 3);
            if (!todosGruposDeTres) {
                // Probablemente código contable jerárquico (ej. 1.1.01) -> ordenar como texto natural
                return null;
            }
            normalizado = s.replace(/\./g, '');
        }
    }

    const num = Number(normalizado);
    if (!Number.isFinite(num)) return null;

    return { kind: 'number', value: num };
}

function esTablaOrdenableEnCliente(tabla) {
    if (!tabla || tabla.tagName !== 'TABLE') return false;
    if (tabla.closest(SELECTOR_IMPRESION_EXCLUIDA)) return false;

    // No mutar orden del DOM dentro de componentes Livewire activos (evita conflictos de morph/wire:key)
    if (tabla.closest('[wire\\:id]')) return false;

    const thead = tabla.tHead;
    const tbody = tabla.tBodies && tabla.tBodies[0];
    if (!thead || !tbody) return false;

    // Si la tabla ya utiliza ordenamiento SQL en servidor, no mezclar ordenamiento cliente
    if (thead.querySelector('th[data-server-sort="true"]')) return false;

    // Evitar reordenar tablas con formularios o inputs editables en tbody (POS, compras, asientos)
    if (tbody.querySelector(SELECTOR_INPUT_EDITABLE)) return false;

    const filasCabecera = thead.rows;
    if (!filasCabecera || filasCabecera.length === 0) return false;

    // Solo columnas 1:1 sin agrupaciones colspan en la fila activa del encabezado
    const filaTh = filasCabecera[filasCabecera.length - 1];
    for (const celda of filaTh.cells) {
        if (celda.colSpan > 1) return false;
    }

    return true;
}

function esCabeceraOrdenable(th) {
    if (!th || th.tagName !== 'TH') return false;
    if (th.hasAttribute('data-no-sort') || th.getAttribute('data-server-sort') === 'true') return false;
    if (th.colSpan > 1 || th.rowSpan > 1) return false;
    if (th.querySelector('input, select, a')) return false;

    const textoNorm = normalizarCabecera(th.textContent);
    if (CABECERAS_NO_ORDENABLES.has(textoNorm)) return false;

    return true;
}

function asegurarIconoOrden(th) {
    let icono = th.querySelector(':scope > .erp-sort-icon, .erp-sort-icon');
    if (!icono) {
        icono = document.createElement('span');
        icono.className = 'erp-sort-icon no-print';
        icono.setAttribute('aria-hidden', 'true');
        icono.textContent = '⇅';
        th.appendChild(icono);
    }
    return icono;
}

function decorarTabla(tabla) {
    if (!esTablaOrdenableEnCliente(tabla)) return;

    const filaTh = tabla.tHead.rows[tabla.tHead.rows.length - 1];
    Array.from(filaTh.cells).forEach((th, index) => {
        if (!esCabeceraOrdenable(th)) return;

        th.setAttribute('data-client-sort', 'true');
        th.setAttribute('data-sort-col', String(index));
        th.classList.add('erp-sort-th');

        if (!th.hasAttribute('aria-sort')) {
            th.setAttribute('aria-sort', 'none');
        }
        if (!th.hasAttribute('tabindex')) {
            th.setAttribute('tabindex', '0');
        }
        if (!th.hasAttribute('title')) {
            const nombreCol = (th.textContent || '').replace(/[▲▼⇅]/g, '').trim();
            th.setAttribute('title', `Ordenar por ${nombreCol}`);
        }

        asegurarIconoOrden(th);
    });
}

function ordenarTablaPorColumna(tabla, th) {
    const tbody = tabla.tBodies && tabla.tBodies[0];
    if (!tbody) return;

    // Re-validar por si aparecieron inputs dinámicamente
    if (tbody.querySelector(SELECTOR_INPUT_EDITABLE)) return;

    const colIdx = parseInt(th.getAttribute('data-sort-col') || '-1', 10);
    if (colIdx < 0) return;

    const dirActual = th.getAttribute('data-sort-dir');
    const nuevaDir = dirActual === 'asc' ? 'desc' : 'asc';
    const mult = nuevaDir === 'asc' ? 1 : -1;

    // Separar filas de datos ordenables de posibles filas de estado vacío (colspan)
    const todasFilas = Array.from(tbody.rows);
    const filasOrdenables = [];
    const filasFijas = [];

    todasFilas.forEach((tr, idxOriginal) => {
        const esFilaVacia = tr.cells.length === 1 && tr.cells[0].colSpan > 1;
        if (esFilaVacia || tr.cells.length <= colIdx) {
            filasFijas.push(tr);
            return;
        }
        const texto = limpiarTextoCelda(tr.cells[colIdx]);
        filasOrdenables.push({
            tr,
            idxOriginal,
            texto,
            fecha: parseFecha(texto),
            numero: parseNumero(texto),
        });
    });

    if (filasOrdenables.length <= 1) {
        actualizarIndicadoresCabecera(tabla, th, nuevaDir);
        return;
    }

    // Determinar tipo predominante de la columna (tolerante a filas con "N/A", "Pendiente" o "-")
    const conValorSignificativo = filasOrdenables.filter(
        (f) => f.texto !== '' && !/^([-—–]+|n\/a|s\/n)$/i.test(f.texto)
    );
    const totalSignificativos = conValorSignificativo.length;
    const totalFechas = conValorSignificativo.filter((f) => f.fecha !== null).length;
    const totalNumerosReales = conValorSignificativo.filter((f) => f.numero !== null && f.numero.kind === 'number').length;

    let tipo = 'texto';
    if (totalSignificativos > 0 && totalFechas / totalSignificativos >= 0.7) {
        tipo = 'fecha';
    } else if (totalSignificativos > 0 && totalNumerosReales / totalSignificativos >= 0.7) {
        tipo = 'numero';
    }

    filasOrdenables.sort((a, b) => {
        const aVacio = a.texto === '' || /^(n\/a|s\/n)$/i.test(a.texto);
        const bVacio = b.texto === '' || /^(n\/a|s\/n)$/i.test(b.texto);
        if (aVacio && bVacio) return a.idxOriginal - b.idxOriginal;
        if (aVacio) return 1;
        if (bVacio) return -1;

        let cmp = 0;
        if (tipo === 'fecha') {
            if (a.fecha === null && b.fecha === null) {
                cmp = COLLATOR_ES.compare(a.texto, b.texto);
            } else if (a.fecha === null) {
                return 1;
            } else if (b.fecha === null) {
                return -1;
            } else {
                cmp = a.fecha - b.fecha;
            }
        } else if (tipo === 'numero') {
            const aNum = a.numero ? a.numero.value : null;
            const bNum = b.numero ? b.numero.value : null;
            if (aNum === null && bNum === null) {
                cmp = COLLATOR_ES.compare(a.texto, b.texto);
            } else if (aNum === null) {
                return 1;
            } else if (bNum === null) {
                return -1;
            } else {
                cmp = aNum - bNum;
            }
        } else {
            cmp = COLLATOR_ES.compare(a.texto, b.texto);
        }

        if (cmp === 0) {
            return a.idxOriginal - b.idxOriginal;
        }

        return cmp * mult;
    });

    const fragment = document.createDocumentFragment();
    filasOrdenables.forEach((item) => fragment.appendChild(item.tr));
    filasFijas.forEach((tr) => fragment.appendChild(tr));
    tbody.appendChild(fragment);

    actualizarIndicadoresCabecera(tabla, th, nuevaDir);
}

function actualizarIndicadoresCabecera(tabla, thActivo, direccion) {
    const filaTh = tabla.tHead.rows[tabla.tHead.rows.length - 1];
    Array.from(filaTh.cells).forEach((celda) => {
        if (celda.getAttribute('data-client-sort') !== 'true') return;

        const icono = asegurarIconoOrden(celda);
        if (celda === thActivo) {
            celda.setAttribute('data-sort-dir', direccion);
            celda.setAttribute('aria-sort', direccion === 'asc' ? 'ascending' : 'descending');
            celda.classList.add('erp-sort-active');
            icono.textContent = direccion === 'asc' ? '▲' : '▼';
        } else {
            celda.removeAttribute('data-sort-dir');
            celda.setAttribute('aria-sort', 'none');
            celda.classList.remove('erp-sort-active');
            icono.textContent = '⇅';
        }
    });
}

let timerDecoracion = null;

export function inicializarTablasOrdenables(raiz = document) {
    const tablas = raiz.querySelectorAll ? raiz.querySelectorAll('table') : [];
    tablas.forEach((tabla) => decorarTabla(tabla));
}

function programarDecoracion() {
    if (timerDecoracion) {
        clearTimeout(timerDecoracion);
    }
    timerDecoracion = setTimeout(() => {
        timerDecoracion = null;
        inicializarTablasOrdenables(document);
    }, 80);
}

if (typeof window !== 'undefined' && !window.__erpOrdenamientoTablasRegistrado) {
    window.__erpOrdenamientoTablasRegistrado = true;

    // Delegación de eventos: sobrevive a cualquier morph de Livewire 3 sin fugas de memoria
    document.addEventListener('click', (event) => {
        const th = event.target?.closest?.('th[data-client-sort="true"]');
        if (!th) return;

        // No interceptar clics sobre botones auxiliares embebidos (ej. botón glosario 🔍)
        if (event.target.closest('button, a, input, select')) return;

        const tabla = th.closest('table');
        if (!tabla) return;

        ordenarTablaPorColumna(tabla, th);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        const th = event.target?.closest?.('th[data-client-sort="true"]');
        if (!th || event.target !== th) return;

        event.preventDefault();
        const tabla = th.closest('table');
        if (tabla) {
            ordenarTablaPorColumna(tabla, th);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => inicializarTablasOrdenables(document));
    } else {
        inicializarTablasOrdenables(document);
    }

    document.addEventListener('livewire:navigated', () => inicializarTablasOrdenables(document));

    // Observar documentElement para sobrevivir reemplazos completos de body (ej. wire:navigate)
    const iniciarObservador = () => {
        if (!document.documentElement || typeof MutationObserver === 'undefined') return;
        const observer = new MutationObserver((mutaciones) => {
            for (const m of mutaciones) {
                if (m.addedNodes && m.addedNodes.length > 0) {
                    for (const nodo of m.addedNodes) {
                        if (nodo.nodeType !== 1) continue;
                        if (nodo.classList?.contains('erp-sort-icon')) continue;
                        if (nodo.tagName === 'TABLE' || nodo.tagName === 'TR' || nodo.querySelector?.('table')) {
                            programarDecoracion();
                            return;
                        }
                    }
                }
            }
        });
        observer.observe(document.documentElement, { childList: true, subtree: true });
    };

    if (document.documentElement) {
        iniciarObservador();
    } else {
        document.addEventListener('DOMContentLoaded', iniciarObservador);
    }
}
