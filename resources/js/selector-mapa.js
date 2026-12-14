// Mejora progresiva del formulario de sede: marcar la ubicación en un mapa de OpenStreetMap, que llena latitud y
// longitud. Sin JavaScript no aparece: quedan los campos y el pegado de coordenadas.
//
// Leaflet y las teselas se piden recién al abrir el mapa. Los eventos se escuchan en el documento porque el formulario
// puede aparecer después, dentro del diálogo.

const HONDURAS = [14.8, -86.6];
const TESELAS = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATRIBUCION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

const mapas = new WeakMap(); // lienzo → { mapa, seguirCampos }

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

    const marcar = donde => {
        const { lat, lng } = donde.wrap();
        [['latitud', lat], ['longitud', lng]].forEach(([cual, valor]) => {
            const campo = campoDe(formulario, cual);
            campo.value = valor.toFixed(6); // La precisión de la columna.
            campo.dataset.escrito = campo.value; // Lo pegado después puede seguir reemplazándolo.
        });
        mostrar([lat, lng]);
    };

    mapa.on('click', evento => marcar(evento.latlng));
    // Con teclado: las flechas mueven el mapa y Enter marca el centro.
    mapa.on('keypress', evento => {
        if (evento.originalEvent.key === 'Enter' && evento.originalEvent.target === lienzo) marcar(mapa.getCenter());
    });

    return {
        mapa,
        seguirCampos: () => {
            const punto = puntoDe(formulario);
            mostrar(punto);
            if (punto) mapa.setView(punto, Math.max(mapa.getZoom(), 16));
        },
    };
}

export function iniciarSelectorMapa() {
    document.addEventListener('click', async evento => {
        const boton = evento.target.closest('[data-mapa-abrir]');
        if (!boton) return;

        const zona = boton.closest('[data-mapa-zona]');
        const panel = zona.querySelector('[data-mapa-panel]');
        const lienzo = zona.querySelector('[data-mapa-lienzo]');
        const abrir = panel.hidden;

        panel.hidden = !abrir;
        boton.setAttribute('aria-expanded', String(abrir));
        boton.textContent = abrir ? 'Cerrar el mapa' : 'Elegir en el mapa';
        if (!abrir) return;

        if (mapas.has(lienzo)) {
            mapas.get(lienzo)?.mapa.invalidateSize();
            mapas.get(lienzo)?.seguirCampos();

            return;
        }

        mapas.set(lienzo, null); // Mientras carga, un segundo clic no crea otro.
        try {
            mapas.set(lienzo, await crear(lienzo, boton.form));
        } catch {
            mapas.delete(lienzo);
            zona.querySelector('[data-mapa-aviso]').textContent = 'No se pudo abrir el mapa. Pegá las coordenadas o escribilas.';
        }
    });

    // Escribir o pegar coordenadas mueve el marcador. Se registra después de `coordenadas-pegadas`, que es la que llena.
    document.addEventListener('input', evento => {
        const campo = evento.target;
        if (!(campo instanceof HTMLInputElement) || !campo.matches('[data-coordenada], [data-coordenadas-pegadas]')) return;

        const lienzo = campo.form?.querySelector('[data-mapa-lienzo]');
        if (lienzo) mapas.get(lienzo)?.seguirCampos();
    });
}
