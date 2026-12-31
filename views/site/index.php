<?php

/** @var yii\web\View $this */
/** @var app\models\Carrera $carrera */
/** @var app\models\Distancia[] $distancias */
/** @var app\models\Seccion[] $secciones */
/** @var app\models\Foto[] $fotos */
/** @var app\models\Foto[] $sponsors */
/** @var app\models\Foto[] $agrupaciones */
/** @var app\models\Foto[] $banner */

use app\helpers\ArchivoHelper;
use yii\helpers\Html;
use yii\helpers\Url;

$meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fecha = $carrera->fecha ? new DateTimeImmutable($carrera->fecha . ' ' . ($carrera->hora ?: '00:00')) : null;
$fechaTexto = $fecha ? $fecha->format('j') . ' de ' . $meses[(int) $fecha->format('n')] . ' de ' . $fecha->format('Y') : null;
$portada = ArchivoHelper::url($carrera->portada, 'img/portada.svg');
$territorio = ArchivoHelper::url($carrera->imagen_territorio, 'img/territorio.svg');
$logo = ArchivoHelper::url($carrera->logo);
$whatsapp = preg_replace('/\D/', '', (string) $carrera->whatsapp);
$css = Yii::getAlias('@web/css/sitio.css') . '?v=' . filemtime(Yii::getAlias('@webroot/css/sitio.css'));
$inscribite = static fn (string $clase = '') => $carrera->link_inscripcion
    ? Html::a('Inscribite', $carrera->link_inscripcion, ['class' => "boton $clase", 'target' => '_blank', 'rel' => 'noopener'])
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($carrera->nombre . ($fechaTexto ? " · $fechaTexto" : '')) ?></title>
    <?php $icono = \app\helpers\IconoHelper::url($carrera->logo); ?>
    <link rel="icon" href="<?= Html::encode($icono) ?>">
    <link rel="apple-touch-icon" href="<?= Html::encode($icono) ?>">
    <meta name="description" content="<?= Html::encode($carrera->descripcion) ?>">
    <meta property="og:title" content="<?= Html::encode($carrera->nombre) ?>">
    <meta property="og:description" content="<?= Html::encode($carrera->lema) ?>">
    <meta property="og:image" content="<?= Html::encode(Url::to($portada, true)) ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;800&family=Barlow:wght@400;600&display=swap">
    <link rel="stylesheet" href="<?= Html::encode($css) ?>">
    <style>:root { --principal: <?= Html::encode($carrera->color_principal) ?>; --acento: <?= Html::encode($carrera->color_acento) ?>; --fondo: <?= Html::encode($carrera->color_fondo) ?>; }</style>
</head>
<body class="estilo-<?= Html::encode($carrera->estilo) ?>">

<header class="barra">
    <a class="marca" href="#inicio"><?= $logo ? Html::img($logo, ['alt' => '']) : '' ?><span><?= Html::encode($carrera->nombre) ?></span></a>
    <nav>
        <a href="#distancias">Distancias</a>
        <a href="#lugar">El lugar</a>
        <a href="#info">Info</a>
        <a href="#contacto">Contacto</a>
    </nav>
    <?= $inscribite('chico') ?>
</header>

<section id="inicio" class="portada">
    <div class="fondos">
        <?php foreach ($banner ? array_map(static fn ($f) => ArchivoHelper::url($f->archivo), $banner) : [$portada] as $i => $foto): ?>
            <div class="<?= $i === 0 ? 'activa' : '' ?>" style="background-image: url('<?= Html::encode($foto) ?>')"></div>
        <?php endforeach ?>
    </div>
    <?php if ($carrera->rayos): ?><canvas class="rayos" data-color="<?= Html::encode($carrera->color_acento) ?>"></canvas><?php endif ?>
    <div class="contenedor">
        <?= $logo ? Html::img($logo, ['alt' => $carrera->nombre, 'class' => 'logo']) : '' ?>
        <p class="donde"><?= Html::encode(implode(' · ', array_filter([$fechaTexto, $carrera->lugar]))) ?></p>
        <h1><?= Html::encode($carrera->nombre) ?></h1>
        <p class="lema"><?= Html::encode($carrera->lema) ?></p>
        <?php if ($fecha && $fecha->getTimestamp() > time()): ?>
            <div class="cuenta" data-fecha="<?= $fecha->format(DateTimeInterface::ATOM) ?>">
                <div><b data-u="d">0</b><span>días</span></div>
                <div><b data-u="h">0</b><span>horas</span></div>
                <div><b data-u="m">0</b><span>min</span></div>
                <div><b data-u="s">0</b><span>seg</span></div>
            </div>
        <?php endif ?>
        <p><?= $inscribite() ?></p>
        <?php if ($carrera->cierre_inscripcion): ?><p class="donde">Inscripciones hasta el <?= date('d/m/Y', strtotime($carrera->cierre_inscripcion)) ?></p><?php endif ?>
    </div>
</section>

<?php if ($carrera->descripcion): ?>
    <section class="contenedor presentacion"><p><?= nl2br(Html::encode($carrera->descripcion)) ?></p></section>
<?php endif ?>

<?php if ($distancias): ?>
<section id="distancias" class="contenedor">
    <h2>Elegí tu distancia</h2>
    <div class="distancias">
        <?php foreach ($distancias as $d): ?>
            <article>
                <?php if ($d->foto): ?><img class="foto" src="<?= Html::encode(ArchivoHelper::url($d->foto)) ?>" alt="Recorrido <?= Html::encode($d->nombre) ?>" loading="lazy"><?php endif ?>
                <b><?= Html::encode($d->nombre) ?></b>
                <h3><?= Html::encode($d->titulo) ?></h3>
                <p><?= nl2br(Html::encode($d->descripcion)) ?></p>
                <dl>
                    <?php if ($d->desnivel !== null): ?><div><dt>Desnivel</dt><dd>+<?= (int) $d->desnivel ?> m</dd></div><?php endif ?>
                    <?php foreach (array_filter([
                        'Recorrido' => $d->km ? str_replace('.', ',', (string) (float) $d->km) . ' km' : null,
                        'Desnivel −' => $d->desnivel_negativo ? "−{$d->desnivel_negativo} m" : null,
                        'Altura máx.' => $d->altura_maxima ? "{$d->altura_maxima} m" : null,
                        'Dificultad' => $d->dificultad,
                        'Tiempo límite' => $d->tiempo_limite,
                        'Edad mínima' => $d->edad_minima ? "{$d->edad_minima} años" : null,
                    ]) as $dato => $valor): ?>
                        <div><dt><?= $dato ?></dt><dd><?= Html::encode($valor) ?></dd></div>
                    <?php endforeach ?>
                    <div><dt>Largada</dt><dd><?= Html::encode($d->hora_largada ? $d->hora_largada . ' h' : 'A confirmar') ?></dd></div>
                </dl>
                <?php $extras = array_filter(['Largada y llegada' => $d->lugar_largada, 'Hidratación y asistencia' => $d->puestos, 'Material obligatorio' => $d->material, 'Premios' => $d->premios]); ?>
                <?php if ($extras): ?>
                    <details class="extra">
                        <summary>Más sobre este recorrido</summary>
                        <?php foreach ($extras as $titulo => $texto): ?><p><b class="rotulo"><?= $titulo ?></b><br><?= nl2br(Html::encode($texto)) ?></p><?php endforeach ?>
                    </details>
                <?php endif ?>
                <?php if ($d->fotos): ?>
                    <div class="circuito">
                        <?php foreach ($d->fotos as $foto): ?>
                            <a href="<?= Html::encode(ArchivoHelper::url($foto->archivo)) ?>" target="_blank"><img src="<?= Html::encode(ArchivoHelper::url($foto->archivo)) ?>" alt="Circuito <?= Html::encode($d->nombre) ?>" loading="lazy"></a>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
                <?php if ($d->link_recorrido || $d->gpx): ?>
                    <p class="descargas">
                        <?= $d->link_recorrido ? Html::a('Ver recorrido', $d->link_recorrido, ['target' => '_blank', 'rel' => 'noopener']) : '' ?>
                        <?= $d->gpx ? Html::a('Bajar GPX', ArchivoHelper::url($d->gpx), ['download' => "recorrido-{$d->nombre}.gpx"]) : '' ?>
                    </p>
                <?php endif ?>
                <?php if ($d->mapa): ?><p><?= Html::a('Ver mapa y altimetría', ArchivoHelper::url($d->mapa), ['class' => 'boton borde', 'target' => '_blank']) ?></p><?php endif ?>
            </article>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>

<?php if ($carrera->territorio_texto): ?>
<section id="lugar" class="lugar">
    <div class="contenedor dos">
        <div>
            <h2><?= Html::encode($carrera->territorio_titulo ?: 'El lugar') ?></h2>
            <p><?= nl2br(Html::encode($carrera->territorio_texto)) ?></p>
        </div>
        <img src="<?= Html::encode($territorio) ?>" alt="" loading="lazy">
    </div>
</section>
<?php endif ?>

<section id="info" class="contenedor">
    <h2>Info para corredores</h2>
    <?php foreach ($secciones as $s): ?>
        <details>
            <summary><?= Html::encode($s->titulo) ?></summary>
            <p><?= $s->texto ? nl2br(Html::encode($s->texto)) : 'Próximamente.' ?></p>
        </details>
    <?php endforeach ?>
    <?php foreach ([
        'cronograma' => 'Cronograma', 'retiro_kits' => 'Retiro de kits', 'como_llegar' => 'Cómo llegar', 'alojamiento' => 'Alojamiento y comida',
        'servicios' => 'Asistencia y seguro', 'premios' => 'Premios y categorías', 'devoluciones' => 'Devoluciones y suspensión',
    ] as $campo => $titulo): ?>
        <?php if ($carrera->$campo): ?>
            <details>
                <summary><?= $titulo ?></summary>
                <p><?= nl2br(Html::encode($carrera->$campo)) ?></p>
            </details>
        <?php endif ?>
    <?php endforeach ?>
    <p class="descargas">
        <?= $carrera->link_mapa ? Html::a('Cómo llegar (mapa)', $carrera->link_mapa, ['class' => 'boton borde', 'target' => '_blank', 'rel' => 'noopener']) : '' ?>
        <?= $carrera->link_resultados ? Html::a('Resultados', $carrera->link_resultados, ['class' => 'boton borde', 'target' => '_blank', 'rel' => 'noopener']) : '' ?>
        <?php foreach (['reglamento' => 'Reglamento', 'deslinde' => 'Deslinde', 'certificado' => 'Certificado médico'] as $campo => $texto): ?>
            <?= $carrera->$campo ? Html::a("$texto (PDF)", ArchivoHelper::url($carrera->$campo), ['class' => 'boton borde', 'target' => '_blank']) : '' ?>
        <?php endforeach ?>
    </p>
</section>

<?php if ($fotos): ?>
<section class="contenedor">
    <h2>Galería</h2>
    <div class="galeria">
        <?php foreach ($fotos as $f): ?>
            <a href="<?= Html::encode(ArchivoHelper::url($f->archivo)) ?>" target="_blank"><img src="<?= Html::encode(ArchivoHelper::url($f->archivo)) ?>" alt="<?= Html::encode($f->titulo) ?>" loading="lazy"></a>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>

<?php if ($agrupaciones): ?>
<section class="contenedor">
    <h2>Agrupaciones participantes</h2>
    <div class="agrupaciones">
        <?php foreach ($agrupaciones as $f): ?>
            <figure>
                <img src="<?= Html::encode(ArchivoHelper::url($f->archivo)) ?>" alt="" loading="lazy">
                <?php if ($f->titulo): ?><figcaption><?= Html::encode($f->titulo) ?></figcaption><?php endif ?>
            </figure>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>

<?php if ($sponsors): ?>
<section class="contenedor">
    <h2>Acompañan</h2>
    <div class="sponsors">
        <?php foreach ($sponsors as $f): ?><img src="<?= Html::encode(ArchivoHelper::url($f->archivo)) ?>" alt="<?= Html::encode($f->titulo) ?>" loading="lazy"><?php endforeach ?>
    </div>
</section>
<?php endif ?>

<footer id="contacto">
    <div class="contenedor">
        <h2>Nos vemos en la largada</h2>
        <p><?= $inscribite() ?></p>
        <p class="redes">
            <?php foreach (array_filter([
                'Instagram' => $carrera->instagram,
                'Facebook' => $carrera->facebook,
                'WhatsApp' => $whatsapp ? "https://wa.me/$whatsapp" : null,
                'Correo' => $carrera->email ? "mailto:{$carrera->email}" : null,
            ]) as $texto => $url): ?>
                <?= Html::a($texto, $url, ['target' => '_blank', 'rel' => 'noopener']) ?>
            <?php endforeach ?>
        </p>
        <?php if ($carrera->organizador): ?><p>Organiza <?= Html::encode($carrera->organizador) ?></p><?php endif ?>
        <p class="chico-texto"><?= Html::encode($carrera->nombre) ?> · <?= Html::a('Administrar', ['site/login']) ?></p>
        <p class="firma"><?= Html::a('&copy; G.E.R.M. Servicios En Informatica ' . date('Y'), 'https://germ1982.github.io/germweb/', ['target' => '_blank', 'rel' => 'noopener']) ?></p>
    </div>
</footer>

<script src="<?= Html::encode(Yii::getAlias('@web/js/portada.js')) ?>"></script>
<script>
(function () {
    var cuenta = document.querySelector('.cuenta');
    if (!cuenta) return;
    var meta = new Date(cuenta.dataset.fecha).getTime();
    function actualizar() {
        var s = Math.max(0, Math.floor((meta - Date.now()) / 1000));
        var v = {d: Math.floor(s / 86400), h: Math.floor(s / 3600) % 24, m: Math.floor(s / 60) % 60, s: s % 60};
        for (var u in v) cuenta.querySelector('[data-u="' + u + '"]').textContent = v[u];
    }
    actualizar();
    setInterval(actualizar, 1000);
})();
</script>
</body>
</html>
