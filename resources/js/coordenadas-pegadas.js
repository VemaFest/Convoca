// Mejora progresiva del formulario de sede: mientras se pegan las coordenadas o un enlace de Google Maps, se llenan
// latitud y longitud. Sin JavaScript no hace falta: el servidor parte lo pegado al enviar
// (`App\Support\CoordenadasPegadas`, que es la regla; esto la imita).
//
// Los eventos se escuchan en el documento porque el formulario puede aparecer después, dentro del diálogo.

const NUMERO = '(-?\\d{1,3}(?:\\.\\d+)?)';
const PAR_SUELTO = /^(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)$/;
const HOST_DE_MAPS = /^(www\.|maps\.)?google\.(com(\.[a-z]{2})?|co\.[a-z]{2}|[a-z]{2})$/i;

const par = grupos => (grupos ? { latitud: grupos[1], longitud: grupos[2] } : null);

export function partir(entrada) {
    const texto = entrada.trim();
    const suelto = texto.match(PAR_SUELTO);
    if (suelto) return par(suelto);

    let url;
    let ruta;
    try {
        url = new URL(/^https?:\/\//i.test(texto) ? texto : `https://${texto}`);
        ruta = decodeURIComponent(url.pathname);
    } catch {
        return null;
    }
    if (!HOST_DE_MAPS.test(url.hostname)) return null;

    // En un enlace de lugar, `!3d…!4d…` es el marcador; `@…` es solo el centro de la vista. Manda el marcador.
    const marcadores = [...ruta.matchAll(new RegExp(`!3d${NUMERO}!4d${NUMERO}`, 'g'))];
    if (marcadores.length) return par(marcadores.at(-1));

    for (const clave of ['q', 'query']) {
        const consulta = url.searchParams.get(clave)?.match(new RegExp(`^\\s*${NUMERO}\\s*,\\s*${NUMERO}\\s*$`));
        if (consulta) return par(consulta);
    }

    return par(ruta.match(new RegExp(`/@${NUMERO},${NUMERO}(?=[,/]|$)`)));
}

/** El nombre del lugar que trae un enlace de Google Maps, o null. La regla es `CoordenadasPegadas::nombre`. */
export function nombreDeEnlace(entrada) {
    const texto = entrada.trim();
    try {
        const url = new URL(/^https?:\/\//i.test(texto) ? texto : `https://${texto}`);
        const lugar = url.pathname.match(/^\/maps\/place\/([^/@]+)/);
        if (!HOST_DE_MAPS.test(url.hostname) || !lugar) return null;

        const nombre = decodeURIComponent(lugar[1].replace(/\+/g, ' ')).trim();

        return !nombre || nombre.includes('°') || PAR_SUELTO.test(nombre) ? null : nombre;
    } catch {
        return null;
    }
}

export function iniciarCoordenadasPegadas() {
    document.addEventListener('input', evento => {
        const campo = evento.target;
        if (!(campo instanceof HTMLInputElement)) return;

        // En cuanto una coordenada se toca a mano, los dos campos dejan de seguir a lo pegado.
        if (campo.matches('[data-coordenada]')) {
            campo.dataset.tocado = '1';
            return;
        }
        if (!campo.matches('[data-coordenadas-pegadas]')) return;

        const destinos = [...(campo.form?.querySelectorAll('[data-coordenada]') ?? [])];
        if (destinos.length !== 2 || destinos.some(destino => destino.dataset.tocado)) return;

        // Un formulario que volvió con errores puede traer coordenadas escritas a mano: solo se sigue a lo pegado si
        // cada campo está vacío, tiene lo guardado, o lo que este archivo (o lo pegado que venía) propuso.
        const anterior = partir(campo.defaultValue);
        const propuestas = destinos.every(destino =>
            ['', destino.dataset.guardado, destino.dataset.escrito, anterior?.[destino.dataset.coordenada]].includes(destino.value));
        if (!propuestas) return;

        const nuevo = partir(campo.value);
        destinos.forEach(destino => {
            // Si lo pegado no se entiende, vuelve lo guardado: así el servidor ve lo pegado y explica qué hacer.
            destino.value = nuevo ? nuevo[destino.dataset.coordenada] : destino.dataset.guardado;
            destino.dataset.escrito = destino.value;
        });
    });
}
