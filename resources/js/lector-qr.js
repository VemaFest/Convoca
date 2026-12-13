/**
 * Mejora progresiva del registro de entrada (RF-M4-01): lee el QR con la cámara y envía el mismo formulario que se usa
 * escribiendo el código. Sin cámara, sin permiso o sin JS queda el formulario. La cámara exige HTTPS o localhost.
 */
const PAUSA_MS = 4000;
const CLAVE_ENCENDIDA = 'convoca.lector.encendido';
const CLAVE_ULTIMO = 'convoca.lector.ultimo';

export function iniciarLectorQr() {
    const lector = document.querySelector('[data-lector-qr]');
    const formulario = document.querySelector('[data-lector-formulario]');

    if (!lector || !formulario || !navigator.mediaDevices?.getUserMedia) {
        return;
    }

    const boton = lector.querySelector('[data-lector-boton]');
    const video = lector.querySelector('[data-lector-video]');
    const estado = lector.querySelector('[data-lector-estado]');
    const campo = formulario.querySelector('[data-lector-codigo]');
    const lienzo = document.createElement('canvas');
    const contexto = lienzo.getContext('2d', { willReadFrequently: true });
    let flujo = null;
    let jsQR = null;

    const recordar = (codigo) => sessionStorage.setItem(CLAVE_ULTIMO, JSON.stringify({ codigo, visto: Date.now() }));

    // Mientras el mismo gafete siga a la vista (también después de recargar) no se envía otra vez.
    const repetido = (codigo) => {
        const ultimo = JSON.parse(sessionStorage.getItem(CLAVE_ULTIMO) ?? 'null');

        if (ultimo?.codigo !== codigo || Date.now() - ultimo.visto > PAUSA_MS) {
            return false;
        }

        recordar(codigo);

        return true;
    };

    const apagar = () => {
        flujo?.getTracks().forEach((pista) => pista.stop());
        flujo = null;
        video.hidden = true;
        boton.textContent = 'Escanear con la cámara';
    };

    const leer = () => {
        if (!flujo) {
            return;
        }

        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            const escala = Math.min(1, 640 / video.videoWidth);
            lienzo.width = video.videoWidth * escala;
            lienzo.height = video.videoHeight * escala;
            contexto.drawImage(video, 0, 0, lienzo.width, lienzo.height);
            const imagen = contexto.getImageData(0, 0, lienzo.width, lienzo.height);
            const codigo = jsQR(imagen.data, imagen.width, imagen.height, { inversionAttempts: 'dontInvert' })?.data;

            if (codigo && !repetido(codigo)) {
                recordar(codigo);
                campo.value = codigo;
                apagar();
                formulario.requestSubmit();

                return;
            }
        }

        requestAnimationFrame(leer);
    };

    const encender = async () => {
        estado.textContent = 'Abriendo la cámara…';

        try {
            jsQR ??= (await import('jsqr')).default;
            flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = flujo;
            video.hidden = false;
            await video.play();
        } catch {
            apagar();
            sessionStorage.removeItem(CLAVE_ENCENDIDA);
            estado.textContent = 'No se pudo abrir la cámara. Revisá el permiso o escribí el código.';

            return;
        }

        sessionStorage.setItem(CLAVE_ENCENDIDA, '1');
        boton.textContent = 'Apagar la cámara';
        estado.textContent = 'Apuntá al código del gafete.';
        leer();
    };

    boton.addEventListener('click', () => {
        if (flujo) {
            apagar();
            sessionStorage.removeItem(CLAVE_ENCENDIDA);
            estado.textContent = '';
        } else {
            encender();
        }
    });
    window.addEventListener('pagehide', apagar);
    lector.hidden = false;

    // La página se recarga con cada entrada: si la cámara estaba encendida, vuelve a encenderse.
    if (sessionStorage.getItem(CLAVE_ENCENDIDA) === '1') {
        encender();
    }
}
