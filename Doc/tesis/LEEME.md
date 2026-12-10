# Proyecto LaTeX — Trabajo de Grado

Sistema Web de Registro de Pagos y Transparencia para el Condominio de la
Urbanización El Bosque, Cumaná, Estado Sucre.

## Estructura

```
Doc/
├── proyecto.pdf              <- PDF final (se genera al compilar)
├── logs/                     <- .aux, .log, .toc, .lot, .lof, .out
└── tesis/
    ├── main.tex              <- documento principal
    ├── preambulo.tex         <- paquetes y configuración
    ├── portada.tex           <- portada institucional
    ├── compilar.sh           <- script de compilación
    ├── preliminares/
    │   ├── carta_postulacion.tex
    │   ├── carta_aceptacion.tex
    │   ├── carta_culminacion.tex
    │   └── resumen.tex
    ├── capitulos/
    │   ├── introduccion.tex
    │   ├── capitulo1.tex
    │   ├── capitulo2.tex
    │   ├── capitulo3.tex
    │   ├── capitulo4.tex
    │   ├── conclusiones.tex
    │   └── referencias.tex
    ├── anexos/
    │   ├── vision.tex
    │   ├── lista_elementos_trabajo.tex
    │   ├── cuaderno_arquitectura.tex
    │   └── casos_uso.tex
    └── figuras/              <- imágenes (ver LEEME.txt)
```

## Compilación

```bash
cd Doc/tesis
./compilar.sh
```

Equivalente manual:

```bash
cd Doc/tesis
latexmk -pdf -interaction=nonstopmode -halt-on-error \
        -outdir=../logs main.tex
cp ../logs/main.pdf ../proyecto.pdf
```

O bien:

```bash
cd Doc/tesis
pdflatex -output-directory=../logs main.tex
pdflatex -output-directory=../logs main.tex
pdflatex -output-directory=../logs main.tex
cp ../logs/main.pdf ../proyecto.pdf
```

No se requiere `bibtex` ni `biber`: las referencias usan
`thebibliography`.

## Estado actual

- Transcrito y formateado: **Documento de Visión** (`anexos/vision.tex`).
- Pendientes por transcribir: capítulos I a IV, conclusiones, resumen,
  cartas y los demás artefactos OpenUP. Cada archivo tiene comentarios
  `% TODO: contenido pendiente`.
- Las tablas del Documento de Visión están en `tabularx` con `booktabs`.
- Los bloques de figuras están comentados en los capítulos y en el
  Cuaderno de Arquitectura, con los nombres de archivo ya definidos.

## Notas de formato

- Clase `book`, 12 pt, una cara (`oneside`).
- Márgenes: 4 cm izquierda, 3 cm derecha, 3 cm superior e inferior.
- Interlineado 1,5; texto justificado; sangría de 1,25 cm.
- Capítulos en romanos (CAPÍTULO I) y secciones en arábigos (1.1).
- Apéndices con letras (APÉNDICE A) y secciones A.1.
- Portada sin numerar; preliminares en romanos; cuerpo en arábigos.
- Enlaces en azul oscuro (`#1F3864`).
