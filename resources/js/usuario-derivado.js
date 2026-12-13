// Mejora progresiva del alta de una organización (RN-30, RN-31): mientras se escribe el slug, se ve la dirección pública
// que va a quedar y se propone el usuario del primer administrador. Sin JavaScript no hace falta: si el usuario llega
// vacío lo deriva el servidor (`OrganizacionService::usuarioDelAdministrador`, que es la regla; esto la imita).
//
// Los eventos se escuchan en el documento porque el formulario puede aparecer después, dentro del diálogo.

const SUFIJO = '-admin';
const LARGO = 50 - SUFIJO.length;

const limpio = slug => slug.trim().toLowerCase();

function derivar(slug) {
    const parte = limpio(slug).slice(0, LARGO).replace(/-+$/, '');
    return parte === '' ? '' : parte + SUFIJO;
}

export function iniciarUsuarioDerivado() {
    document.addEventListener('input', evento => {
        const campo = evento.target;
        if (!(campo instanceof HTMLInputElement)) return;

        // En cuanto el usuario se toca, deja de seguir al slug.
        if (campo.matches('[data-usuario-derivado]')) {
            campo.dataset.tocado = '1';
            return;
        }
        if (!campo.matches('[data-slug]')) return;

        const destino = campo.form?.querySelector('[data-slug-destino]');
        if (destino) destino.textContent = limpio(campo.value) || 'tu-slug';

        const usuario = campo.form?.querySelector('[data-usuario-derivado]');
        if (!usuario || usuario.dataset.tocado) return;

        // Un formulario que volvió con errores puede traer un usuario escrito a mano: solo se sigue al slug si el campo
        // está vacío, o tiene lo que este archivo (o el servidor, a partir del slug que venía) propuso.
        const propuesto = ['', usuario.dataset.escrito, derivar(campo.defaultValue)].includes(usuario.value);
        if (!propuesto) return;

        usuario.value = derivar(campo.value);
        usuario.dataset.escrito = usuario.value;
    });
}
