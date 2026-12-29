'use strict';
const menu = document.getElementById('menu');
const botonMenu = document.querySelector('.menu');
function abrirMenu(abierto) {
    menu.classList.toggle('open', abierto);
    botonMenu.setAttribute('aria-expanded', String(abierto));
}
document.getElementById('year').textContent = new Date().getFullYear();
botonMenu.addEventListener('click', () => abrirMenu(!menu.classList.contains('open')));
menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => abrirMenu(false)));
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && menu.classList.contains('open')) {
        abrirMenu(false);
        botonMenu.focus();
    }
});

const form = document.getElementById('cotizacion');
if (form) {
    const servicio = form.elements.servicio;
    const elegido = new URLSearchParams(location.search).get('servicio');
    const elegir = valor => {
        if ([...servicio.options].some(o => o.value === valor)) servicio.value = valor;
    };
    if (elegido) elegir(elegido);
    document.querySelectorAll('[data-servicio]').forEach(a => a.addEventListener('click', () => elegir(a.dataset.servicio)));
    const estado = document.getElementById('estado');
    const boton = form.querySelector('button[type="submit"]');
    const textoCotizacion = () => 'Hola, quiero solicitar una cotización.\n' +
        [...form.querySelectorAll('.field input,.field select,.field textarea')]
            .filter(c => c.value.trim())
            .map(c => (c.name === 'mensaje' ? 'Detalle' : form.querySelector('label[for="' + c.id + '"]').textContent) + ': ' + c.value.trim())
            .join('\n');
    document.getElementById('por-whatsapp').addEventListener('click', e => {
        e.currentTarget.href = 'https://wa.me/56967778535?text=' + encodeURIComponent(textoCotizacion());
    });
    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (boton.disabled) return;
        boton.disabled = true;
        estado.className = 'form-status';
        estado.textContent = 'Enviando…';
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 15000);
        let ok = false;
        let codigo = 0;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new URLSearchParams(new FormData(form)),
                signal: controller.signal,
                headers: {Accept: 'application/json'},
                credentials: 'same-origin'
            });
            codigo = res.status;
            ok = res.ok && (await res.json()).ok === true;
        } catch (_) {
            // Mantiene los datos para que el usuario pueda reintentar o elegir WhatsApp.
        } finally {
            clearTimeout(timer);
            boton.disabled = false;
        }
        estado.classList.add(ok ? 'ok' : 'error');
        if (ok) {
            form.reset();
            estado.textContent = '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.';
        } else {
            const mensaje = codigo === 429
                ? 'Hemos recibido varias solicitudes. Espera antes de volver a intentar o escríbenos por WhatsApp.'
                : 'No pudimos confirmar el envío. Puedes contactarnos por WhatsApp o por correo.';
            const link = document.createElement('a');
            link.href = 'mailto:g.vasquez@transportesghj.cl';
            link.textContent = 'g.vasquez@transportesghj.cl';
            estado.replaceChildren(document.createTextNode(mensaje + ' '), link, document.createTextNode('.'));
        }
    });
}
