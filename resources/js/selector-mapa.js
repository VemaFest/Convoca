// Mejora progresiva del formulario de sede: buscar el lugar por su nombre o marcarlo en un mapa de OpenStreetMap, que
// llena dirección, latitud y longitud. Sin JavaScript no aparece: quedan los campos y el pegado de coordenadas.
//
// La búsqueda va a Nominatim (el buscador de OpenStreetMap). Sus reglas de uso prohíben sugerir mientras se escribe y
// piden como mucho una consulta por segundo: se busca solo con Enter o con el botón.
//
// Leaflet y las teselas se piden recién al abrir el mapa. Los eventos se escuchan en el documento porque el formulario
// puede aparecer después, dentro del diálogo.

import { nombreDeEnlace, partir } from './coordenadas-pegadas';

const HONDURAS = [14.8, -86.6];
const TESELAS = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATRIBUCION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

const NOMINATIM = 'https://nominatim.openstreetmap.org';
// Honduras primero, sin excluir lo demás.
const PREFERENCIA = '-89.4,16.6,-83.1,12.9';

const mapas = new WeakMap(); // lienzo → { mapa, seguirCampos, irA }
let ultimaConsulta = 0;

async function consultar(ruta, parametros) {
    const falta = ultimaConsulta + 1100 - Date.now();
    ultimaConsulta = Date.now() + Math.max(falta, 0);
    if (falta > 0) await new Promise(listo => setTimeout(listo, falta));

    const respuesta = await fetch(`${NOMINATIM}/${ruta}?${new URLSearchParams({ format: 'jsonv2', 'accept-language': 'es', ...parametros })}`);
    if (!respuesta.ok) throw new Error(`Nominatim respondió ${respuesta.status}`);

    return respuesta.json();
}

/**
 * Escribe en un campo sin pisar lo que la persona redactó: solo si está vacío o tiene lo que este archivo puso. Elegir
 * un lugar (un resultado de la búsqueda o un enlace pegado) es una decisión explícita y ahí sí reemplaza (`siempre`).
 */
function proponer(campo, valor, siempre = false) {
    if (!campo || !valor || (!siempre && campo.value !== '' && campo.value !== campo.dataset.escrito)) return;
    campo.value = valor.slice(0, campo.maxLength > 0 ? campo.maxLength : undefined);
    campo.dataset.escrito = campo.value;
}

const campoDe = (formulario, cual) => formulario.querySelector(`[data-coordenada="${cual}"]`);

/** El punto que dicen los campos, o null si están incompletos o no son coordenadas. */
function puntoDe(formulario) {
    const [latitud, longitud] = ['latitud', 'longitud'].map(cual => campoDe(formulario, cual)?.value.trim() ?? '');
    const punto = [Number(latitud), Number(longitud)];

    return latitud && longitud && Math.abs(punto[0]) <= 90 && Math.abs(punto[1]) <= 180 ? punto : null;
}

async function crear(lienzo, formulario) {
    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    const inicial = puntoDe(formulario);
    const mapa = L.map(lienzo).setView(inicial ?? HONDURAS, inicial ? 16 : 7);
    L.tileLayer(TESELAS, { maxZoom: 19, attribution: ATRIBUCION }).addTo(mapa);

    // Un círculo y no el pin de Leaflet, que depende de imágenes. El color sale de app.css.
    const marcador = L.circleMarker(HONDURAS, { radius: 9, className: 'marcador-sede', interactive: false });
    const mostrar = punto => (punto ? marcador.setLatLng(punto).addTo(mapa) : marcador.remove());
    mostrar(inicial);

    const ponerPunto = (lat, lng) => {
        [['latitud', lat], ['longitud', lng]].forEach(([cual, valor]) => {
            const campo = campoDe(formulario, cual);
            campo.value = valor.toFixed(6); // La precisión de la columna.
            campo.dataset.escrito = campo.value; // Lo pegado después puede seguir reemplazándolo.
        });
        mostrar([lat, lng]);
    };

    // Al marcar a mano se averigua la dirección del punto. Si falla, quedan las coordenadas, que es lo principal.
    let marca = 0;
    const marcar = async donde => {
        const { lat, lng } = donde.wrap();
        ponerPunto(lat, lng);
        const esta = ++marca;
        try {
            const lugar = await consultar('reverse', { lat: lat.toFixed(6), lon: lng.toFixed(6) });
            if (esta === marca) proponer(formulario.querySelector('[name="direccion"]'), lugar.display_name);
        } catch {
            // Sin dirección.
        }
    };

    mapa.on('click', evento => marcar(evento.latlng));
    // Con teclado: las flechas mueven el mapa y Enter marca el centro.
    mapa.on('keypress', evento => {
        if (evento.originalEvent.key === 'Enter' && evento.originalEvent.target === lienzo) marcar(mapa.getCenter());
    });

    return {
        mapa,
        irA: (lat, lng) => {
            marca++; // Una dirección pedida por un clic anterior ya no vale.
            ponerPunto(lat, lng);
            mapa.setView([lat, lng], 17);
        },
        seguirCampos: () => {
            const punto = puntoDe(formulario);
            mostrar(punto);
            if (punto) mapa.setView(punto, Math.max(mapa.getZoom(), 16));
        },
    };
}

async function buscar(zona) {
    const texto = zona.querySelector('[data-mapa-busqueda]').value.trim();
    const lista = zona.querySelector('[data-mapa-resultados]');
    const estado = zona.querySelector('[data-mapa-estado]');
    const boton = zona.querySelector('[data-mapa-buscar]');
    if (!texto || boton.disabled) return;

    boton.disabled = true;
    lista.replaceChildren();
    estado.textContent = 'Buscando…';
    try {
        const lugares = await consultar('search', { q: texto, limit: 5, viewbox: PREFERENCIA });
        estado.textContent = lugares.length
            ? 'Elegí el lugar de la lista.'
            : 'No encontré ese lugar. Probá agregando la ciudad, o tocá el punto en el mapa.';
        lista.replaceChildren(...lugares.map(lugar => {
            const opcion = document.createElement('button');
            opcion.type = 'button';
            opcion.className = 'resultado-lugar';
            opcion.textContent = lugar.display_name; // Texto de un servicio externo: nunca como HTML.
            opcion.addEventListener('click', async () => {
                const formulario = boton.form;
                lista.replaceChildren();
                proponer(formulario.querySelector('[name="direccion"]'), lugar.display_name, true);
                // Un resultado sin nombre propio (una dirección) usa su primer tramo.
                proponer(formulario.querySelector('[name="nombre_sede"]'), lugar.name || lugar.display_name.split(',')[0], true);
                (await abrirMapa(zona))?.irA(Number(lugar.lat), Number(lugar.lon));
                estado.textContent = 'Listo: quedaron el nombre, la dirección y el punto. Si hace falta, tocá el mapa para ajustarlo.';
            });
            const item = document.createElement('li');
            item.append(opcion);

            return item;
        }));
    } catch {
        estado.textContent = 'No se pudo buscar ahora. Tocá el punto en el mapa o escribí la dirección.';
    } finally {
        boton.disabled = false;
    }
}

/** Abre el panel del mapa (lo crea la primera vez) y devuelve su instancia, o null si no se pudo. */
async function abrirMapa(zona) {
    const boton = zona.querySelector('[data-mapa-abrir]');
    const lienzo = zona.querySelector('[data-mapa-lienzo]');
    zona.querySelector('[data-mapa-panel]').hidden = false;
    boton.setAttribute('aria-expanded', 'true');
    boton.textContent = 'Cerrar el mapa';

    if (mapas.has(lienzo)) {
        const listo = await mapas.get(lienzo);
        listo?.mapa.invalidateSize();
        listo?.seguirCampos();

        return listo;
    }

    // Se guarda la promesa: una segunda llamada mientras carga espera a la misma.
    const cargando = crear(lienzo, boton.form).catch(() => {
        mapas.delete(lienzo);
        zona.querySelector('[data-mapa-aviso]').textContent = 'No se pudo abrir el mapa. Pegá las coordenadas o escribilas.';

        return null;
    });
    mapas.set(lienzo, cargando);
    const instancia = await cargando;
    if (instancia) mapas.set(lienzo, instancia);

    return instancia;
}

/** Lo pegado ya llenó latitud y longitud (`coordenadas-pegadas.js`): acá se completan el nombre y la dirección. */
let esperaDePegado;
function completarLoPegado(campo) {
    const formulario = campo.form;
    const punto = partir(campo.value);
    clearTimeout(esperaDePegado);
    if (!punto) return;

    proponer(formulario.querySelector('[name="nombre_sede"]'), nombreDeEnlace(campo.value), true);
    esperaDePegado = setTimeout(async () => {
        // Si las coordenadas se tocaron a mano, lo pegado ya no manda.
        if (campoDe(formulario, 'latitud').value !== punto.latitud || campoDe(formulario, 'longitud').value !== punto.longitud) return;
        try {
            const lugar = await consultar('reverse', { lat: punto.latitud, lon: punto.longitud });
            if (partir(campo.value)?.latitud === punto.latitud) proponer(formulario.querySelector('[name="direccion"]'), lugar.display_name);
        } catch {
            // Sin dirección.
        }
    }, 500);
}

export function iniciarSelectorMapa() {
    // El enlace a Google Maps lleva lo que se escribió en el buscador.
    document.addEventListener('input', evento => {
        if (!evento.target.matches?.('[data-mapa-busqueda]')) return;
        const enlace = evento.target.closest('[data-mapa-zona]').querySelector('[data-mapa-google]');
        enlace.href = `https://www.google.com/maps/search/?${new URLSearchParams({ api: '1', query: evento.target.value.trim() || 'Honduras' })}`;
    });

    // Enter en el buscador busca; no envía el formulario de la sede.
    document.addEventListener('keydown', evento => {
        if (evento.key !== 'Enter' || !evento.target.matches?.('[data-mapa-busqueda]')) return;
        evento.preventDefault();
        buscar(evento.target.closest('[data-mapa-zona]'));
    });
    document.addEventListener('click', evento => {
        const boton = evento.target.closest('[data-mapa-buscar]');
        if (boton) buscar(boton.closest('[data-mapa-zona]'));
    });

    document.addEventListener('click', evento => {
        const boton = evento.target.closest('[data-mapa-abrir]');
        if (!boton) return;

        const zona = boton.closest('[data-mapa-zona]');
        const panel = zona.querySelector('[data-mapa-panel]');
        if (panel.hidden) {
            abrirMapa(zona);

            return;
        }
        panel.hidden = true;
        boton.setAttribute('aria-expanded', 'false');
        boton.textContent = 'Elegir en el mapa';
    });

    // Escribir o pegar coordenadas mueve el marcador. Se registra después de `coordenadas-pegadas`, que es la que llena.
    document.addEventListener('input', evento => {
        const campo = evento.target;
        if (!(campo instanceof HTMLInputElement) || !campo.matches('[data-coordenada], [data-coordenadas-pegadas]')) return;

        const lienzo = campo.form?.querySelector('[data-mapa-lienzo]');
        if (campo.matches('[data-coordenadas-pegadas]')) completarLoPegado(campo);
        if (lienzo) mapas.get(lienzo)?.seguirCampos?.();
    });
}
