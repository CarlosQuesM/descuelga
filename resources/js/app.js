// Al enviar un formulario se bloquea el botón, para que un doble clic no guarde dos veces.
document.addEventListener('submit', (evento) => {
    const formulario = evento.target;

    if (formulario.dataset.confirmar && !window.confirm(formulario.dataset.confirmar)) {
        evento.preventDefault();
        return;
    }

    const boton = evento.submitter;

    if (boton && formulario.method === 'post') {
        boton.disabled = true;
        boton.dataset.texto = boton.textContent;
        boton.textContent = boton.dataset.espera ?? boton.textContent;
    }
});

// Si se vuelve atrás con el navegador, los botones tienen que funcionar otra vez.
window.addEventListener('pageshow', (evento) => {
    if (!evento.persisted) return;

    document.querySelectorAll('button[data-texto]').forEach((boton) => {
        boton.disabled = false;
        boton.textContent = boton.dataset.texto;
    });
});

// Avisa de que un archivo pesa demasiado antes de subirlo, para no hacer esperar en balde.
document.querySelectorAll('input[type=file][data-maximo-kb]').forEach((campo) => {
    campo.addEventListener('change', () => {
        const archivo = campo.files[0];
        const pesaDemasiado = archivo && archivo.size > campo.dataset.maximoKb * 1024;

        campo.setCustomValidity(pesaDemasiado ? 'El archivo pesa demasiado. El máximo son 4 MB.' : '');
        campo.reportValidity();
    });
});
