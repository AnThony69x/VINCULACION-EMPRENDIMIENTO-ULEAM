# Vinculación y Emprendimiento ULEAM

Sitio WordPress de la Dirección de Vinculación y Emprendimiento (n.º 5 de la propuesta, mes 1).
Responsable de la dirección: Dra.C. Mora Pisco Lilia Lourdes. Contexto general: `../CLAUDE.md`.

## Proyecto
- Código propio: solo el tema `wordpress-7.1.3/wp-content/themes/vinculacion-uleam/`.
- Local: `./arrancar.sh` / `./detener.sh`. Web `http://localhost:8002`, MariaDB 3310 (`vinculacion-mariadb`,
  base `db-vinculacion`). Accesos en `credenciales.txt` (no leer ni subir).
- Reglas del tema: `.claude/rules/tema.md`. Identidad visual (paleta, tipografía): `README.md`.
- Publicación: `despliegue/DESPLIEGUE.md` (sin ensayar en este proyecto; dominio por confirmar).
- Además es la **base limpia** que copia `/nueva-direccion`: mantén el contenido en la base de datos y los textos
  propios de Vinculación en un solo lugar.

## Estado
Hecho: contenido migrado del sitio anterior, portada y menú estándar, y administración fácil (editor igual a la web,
colores, favicon, patrones, vistas previas, rol "Editor de la dirección"). Guía para quien edita:
`GUIA-ADMINISTRADOR.md`.
Desarrollo concluido (incluye la ronda final de mejoras visuales en móvil y escritorio). Contenido e infraestructura no son tarea del equipo
(`../.claude/rules/limites-del-equipo.md`). Horario estándar 08:00 a 17:00.
No existen módulos de noticias, eventos, galería ni formulario de contacto.

## Antes de construir
Sección, módulo, rediseño o cambio de base de datos: pregunta, presenta plan y espera aprobación. Nunca inventes datos
institucionales.
