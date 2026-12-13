import { iniciarCoordenadasPegadas } from './coordenadas-pegadas';
import { iniciarCopiar } from './copiar';
import { iniciarDialogo } from './dialogo';
import { iniciarLectorQr } from './lector-qr';
import { iniciarListado } from './listado-dinamico';
import { iniciarUsuarioDerivado } from './usuario-derivado';

// El diálogo se inicia primero: su manejador de `popstate` tiene que correr antes que el del listado.
iniciarDialogo();
document.querySelectorAll('[data-list-form]').forEach(iniciarListado);
iniciarUsuarioDerivado();
iniciarCoordenadasPegadas();
iniciarLectorQr();
iniciarCopiar();
