# Web para carreras de trail

Página de promoción de un evento, con panel para cargar el contenido. Yii2 + MySQL, PHP 8.2.

Cada carrera es una copia (clon de git) de este proyecto, con su base de datos y sus imágenes.

## Instalar

    composer install
    copiar .env.example a .env y completarlo
    crear la base de datos indicada en .env
    php yii migrate
    php yii datos/cargar datos/generico.json
    php yii usuario/crear <usuario> <clave>

El panel está en el enlace "Administrar" al pie de la página.

## Crear la web de otra carrera

    git clone trail-generico mi-carrera

y seguir "Instalar" con otra base de datos.

## Traer mejoras del proyecto base a una carrera

    git remote rename origin base    (una sola vez, al clonar)
    git pull base main

Las mejoras de código se hacen siempre en el proyecto base. En cada carrera solo cambian los datos,
las imágenes y su archivo en datos/. Si hay tablas nuevas, después del pull: php yii migrate
