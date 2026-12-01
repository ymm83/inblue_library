# Checklist de indexación SEO — INBLUE Library

Guía de seguimiento para comprobar que los libros de
`https://inblueeditorial.online/biblioteca/` se indexan correctamente en Google.

- **Search Console:** https://search.google.com/search-console
- **Bing Webmaster Tools:** https://www.bing.com/webmasters
- **Sitemap:** https://inblueeditorial.online/sitemap_index.xml
- **Sitemap de libros:** https://inblueeditorial.online/book-sitemap.xml

> Los datos de Search Console tienen 2–3 días de retraso y la indexación tarda
> semanas. Lo normal es no ver resultados el primer día.

---

## Semana 0 — Día del despliegue

- [ ] Subir la versión 1.3.9 del plugin a producción.
- [ ] Vaciar caché del sitio (plugin de caché y/o CDN).
- [ ] Abrir el código fuente de un libro y comprobar:
  - [ ] `<meta name="google-site-verification" content="xlbHuO8KXTQ3RJCJhWjmxZJcb_oRGjLpyx5q7AHovIs" />`
  - [ ] `<meta name="msvalidate.01" content="037FCD5F631665066F9E9A2AF4F6D061" />`
  - [ ] `<link rel="canonical" href="https://inblueeditorial.online/biblioteca/.../">`
  - [ ] `<meta property="og:url" content="https://inblueeditorial.online/biblioteca/.../">`
  - [ ] `<title>` con autor (`... - Autor - Editorial`)
  - [ ] `"@type":"Book"` dentro del `application/ld+json`
- [ ] En Search Console: **Verificar** propiedad.
- [ ] En Search Console: **Indexación → Sitemaps** → enviar `sitemap_index.xml`.
- [ ] En Bing Webmaster Tools: enviar el mismo sitemap.
- [ ] Solicitar indexación manual de 5 libros destacados (**Inspección de URLs**).

---

## Semana 1

- [ ] **Sitemaps**: comprobar que `sitemap_index.xml` aparece como «Correcto».
- [ ] Anotar «URLs descubiertas» en `book-sitemap.xml`.
- [ ] **Páginas → No indexadas**, filtrar por `https://inblueeditorial.online/biblioteca/`.
  - [ ] Anotar cuántas hay en «Descubierta: actualmente no indexada».
- [ ] **Páginas → Indexadas**, mismo filtro.
  - [ ] Anotar cuántas fichas están indexadas.
- [ ] Revisar que no haya errores **404/5xx** en las fichas.

## Semana 2

- [ ] Repetir las anotaciones de la semana 1.
- [ ] **Inspección de URLs** en 2–3 libros: comprobar «Canonical declarado por el usuario».
  - [ ] Debe ser la URL `/biblioteca/...`, nunca `/library/...`.
- [ ] Si aparecen «Duplicada: Google eligió otra canónica», abrir una y revisar el canonical.
- [ ] Solicitar indexación de 5 libros más (los más importantes del catálogo).

## Semana 3

- [ ] Repetir anotaciones.
- [ ] Comprobar que «Página alternativa con etiqueta canónica correcta» no crece.
- [ ] Buscar en Google: `site:inblueeditorial.online/biblioteca` (estimación).
- [ ] Revisar **Rendimiento**: ¿empiezan a aparecer impresiones de libros?

## Semana 4

- [ ] Repetir anotaciones y comparar con la semana 1.
- [ ] Criterio de éxito:
  - [ ] Las «Indexadas» han subido.
  - [ ] Las «Duplicadas / canónica alternativa» han bajado o se mantienen.
  - [ ] No hay errores nuevos 404/5xx.
- [ ] Si hay libros con «Rastreada: actualmente no indexada»:
  - [ ] Revisar que tengan resumen propio (no vacío).
  - [ ] Revisar que tengan portada.
  - [ ] Añadir enlaces internos desde otros libros o desde la biblioteca.

## Semana 6

- [ ] Repetir anotaciones.
- [ ] Revisar en **Rendimiento** qué libros reciben impresiones y clics.
- [ ] Detectar libros con impresiones pero sin clics → mejorar título/descripción.

## Semana 8

- [ ] Repetir anotaciones.
- [ ] Balance: porcentaje de libros indexados sobre el total del sitemap.
- [ ] Decidir siguientes acciones (contenido, enlaces internos, nuevos libros).

---

## Tabla de seguimiento

Copia esta tabla y rellénala cada semana:

| Fecha | Indexadas | Descubiertas | Rastreadas no indexadas | Canónica alternativa | Duplicadas | Errores 404/5xx | Sitemap: descubiertas | Sitemap: indexadas |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Semana 1 |  |  |  |  |  |  |  |  |
| Semana 2 |  |  |  |  |  |  |  |  |
| Semana 3 |  |  |  |  |  |  |  |  |
| Semana 4 |  |  |  |  |  |  |  |  |
| Semana 6 |  |  |  |  |  |  |  |  |
| Semana 8 |  |  |  |  |  |  |  |  |

---

## Si algo va mal

| Síntoma | Causa probable | Solución |
| --- | --- | --- |
| Canonical sigue en `/library/...` | Caché o plugin antiguo en producción | Vaciar caché y confirmar versión 1.3.9 |
| Sitemap da 404 | Mapas XML desactivados en Yoast | Yoast → Funciones del sitio → activar «Mapas del sitio XML» |
| Muchas «Duplicadas» | Variante sin categoría `/biblioteca/libro/` | Esperar recrawl tras el fix del canonical |
| «Rastreada: no indexada» masivo | Contenido fino o duplicado | Rellenar resumen, portada y enlaces internos |
| Libros no aparecen en `book-sitemap.xml` | Libro en borrador o sin publicar | Publicar el libro |

---

## Enlaces útiles

- Inspección de URLs: Search Console → barra superior.
- Informe de Páginas: Search Console → Indexación → Páginas.
- Informe de Sitemaps: Search Console → Indexación → Sitemaps.
- Rendimiento: Search Console → Rendimiento.
