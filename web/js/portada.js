(function () {
    var quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Carrusel del banner de portada
    var fotos = document.querySelectorAll('.fondos div');
    if (fotos.length > 1 && !quieto) {
        var actual = 0;
        setInterval(function () {
            fotos[actual].classList.remove('activa');
            actual = (actual + 1) % fotos.length;
            fotos[actual].classList.add('activa');
        }, 5000);
    }

    // Rayos, como en el banner de Altura Running, con el color de la carrera
    var canvas = document.querySelector('canvas.rayos');
    if (!canvas || quieto) return;
    var ctx = canvas.getContext('2d'), color = canvas.dataset.color, rayos = [], espera = 30;

    function azar(min, max) { return Math.floor(Math.random() * (max - min + 1)) + min; }
    function medir() { canvas.width = canvas.clientWidth; canvas.height = canvas.clientHeight; }
    function crear(x, y, ramifica) {
        rayos.push({puntos: [{x: x, y: y}], ancho: azar(8, 30), alto: azar(10, 40), largo: azar(12, 35), ramifica: ramifica, nuevo: true});
    }

    function cuadro() {
        requestAnimationFrame(cuadro);
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        if (--espera <= 0) {
            var x = azar(canvas.width * .1, canvas.width * .9);
            for (var n = azar(1, 3); n > 0; n--) crear(x, 0, true);
            espera = azar(30, 100);
        }

        for (var i = rayos.length - 1; i >= 0; i--) {
            var r = rayos[i], fin = r.puntos[r.puntos.length - 1];
            r.puntos.push({x: fin.x + azar(-r.ancho / 2, r.ancho / 2), y: fin.y + azar(0, r.alto)});

            if (r.ramifica && azar(0, 12) === 0) {
                r.ramifica = false;
                crear(fin.x, fin.y, false);
            }
            if (r.nuevo) {
                ctx.globalAlpha = azar(4, 12) / 100;
                ctx.fillStyle = color;
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.globalAlpha = 1;
                r.nuevo = false;
            }

            ctx.strokeStyle = color;
            ctx.shadowColor = '#fff';
            ctx.shadowBlur = 25;
            ctx.lineWidth = azar(0, 30) === 0 ? azar(2, 5) : 1.5;
            ctx.beginPath();
            r.puntos.forEach(function (p) { ctx.lineTo(p.x, p.y); });
            ctx.stroke();
            ctx.shadowBlur = 0;

            if (r.puntos.length > r.largo) rayos.splice(i, 1);
        }
    }

    medir();
    window.addEventListener('resize', medir);
    cuadro();
})();