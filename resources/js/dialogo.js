// Mejora progresiva de los formularios: lo que sin JavaScript es una página, con JavaScript se abre en un <dialog>.
// El mismo patrón que `listado-dinamico.js` (isc305) usa en los listados: el servidor ya dibuja todo (App\Support\Dialogo),
// el JS solo pide el fragmento, lo muestra, envía el formulario y refresca la lista. No toca ni reemplaza a ese archivo.
//
// Contrato con el servidor (ver docs/diseno.md, «Formularios en diálogo»):
//   - Cualquier enlace con `data-dialogo` sigue teniendo un `href` real (la página). Se pide con la cabecera `X-Dialogo`,
//     cuyo valor es la ruta de esa misma pantalla, y el servidor responde solo el fragmento (`[data-dialogo-contenido]`).
//   - Enviar el formulario: 204 = guardó (el mensaje viaja en `X-Dialogo-Mensaje`); 422 = el mismo fragmento con sus errores;
//     200 con `X-Dialogo-Panel` = guardó y hay algo que mostrar una sola vez (las credenciales): se muestra y queda
//     retenido. Su única salida es el botón del panel: ni Esc ni «atrás» lo cierran, porque lo que muestra no se recupera.
//   - Cualquier otra cosa (redirección, sesión vencida, error) = se navega a la página, que sabe qué hacer.

const CABECERA = 'X-Dialogo';
const ENCABEZADOS = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' };

let dialogo = null; // el <dialog> abierto, si hay uno
let origen = null; // el enlace que lo abrió (para devolverle el foco)
let ocupado = false; // una petición en curso: evita abrir o enviar dos veces
let refrescarAlCerrar = false; // se guardó: al volver al listado hay que refrescar su región

const rutaDe = url => url.pathname + url.search;

function irALaPagina(url) {
    window.location.assign(url);
}

function enfocarPrimero() {
    const invalido = dialogo.querySelector('[aria-invalid="true"]');
    const primero = invalido ?? dialogo.querySelector('input:not([type="hidden"]), select, textarea');
    (primero ?? dialogo).focus({ preventScroll: true });
    // Dentro de un diálogo con scroll, enfocar no siempre deja el campo a la vista (sobre todo si el error está abajo): se
    // lo lleva al centro, para que quien corrige vea dónde está el primer problema.
    if (invalido) invalido.scrollIntoView({ block: 'center' });
}

// El formulario del diálogo y los filtros de la lista de atrás usan los mismos nombres de campo. Con el `id` repetido, la
// etiqueta, las anclas y los `aria-*` apuntan al primero de la página: el filtro. Se renombra solo lo que choca.
function separarIds() {
    const nuevos = new Map();
    dialogo.querySelectorAll('[id]').forEach(elemento => {
        const repetido = [...document.querySelectorAll(`[id="${CSS.escape(elemento.id)}"]`)].some(otro => !dialogo.contains(otro));
        if (!repetido) return;
        nuevos.set(elemento.id, `dialogo-${elemento.id}`);
        elemento.id = `dialogo-${elemento.id}`;
    });
    if (nuevos.size === 0) return;

    ['for', 'aria-describedby', 'aria-labelledby', 'aria-controls', 'data-copiar', 'list'].forEach(atributo => {
        dialogo.querySelectorAll(`[${atributo}]`).forEach(elemento => {
            elemento.setAttribute(atributo, elemento.getAttribute(atributo).split(' ').map(id => nuevos.get(id) ?? id).join(' '));
        });
    });
    dialogo.querySelectorAll('a[href^="#"]').forEach(enlace => {
        const nuevo = nuevos.get(enlace.getAttribute('href').slice(1));
        if (nuevo) enlace.setAttribute('href', `#${nuevo}`);
    });
}

function montar(html) {
    dialogo.querySelector('[data-dialogo-cuerpo]').innerHTML = html; // Parcial Blade de confianza del mismo origen.
    separarIds();
    dialogo.querySelector('[data-dialogo-aviso]')?.remove();
    enfocarPrimero();
}

// Una página sin lista (el detalle de un plan) no tiene región que refrescar: se lo avisa al servidor para que, tras el éxito,
// diga adónde ir en vez de dejar un detalle que ya no existe.
function sinLista() {
    return document.querySelector('[data-list-region]') ? {} : { 'X-Dialogo-Sin-Lista': '1' };
}

async function pedir(url, opciones = {}) {
    const respuesta = await fetch(url, {
        credentials: 'same-origin',
        ...opciones,
        headers: { ...ENCABEZADOS, [CABECERA]: dialogo?.dataset.pantalla ?? rutaDe(url), ...sinLista(), ...opciones.headers },
    });
    return respuesta;
}

// Una respuesta que no es un fragmento (redirección, sesión vencida, token vencido) se resuelve en la página.
function esFragmento(respuesta) {
    return !respuesta.redirected
        && ![401, 419].includes(respuesta.status)
        && (respuesta.ok || respuesta.status === 422)
        && respuesta.headers.get('content-type')?.includes('text/html');
}

async function abrir(enlace, empujar = true) {
    if (ocupado || dialogo) return;
    const url = new URL(enlace.href, window.location.href);
    if (url.origin !== window.location.origin) return irALaPagina(url);
    ocupado = true;
    try {
        const respuesta = await pedir(url);
        const html = esFragmento(respuesta) ? await respuesta.text() : '';
        if (!html.includes('data-dialogo-contenido')) return irALaPagina(url);

        dialogo = document.createElement('dialog');
        dialogo.className = 'dialogo';
        dialogo.setAttribute('aria-labelledby', 'dialogo-titulo');
        dialogo.dataset.pantalla = rutaDe(url);
        dialogo.innerHTML = '<div data-dialogo-cuerpo></div>';
        document.body.append(dialogo);
        origen = enlace;
        quitarMensaje();
        dialogo.showModal();
        montar(html);

        // La ruta real de la pantalla queda en la barra de direcciones: recargar abre la página, el enlace se comparte
        // y «atrás» cierra el diálogo en lugar de sacar del listado.
        if (empujar) window.history.pushState({ dialogo: true }, '', url);

        dialogo.addEventListener('cancel', alCancelar); // Esc
        dialogo.addEventListener('close', alCerrarElNavegador); // por si el navegador lo cierra sin pasar por `cancel`
        dialogo.addEventListener('keydown', alPulsar);
        dialogo.addEventListener('submit', alEnviar);
        dialogo.addEventListener('click', alHacerClic);
    } catch {
        irALaPagina(url);
    } finally {
        ocupado = false;
    }
}

// Quita el <dialog> del documento y devuelve el foco. No toca el historial: eso lo decide quien llama.
function retirar() {
    if (!dialogo) return;
    const volverA = origen;
    dialogo.close();
    dialogo.remove();
    dialogo = null;
    origen = null;
    if (volverA?.isConnected) volverA.focus();
    else document.querySelector(`[data-dialogo][href="${volverA?.getAttribute('href')}"]`)?.focus();
}

// Cerrar = volver atrás en el historial (deshace el pushState) y retirar el diálogo en el popstate que eso provoca.
// Si no hay estado de diálogo (se llegó recargando la pantalla), solo se retira.
function cerrar() {
    if (window.history.state?.dialogo) {
        window.history.back();
        return;
    }
    retirar();
    if (refrescarAlCerrar) {
        refrescarAlCerrar = false;
        window.dispatchEvent(new PopStateEvent('popstate', { state: null }));
    }
}

function retenido() {
    return dialogo?.dataset.retenido === '1';
}

// Lo que muestra el panel no se puede volver a pedir: se cierra solo con su botón (`data-dialogo-cerrar`).
function retener() {
    dialogo.dataset.retenido = '1';
    dialogo.setAttribute('closedby', 'none'); // donde el navegador lo entiende, ya no atiende Esc
}

function alCancelar(evento) {
    evento.preventDefault();
    if (!retenido()) cerrar();
}

function alPulsar(evento) {
    if (evento.key === 'Escape' && retenido()) evento.preventDefault();
}

// El navegador cerró el diálogo por su cuenta (una segunda pulsación de Esc no se puede cancelar): se sincroniza el historial.
function alCerrarElNavegador(evento) {
    if (evento.target !== dialogo) return;
    if (!retenido()) return cerrar();
    if (!dialogo.open) dialogo.showModal(); // retenido y el navegador lo cerró igual: se vuelve a abrir
}

function mostrarAviso(texto) {
    let aviso = dialogo.querySelector('[data-dialogo-aviso]');
    if (!aviso) {
        aviso = document.createElement('div');
        aviso.dataset.dialogoAviso = '';
        aviso.className = 'alert alert-danger mb-4';
        aviso.setAttribute('role', 'alert');
        dialogo.querySelector('[data-dialogo-cuerpo]').prepend(aviso);
    }
    aviso.textContent = texto;
}

function quitarMensaje() {
    document.querySelector('[data-dialogo-mensaje]')?.remove();
}

// El mensaje de éxito se ve donde se vería el aviso flash de la página (arriba del contenido) y con las mismas clases.
function mostrarMensaje(respuesta) {
    const texto = respuesta.headers.get('X-Dialogo-Mensaje');
    if (!texto) return;
    const aviso = document.createElement('div');
    aviso.dataset.dialogoMensaje = '';
    const tipo = respuesta.headers.get('X-Dialogo-Tipo');
    aviso.className = { aviso: 'alert alert-warning mb-4', error: 'alert alert-danger mb-4' }[tipo] ?? 'alert alert-success mb-4';
    aviso.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
    aviso.textContent = decodeURIComponent(texto);
    quitarMensaje();
    document.getElementById('contenido')?.prepend(aviso);
}

// El éxito en una página sin lista: se reemplaza la entrada del diálogo por la del destino (la página de siempre, con su aviso).
function irAlDestino(destino) {
    const url = new URL(destino, window.location.href);
    if (url.origin !== window.location.origin) return irALaPagina(new URL(dialogo.dataset.pantalla, window.location.origin));
    window.location.replace(url);
}

async function alEnviar(evento) {
    const formulario = evento.target;
    if (!(formulario instanceof HTMLFormElement)) return;
    const url = new URL(formulario.action, window.location.href);
    // OJO con el orden: `preventDefault()` va DESPUÉS de las guardas que descartan el envío. Si se cancela primero y
    // luego se descarta, el navegador tampoco envía: el botón no hace nada y la consola queda limpia (pasa cuando
    // APP_URL no coincide con la dirección por la que se navega: el `action` es de otro origen). Una guarda que no
    // atiende el envío lo deja al navegador, que recarga la página completa: ese es el respaldo que el bloque promete.
    if (url.origin !== window.location.origin) return;
    evento.preventDefault();
    if (ocupado) return; // un segundo clic mientras se envía: se traga a propósito, ya hay un envío en curso
    ocupado = true;
    const boton = formulario.querySelector('[type="submit"]');
    boton?.setAttribute('disabled', '');
    formulario.setAttribute('aria-busy', 'true');
    try {
        const respuesta = await pedir(url, { method: 'POST', body: new FormData(formulario) });
        if (respuesta.status === 204) {
            const destino = respuesta.headers.get('X-Dialogo-Destino');
            if (destino) return irAlDestino(destino); // sin lista que refrescar: se navega y el aviso sale allá
            mostrarMensaje(respuesta);
            cerrarYRefrescar();
        } else if (esFragmento(respuesta) && respuesta.headers.has('X-Dialogo-Panel')) {
            mostrarMensaje(respuesta);
            refrescarAlCerrar = true; // la lista se refresca cuando se cierre el panel
            montar(await respuesta.text());
            retener();
        } else if (esFragmento(respuesta) && respuesta.status === 422) {
            montar(await respuesta.text());
        } else if (respuesta.redirected || [401, 419].includes(respuesta.status)) {
            irALaPagina(new URL(dialogo.dataset.pantalla, window.location.origin));
        } else {
            mostrarAviso('No se pudo guardar. Revisá tu conexión y volvé a intentar.');
            boton?.removeAttribute('disabled');
            formulario.removeAttribute('aria-busy');
        }
    } catch {
        mostrarAviso('No se pudo guardar. Revisá tu conexión y volvé a intentar.');
        boton?.removeAttribute('disabled');
        formulario.removeAttribute('aria-busy');
    } finally {
        ocupado = false;
    }
}

// Guardó: se cierra el diálogo, que devuelve la URL al listado, y se refresca la región con esa URL (con su página y sus
// filtros). El refresco lo hace el propio listado de isc305: su manejador de `popstate` vuelve a pedir la URL actual, y
// el nuestro se lo avisa con un `popstate` sintético después de retirar el diálogo.
function cerrarYRefrescar() {
    refrescarAlCerrar = true;
    cerrar();
}

function alHacerClic(evento) {
    const cancelar = evento.target.closest('[data-dialogo-cerrar]');
    if (cancelar) {
        evento.preventDefault();
        delete dialogo.dataset.retenido;
        cerrar();
        return;
    }
    // Los enlaces del resumen de errores apuntan a un campo (#id): se enfoca el campo sin tocar el historial.
    const ancla = evento.target.closest('a[href^="#"]');
    if (ancla) {
        evento.preventDefault();
        dialogo.querySelector(`[id="${ancla.getAttribute('href').slice(1)}"]`)?.focus();
    }
    // Un clic en el fondo NO cierra el diálogo: un formulario largo a medio llenar no se pierde por un clic al lado.
}

export function iniciarDialogo() {
    document.addEventListener('click', evento => {
        const enlace = evento.target.closest('a[data-dialogo]');
        if (!enlace || evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
        evento.preventDefault();
        abrir(enlace);
    });

    // En captura y antes que el del listado (se registra primero): «atrás» y «adelante» sobre una entrada de diálogo son
    // nuestros; el listado de isc305 no debe pedir la ruta del formulario y pintarla dentro de su región.
    window.addEventListener('popstate', evento => {
        const esDialogo = evento.state?.dialogo === true;
        if (!esDialogo && retenido()) {
            // «Atrás» sobre un panel retenido: se repone su entrada del historial y sigue abierto.
            evento.stopImmediatePropagation();
            window.history.pushState({ dialogo: true }, '', dialogo.dataset.pantalla);
        } else if (esDialogo && !dialogo) {
            evento.stopImmediatePropagation();
            const enlace = document.createElement('a');
            enlace.href = window.location.href;
            abrir(enlace, false); // «adelante» hasta una entrada de diálogo: se vuelve a abrir
        } else if (!esDialogo && dialogo) {
            evento.stopImmediatePropagation();
            retirar();
            if (refrescarAlCerrar) {
                refrescarAlCerrar = false;
                window.dispatchEvent(new PopStateEvent('popstate', { state: null })); // el listado vuelve a leer su URL
            }
        } else if (esDialogo) {
            evento.stopImmediatePropagation();
        }
    }, { capture: true });
}
