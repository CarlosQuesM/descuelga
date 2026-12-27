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

// Copia el enlace del cliente. Sin https el navegador no deja usar el portapapeles directamente: se copia lo seleccionado.
document.querySelectorAll('[data-copiar]').forEach((grupo) => {
    const campo = grupo.querySelector('input');
    const boton = grupo.querySelector('button');

    boton.addEventListener('click', async () => {
        campo.select();

        try {
            await navigator.clipboard.writeText(campo.value);
        } catch {
            document.execCommand('copy');
        }

        boton.textContent = 'Copiado';
        setTimeout(() => (boton.textContent = 'Copiar enlace'), 2000);
    });
});

// Pantalla de llamada: el reloj y las pestañas de los asuntos.
const llamada = document.querySelector('[data-llamada]');

if (llamada) {
    const formulario = document.querySelector('#colgar');
    const reloj = llamada.querySelector('[data-reloj]');
    const inicio = Date.now() - llamada.dataset.segundos * 1000;

    const contar = () => {
        const segundos = Math.min(Math.floor((Date.now() - inicio) / 1000), 86400);

        formulario.elements.duracion.value = segundos;
        reloj.textContent = [Math.floor(segundos / 60), segundos % 60].map((n) => String(n).padStart(2, '0')).join(':');
    };

    contar();
    setInterval(contar, 1000);
    formulario.addEventListener('submit', contar);

    llamada.querySelectorAll('[data-pestana]').forEach((pestana) => {
        pestana.addEventListener('click', () => {
            formulario.elements.expediente_id.value = pestana.dataset.pestana;

            llamada.querySelectorAll('[data-pestana]').forEach((otra) => otra.setAttribute('aria-pressed', otra === pestana));
            llamada.querySelectorAll('[data-asunto]').forEach((asunto) => {
                asunto.hidden = asunto.dataset.asunto !== pestana.dataset.pestana;
            });
        });
    });

    // En el móvil no, porque el teclado taparía lo que hay que leer.
    if (window.innerWidth >= 1024) {
        formulario.elements.texto.focus({ preventScroll: true });
    }
}

// Buscador del inicio: enseña los clientes mientras se escribe.
const buscador = document.querySelector('form[data-en-vivo]');

if (buscador) {
    const campo = buscador.elements.q;
    const resultados = document.querySelector('[data-resultados]');
    let espera;
    let peticion;

    const buscar = async () => {
        clearTimeout(espera);
        peticion?.abort(); // La respuesta de unas letras anteriores ya no sirve.

        if (campo.value.trim().length < 2) {
            resultados.replaceChildren();
            return;
        }

        peticion = new AbortController();

        const respuesta = await fetch(`${buscador.action}?${new URLSearchParams({ q: campo.value })}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: peticion.signal,
        });

        if (respuesta.status === 401) {
            window.location.reload(); // La sesión ha caducado: a la pantalla de entrar.
        } else if (respuesta.ok) {
            resultados.innerHTML = await respuesta.text();
        }
    };

    campo.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(() => buscar().catch(() => {}), 150);
    });

    // Intro descuelga al primero. El botón Buscar abre la lista entera, como siempre.
    campo.addEventListener('keydown', async (evento) => {
        if (evento.key !== 'Enter') return;

        evento.preventDefault();

        // Se busca otra vez por si se ha pulsado Intro antes de que saliera la lista.
        await buscar().catch(() => {});

        const primero = resultados.querySelector('li');
        const destino = primero?.querySelector('[data-descolgar]') ?? primero?.querySelector('a');

        if (destino) {
            window.location.assign(destino.href);
        } else {
            buscador.submit();
        }
    });
}
