// La simulación de pago del enlace de consulta. No envía ni guarda nada: solo muestra el aviso.
export function iniciarPagoDemo() {
    document.querySelectorAll('[data-pago-demo]').forEach((bloque) => {
        const boton = bloque.querySelector('button');
        const aviso = bloque.querySelector('[data-pago-aviso]');

        // Sin JS el bloque no aparece: quedan las instrucciones para pagar.
        bloque.hidden = false;
        boton.addEventListener('click', () => {
            aviso.textContent = aviso.dataset.pagoAviso;
            aviso.classList.add('alert', 'alert-info');
        });
    });
}
