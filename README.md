# Transportes G&HJ SpA · Landing page

**Sitio en producción: [transportesghj.cl](https://transportesghj.cl)**

Landing page para una empresa chilena de transporte de carga que necesitaba presencia web propia y un canal directo para recibir solicitudes de cotización. Proyecto real, entregado y aprobado por el cliente en diciembre de 2026.

![Portada del sitio en escritorio](docs/escritorio.jpg)

## El encargo

El cliente partía sin sitio web y quería llegar a más clientes. La página debía explicar sus servicios con claridad, transmitir confianza y llevar cada visita a una cotización, por formulario, WhatsApp, teléfono o correo.

## Lo que se hizo

- **Diseño y contenido:** página de una sola vista con servicios, experiencia en terreno y contacto, adaptada a celular, tablet y escritorio.
- **Páginas por servicio:** contenedores y carga suelta, embalaje y etiquetas, cada una con su título, descripción y datos estructurados para buscadores.
- **Etiquetas para carga peligrosa:** sección propia para otra línea del negocio, con las etiquetas de clase 3, 8 y 9 dibujadas en SVG.
- **Formulario de cotización:** llega directo al correo de la empresa. Si el envío falla, conserva lo escrito y ofrece WhatsApp.
- **Publicación:** puesta en marcha en el dominio y el hosting cPanel del cliente, con conexión segura (HTTPS).
- **Pruebas:** revisión de seguridad, funcionamiento, velocidad, accesibilidad y SEO antes del cierre.

![Sección de etiquetas para carga peligrosa](docs/etiquetas.jpg)

![Portada, servicios y formulario en celular](docs/celular.jpg)

## Resultados

Puntajes históricos de Lighthouse, medidos en la versión anterior a la revisión de seguridad del 29/12/2026:

| | Rendimiento | Accesibilidad | Buenas prácticas | SEO |
| :-- | :--: | :--: | :--: | :--: |
| Celular | 99 | 97 | 100 | 100 |
| Escritorio | 100 | 97 | 100 | 100 |

En celular, la optimización de imágenes y tipografías bajó la carga inicial de 981 KB a 306 KB, y el rendimiento subió de 89 a 99.

## Seguridad del formulario

- Validación en el servidor y protección contra la inyección de encabezados de correo.
- Campo trampa para robots y rechazo de envíos hechos desde otros sitios.
- Límite de 5 solicitudes cada 10 minutos por IP y 60 por hora en total, con bloqueo exclusivo, almacenamiento fuera del sitio y rechazo si el control no puede verificarse.
- Validación de longitud UTF-8, valores permitidos, tamaño del cuerpo, método y origen del navegador. Los clientes sin origen no están autenticados: es un formulario público.
- HTTPS obligatorio, directorios sin listado, archivos internos bloqueados y cabeceras CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy y Permissions-Policy.
- JavaScript y CSS externos versionados para evitar caché obsoleta, sin scripts ni estilos en línea; aviso de uso de datos en el formulario.
- Auditoría local del 29/12/2026: 103 comprobaciones aprobadas y 25 pruebas detalladas en Chrome (320, 360, 768 y 1440 px). El transporte de correo se simuló; se requiere comprobar la entrega real en producción.

## Tecnología

- HTML5, CSS3 y JavaScript, sin framework ni proceso de build.
- PHP para el envío del formulario.
- Imágenes WebP con carga diferida y tipografías alojadas en el mismo sitio.
- Vista previa para redes, `sitemap.xml` y `robots.txt`.

## Estructura

```
index.html    Página principal
transporte-de-contenedores/   Página de servicio
embalaje-de-carga/            Página de servicio
etiquetas-carga-peligrosa/    Página de servicio
enviar.php    Envía el formulario al correo de la empresa (requiere PHP)
assets/       Estilos, logotipo, fotografías, etiquetas y tipografías
docs/         Imágenes de esta presentación
robots.txt    Indicaciones para buscadores
sitemap.xml   Mapa del sitio
```

## Uso local y publicación

Para una vista local sin envío real: servir los archivos estáticos. El endpoint exige HTTPS y el dominio de producción; las pruebas aisladas de servidor deben simular el correo. El envío real necesita PHP 8.2+ y un servidor de correo configurado.

Para publicarla en Apache 2.4, subir únicamente `index.html`, las tres páginas de servicio, `assets/`, `enviar.php`, `robots.txt`, `sitemap.xml` y `.htaccess` a `public_html`; conservar la verificación de Google y las directivas propias de cPanel. Archivos 0644, carpetas 0755; respaldos y configuraciones privadas fuera del acceso público. La [copia en Vercel](https://transportes-ghj-landing.vercel.app) se actualiza sola desde `main` y sirve como vista previa: no ejecuta PHP, así que ahí el formulario no envía y ofrece WhatsApp.

---

Desarrollado por **Salim Abi Hassan** · [YURUANÍ](https://yuruani.cl/)

El logotipo y las fotografías pertenecen a Transportes G&HJ SpA y se muestran solo como parte de este proyecto.
