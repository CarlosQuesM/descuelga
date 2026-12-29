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

// Preguntas al documento: la respuesta entra sin recargar, para no perder lo que se estaba corrigiendo al lado.
const preguntar = document.querySelector('[data-preguntar]');

if (preguntar) {
    const respuestas = document.querySelector('[data-respuestas]');
    const problema = preguntar.parentElement.querySelector('[data-problema]');

    preguntar.addEventListener('submit', async (evento) => {
        evento.preventDefault();

        const boton = evento.submitter;
        const campo = preguntar.querySelector('input[name=pregunta]');
        const datos = new FormData(preguntar);

        // Un ejemplo trae su propia pregunta.
        datos.set('pregunta', boton?.value || campo.value);
        problema.textContent = '';

        try {
            const respuesta = await fetch(preguntar.action, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } });

            if (respuesta.status === 401 || respuesta.status === 419) {
                problema.textContent = 'La sesión ha caducado. Entra otra vez para seguir preguntando.';
            } else if (respuesta.ok) {
                respuestas.innerHTML = await respuesta.text();
                preguntar.querySelector('[data-ejemplos]')?.remove();
                campo.value = '';
            } else {
                throw new Error(respuesta.status);
            }
        } catch {
            problema.textContent = 'No se ha podido preguntar. Prueba otra vez.';
        }

        if (boton) {
            boton.disabled = false;
            boton.textContent = boton.dataset.texto;
        }
        campo.focus();
    });
}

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

// Asistente: el icono abre la conversación y las respuestas entran sin recargar.
const asistente = document.querySelector('[data-asistente]');

if (asistente) {
    const abrir = document.querySelector('[data-abrir-asistente]');
    const mensajes = asistente.querySelector('[data-mensajes]');
    const formulario = asistente.querySelector('[data-escribir]');
    const campo = formulario.elements.mensaje;
    let cargado = false;
    let ocupado = false;

    // Recordar si estaba abierto es una comodidad: si el navegador no deja, no pasa nada.
    const recordar = (abierto) => {
        try {
            sessionStorage.setItem('asistente', abierto ? 'abierto' : '');
        } catch {}
    };
    const estabaAbierto = () => {
        try {
            return sessionStorage.getItem('asistente') === 'abierto';
        } catch {
            return false;
        }
    };

    // Lo último que se ha preguntado queda arriba, para leer la respuesta desde el principio.
    const bajar = () => {
        const ultimo = [...mensajes.querySelectorAll('[data-escrito]')].at(-1);

        mensajes.scrollTop = ultimo ? ultimo.offsetTop - mensajes.offsetTop - 12 : 0;
    };

    const pedir = async (opciones = {}, direccion = formulario.action) => {
        const respuesta = await fetch(direccion, { ...opciones, headers: { 'X-Requested-With': 'XMLHttpRequest' } });

        if (respuesta.status === 401 || respuesta.status === 419) {
            window.location.reload(); // La sesión ha caducado: a la pantalla de entrar.
        } else if (respuesta.ok) {
            mensajes.innerHTML = await respuesta.text();
            bajar();
        } else {
            throw new Error(respuesta.status);
        }
    };

    const hayAlgoEscrito = () => [...document.querySelectorAll('main input, main textarea')].some((campo) => (/checkbox|radio/.test(campo.type) ? campo.checked !== campo.defaultChecked : campo.value !== campo.defaultValue));

    const burbuja = (texto, clases) => {
        const parrafo = document.createElement('p');

        parrafo.textContent = texto;
        parrafo.className = clases;
        mensajes.append(parrafo);
        mensajes.scrollTop = mensajes.scrollHeight;
    };

    const mostrar = async (enfocar) => {
        asistente.hidden = false;
        abrir.hidden = true;
        recordar(true);

        if (enfocar) campo.focus();

        if (!cargado) {
            cargado = true;
            await pedir().catch(() => (cargado = false));
        }
        bajar();
    };

    const cerrar = () => {
        asistente.hidden = true;
        abrir.hidden = false;
        recordar(false);
    };

    abrir.addEventListener('click', (evento) => {
        evento.preventDefault();
        mostrar(true);
    });
    asistente.querySelector('[data-cerrar]').addEventListener('click', () => {
        cerrar();
        abrir.focus();
    });
    asistente.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            cerrar();
            abrir.focus();
        }
    });

    asistente.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        evento.stopPropagation(); // Aquí no hace falta bloquear el botón: se espera con "ocupado".

        if (ocupado) return;

        const enviado = evento.target;
        const datos = new FormData(enviado, evento.submitter);
        const escrito = evento.submitter?.name ? evento.submitter.textContent.trim() : campo.value.trim();

        if (!enviado.matches('[data-empezar]')) {
            if (!escrito) return;

            burbuja(escrito, 'mt-4 ml-auto w-fit max-w-[85%] rounded-lg bg-petroleo px-4 py-2 text-white');
            burbuja(enviado.matches('[data-confirmacion]') ? 'Un momento…' : 'Buscando…', 'mt-3 text-suave');
        }

        campo.value = '';
        ocupado = true;

        try {
            await pedir({ method: 'POST', body: datos }, enviado.action);

            // Se ha guardado un cambio: la página de detrás se queda antigua. Si hay algo a medio escribir, no se toca.
            if (enviado.matches('[data-confirmacion]') && datos.get('decision') === 'si' && !hayAlgoEscrito()) window.location.reload();
        } catch {
            mensajes.lastElementChild.textContent = 'No he podido contestar. Prueba otra vez.';
        }

        ocupado = false;
        campo.focus();
    });

    // En el móvil ocupa toda la pantalla: al ir a una ficha, se aparta. Al corregir un cliente, también, para no tapar el formulario.
    mensajes.addEventListener('click', (evento) => {
        if (evento.target.closest('a') && (window.innerWidth < 640 || evento.target.closest('[data-corregir]'))) recordar(false);
    });

    // Al leer un documento no se abre solo: taparía «Pregunta al documento».
    if (estabaAbierto() && window.innerWidth >= 640 && !preguntar) mostrar(false);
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
