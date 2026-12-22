# Transportes G&HJ SpA · Landing page

Propuesta de landing page para **Transportes G&HJ SpA**, empresa chilena de transporte de carga, equipos industriales y apoyo logístico.

## Stack

- HTML5 y CSS3 (sin framework ni proceso de build)
- Imágenes optimizadas en WebP
- Tipografías propias, sin llamadas a Google (Barlow Condensed y DM Sans)
- Diseño responsive (escritorio, tablet y móvil)
- Despliegue continuo en [Vercel](https://vercel.com) desde la rama `main`

## Estructura

```
index.html   Página principal
enviar.php   Envía el formulario al correo de la empresa (requiere PHP)
assets/      Logotipo y fotografías
```

## Desarrollo local

Basta con abrir `index.html` en el navegador, o servir la carpeta con cualquier servidor estático:

```bash
npx serve .
```

## Publicación en cPanel

Subir `index.html`, `enviar.php`, `robots.txt`, `sitemap.xml` y la carpeta `assets/` a `public_html`. `enviar.php` manda las solicitudes al correo de la empresa con la función `mail()` de PHP. Acepta como máximo 5 solicitudes cada 10 minutos por visitante y 60 por hora en total. Vercel no ejecuta PHP: ahí el formulario muestra un aviso y ofrece WhatsApp.

## Pendiente antes de la versión definitiva

- Confirmar el logotipo aprobado por el cliente.
- Confirmar textos de servicios, cobertura y presentación institucional.
- Confirmar autorización para publicar las fotografías.
- Confirmar qué clases de etiquetas de carga peligrosa ofrece el cliente y sus medidas (la web muestra clases 3, 8 y 9, dibujadas como SVG propios).

---

Desarrollado por Salim Abi Hassan.
