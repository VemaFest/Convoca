// Botón «Copiar» de un campo de solo lectura. Mejora progresiva: el botón nace oculto y sin JS el texto se copia a mano.
export function iniciarCopiar() {
    document.querySelectorAll('[data-copiar]').forEach(boton => {
        const campo = document.getElementById(boton.dataset.copiar);
        const aviso = document.querySelector(`[data-copiar-aviso="${boton.dataset.copiar}"]`);
        if (!campo || !aviso) return;
        boton.hidden = false;
        campo.addEventListener('focus', () => campo.select());

        boton.addEventListener('click', async () => {
            campo.select();
            let copiado = false;
            try {
                await navigator.clipboard.writeText(campo.value);
                copiado = true;
            } catch {
                // Sin HTTPS no hay portapapeles moderno (p. ej. probando desde el teléfono en la red local).
                copiado = document.execCommand('copy');
            }
            aviso.textContent = copiado ? 'Enlace copiado.' : 'No se pudo copiar: seleccioná el texto y copialo a mano.';
        });
    });
}
