import './bootstrap';
import './ordenamiento-tablas';

/**
 * Helper global de copiado al portapapeles con fallback compatible con HTTP/LAN offline.
 * Devuelve Promise<boolean> indicando si el texto se copió correctamente.
 */
window.copiarAlPortapapeles = async function (texto) {
    const valor = String(texto ?? '');
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(valor);
            return true;
        } catch {
            // Continuar al fallback legacy
        }
    }

    try {
        const area = document.createElement('textarea');
        area.value = valor;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.top = '-9999px';
        area.style.left = '-9999px';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(area);
        return Boolean(ok);
    } catch {
        return false;
    }
};
