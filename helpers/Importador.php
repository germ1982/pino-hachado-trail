<?php

namespace app\helpers;

use app\models\Agrupacion;
use app\models\Distancia;
use app\models\Inscripcion;
use app\models\Pago;
use app\models\Persona;

/**
 * Carga un listado de inscriptos desde CSV, Excel (.xlsx) o JSON. Las columnas se reconocen
 * por el título. Quien ya está inscripto se saltea: nunca pisa lo cargado.
 */
class Importador
{
    private const MAXIMO = 3000;

    /** Campo => títulos que se aceptan (sin tildes, espacios ni signos). */
    private const TITULOS = [
        'apellido' => ['apellido', 'apellidos', 'lastname'],
        'nombre' => ['nombre', 'nombres', 'firstname'],
        'completo' => ['apellidoynombre', 'nombreyapellido', 'nombrecompleto', 'corredor', 'participante', 'atleta'],
        'dni' => ['dni', 'documento', 'nrodocumento', 'numerodedocumento', 'numerodocumento', 'doc'],
        'telefono' => ['telefono', 'celular', 'tel', 'whatsapp', 'movil'],
        'email' => ['email', 'mail', 'correo', 'correoelectronico'],
        'distancia' => ['distancia', 'categoria', 'carrera', 'recorrido', 'modalidad'],
        'grupo' => ['agrupacion', 'escuela', 'equipo', 'team', 'runningteam', 'grupo', 'club'],
        'fecha_nacimiento' => ['fechadenacimiento', 'fechanacimiento', 'nacimiento'],
        'sexo' => ['sexo', 'genero', 'sexoparalacategoria'],
        'localidad' => ['localidad', 'ciudad', 'procedencia'],
        'grupo_sanguineo' => ['gruposanguineo', 'sangre'],
        'obra_social' => ['obrasocial', 'seguro', 'obrasocialoseguro'],
        'emergencia_nombre' => ['contactodeemergencia', 'contactoemergencia', 'emergencia'],
        'emergencia_telefono' => ['telefonodeemergencia', 'telefonoemergencia'],
        'dorsal' => ['dorsal', 'numerodedorsal'],
        'talle' => ['talle', 'talleremera', 'tallederemera', 'remera'],
        'pagado' => ['pagado', 'monto', 'importe', 'montopagado', 'importepagado', 'pago'],
    ];

    /** Lee el archivo y devuelve las filas con los campos reconocidos. Lanza RuntimeException si no puede. */
    public static function leer(string $ruta, string $extension): array
    {
        $tabla = match (strtolower($extension)) {
            'csv', 'txt' => self::csv($ruta),
            'xlsx' => self::xlsx($ruta),
            'json' => self::json($ruta),
            default => throw new \RuntimeException('Subí un archivo .xlsx, .csv o .json. Si es un .xls viejo, guardalo como .xlsx.'),
        };

        $columnas = [];

        foreach (array_shift($tabla) ?? [] as $n => $titulo) {
            $clave = self::simple((string) $titulo);

            foreach (self::TITULOS as $campo => $nombres) {
                if (!isset($columnas[$campo]) && in_array($clave, $nombres, true)) {
                    $columnas[$campo] = $n;
                }
            }
        }

        // "Nombre" solo, sin columna de apellido, suele traer las dos cosas.
        if (!isset($columnas['apellido']) && !isset($columnas['completo']) && isset($columnas['nombre'])) {
            $columnas['completo'] = $columnas['nombre'];
            unset($columnas['nombre']);
        }

        if (!isset($columnas['apellido']) && !isset($columnas['completo'])) {
            throw new \RuntimeException('No encontré la columna de apellido o nombre. La primera fila tiene que tener los títulos.');
        }

        if (count($tabla) > self::MAXIMO) {
            throw new \RuntimeException('El listado es demasiado largo: partilo en archivos de hasta ' . self::MAXIMO . ' filas.');
        }

        $filas = [];

        foreach ($tabla as $celdas) {
            $f = [];

            foreach (array_keys(self::TITULOS) as $campo) {
                $f[$campo] = isset($columnas[$campo]) ? mb_substr(trim((string) ($celdas[$columnas[$campo]] ?? '')), 0, 120) : '';
            }

            if ($f['apellido'] === '' && $f['completo'] !== '') {
                // "Pérez, Ana" o, sin coma, la primera palabra como apellido
                $partes = str_contains($f['completo'], ',') ? explode(',', $f['completo'], 2) : explode(' ', $f['completo'], 2);
                $f['apellido'] = trim($partes[0]);
                $f['nombre'] = trim($partes[1] ?? '');
            }

            if ($f['apellido'] !== '') {
                $filas[] = $f;
            }
        }

        return $filas;
    }

    /**
     * Carga las filas. Con $guardar en false hace todo y lo deshace, para mostrar qué pasaría.
     * Devuelve ['nuevos' => [...], 'salteados' => [...], 'avisos' => [...]].
     */
    public static function cargar(array $filas, bool $guardar): array
    {
        $resultado = ['nuevos' => [], 'salteados' => [], 'avisos' => []];
        $distancias = [];

        foreach (Distancia::find()->all() as $d) {
            $distancias[self::distancia($d->nombre)] = $d;
        }

        $transaccion = Persona::getDb()->beginTransaction();

        try {
            foreach ($filas as $f) {
                $quien = trim("{$f['apellido']}, {$f['nombre']}", ', ');
                $dni = preg_replace('/[.\s]/', '', $f['dni']);
                $persona = $dni !== ''
                    ? Persona::findOne(['dni' => $dni])
                    : Persona::findOne(['apellido' => $f['apellido'], 'nombre' => $f['nombre'] ?: '-']);

                if ($persona && Inscripcion::findOne(['persona_id' => $persona->id])) {
                    $resultado['salteados'][] = "$quien: ya está inscripto";
                    continue;
                }

                if ($persona === null) {
                    $persona = new Persona();
                    $persona->setAttributes([
                        'apellido' => mb_substr($f['apellido'], 0, 60), 'nombre' => mb_substr($f['nombre'], 0, 60) ?: '-',
                        'dni' => $dni, 'telefono' => mb_substr($f['telefono'], 0, 30), 'email' => $f['email'],
                    ], false);

                    if (!$persona->validate()) {
                        // Un email mal escrito no deja afuera al corredor
                        if ($persona->hasErrors('email')) {
                            $resultado['avisos'][] = "$quien: email inválido, se carga sin email";
                            $persona->email = null;
                        }

                        if (!$persona->validate()) {
                            $resultado['salteados'][] = "$quien: " . implode(' ', $persona->getFirstErrors());
                            continue;
                        }
                    }

                    $persona->save(false);
                }

                $distancia = $distancias[self::distancia($f['distancia'])] ?? null;

                if ($distancia === null) {
                    $resultado['avisos'][] = "$quien: " . ($f['distancia'] === '' ? 'sin distancia' : "no existe la distancia «{$f['distancia']}»");
                }

                $inscripcion = new Inscripcion([
                    'persona_id' => $persona->id, 'distancia_id' => $distancia->id ?? null,
                    'agrupacion_id' => Agrupacion::idPorNombre($f['grupo']),
                    'fecha' => date('Y-m-d'), 'precio' => $distancia->precio ?? null,
                ]);
                // Datos opcionales: se toma cada uno solo si el valor sirve
                foreach (['dorsal', 'talle'] as $campo) {
                    self::opcional($inscripcion, $campo, $f[$campo]);
                }

                $inscripcion->save(false);

                foreach (array_keys(Persona::OPCIONALES) as $campo) {
                    if ($persona->$campo === null) {
                        self::opcional($persona, $campo, $campo === 'fecha_nacimiento' ? self::fecha($f[$campo]) : $f[$campo]);
                    }
                }

                $persona->save(false);
                if ($f['pagado'] !== '') {
                    $monto = self::monto($f['pagado']);

                    if ($monto > 0) {
                        (new Pago(['inscripcion_id' => $inscripcion->id, 'fecha' => date('Y-m-d'), 'monto' => $monto, 'nota' => 'Importado']))->save(false);
                    } elseif ($monto === null) {
                        $resultado['avisos'][] = "$quien: no entendí el pago «{$f['pagado']}», cargalo a mano";
                    }
                }

                $resultado['nuevos'][] = implode(' · ', array_filter([$quien, $distancia->nombre ?? '', $f['grupo']]));
            }

            $guardar ? $transaccion->commit() : $transaccion->rollBack();
        } catch (\Throwable $e) {
            $transaccion->rollBack();
            throw $e;
        }

        return $resultado;
    }

    private static function opcional(\yii\db\ActiveRecord $modelo, string $campo, string $valor): void
    {
        if ($valor === '') {
            return;
        }

        $def = $modelo::OPCIONALES[$campo];

        if ($def[1] === 'lista') {
            // "m", "masculino" o "l" valen igual que la opción de la lista
            foreach ($def[2] as $opcion) {
                if (mb_strtolower($valor) === mb_strtolower($opcion) || ($campo === 'sexo' && mb_strtolower($valor) === mb_strtolower(mb_substr($opcion, 0, 1)))) {
                    $modelo->$campo = $opcion;
                }
            }

            return;
        }

        $modelo->$campo = isset($def[2]) ? mb_substr($valor, 0, $def[2]) : $valor;
    }

    /** Acepta 31/12/1990, 1990-12-31 o el número con que Excel guarda las fechas. */
    private static function fecha(string $texto): string
    {
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $texto, $m)) {
            [, $d, $mes, $a] = $m;
        } elseif (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})#', $texto, $m)) {
            [, $a, $mes, $d] = $m;
        } elseif (ctype_digit($texto) && $texto > 1000 && $texto < 80000) {
            return gmdate('Y-m-d', ((int) $texto - 25569) * 86400);
        } else {
            return '';
        }

        return checkdate((int) $mes, (int) $d, (int) $a) ? sprintf('%04d-%02d-%02d', $a, $mes, $d) : '';
    }

    /** "$ 25.000,50" => 25000.5; null si no es un número. */
    public static function monto(string $texto): ?float
    {
        $t = str_replace(['$', ' ', "\u{00A0}"], '', $texto);

        if (str_contains($t, ',')) {
            $t = str_replace(['.', ','], ['', '.'], $t);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $t)) {
            $t = str_replace('.', '', $t);
        }

        return is_numeric($t) && $t >= 0 && $t < 1e10 ? (float) $t : null;
    }

    /** "15 K", "15km" y "15K" son la misma distancia. */
    private static function distancia(string $texto): string
    {
        $t = self::simple($texto);

        return preg_match('/^(\d+)(k|km|kms)?$/', $t, $m) ? $m[1] . 'k' : $t;
    }

    private static function simple(string $texto): string
    {
        $t = strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return preg_replace('/[^a-z0-9]/', '', $t);
    }

    private static function csv(string $ruta): array
    {
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($ruta));

        if (!mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252'); // CSV guardado por Excel
        }

        $primera = strtok($texto, "\n") ?: '';
        $cuenta = [';' => substr_count($primera, ';'), ',' => substr_count($primera, ','), "\t" => substr_count($primera, "\t")];
        arsort($cuenta);
        $memoria = fopen('php://temp', 'r+');
        fwrite($memoria, $texto);
        rewind($memoria);
        $filas = [];

        while (($f = fgetcsv($memoria, null, array_key_first($cuenta), '"', '')) !== false) {
            if ($f !== [null]) {
                $filas[] = $f;
            }
        }

        return $filas;
    }

    private static function json(string $ruta): array
    {
        $datos = json_decode((string) file_get_contents($ruta), true);

        // Acepta la lista directa o envuelta, como {"inscriptos": [...]}
        if (is_array($datos) && !array_is_list($datos)) {
            $listas = array_filter($datos, static fn ($v) => is_array($v) && array_is_list($v));
            $datos = reset($listas);
        }

        if (!is_array($datos) || !$datos || !is_array($datos[0])) {
            throw new \RuntimeException('El JSON tiene que ser una lista de inscriptos.');
        }

        $titulos = [];

        foreach ($datos as $fila) {
            $titulos += is_array($fila) ? array_flip(array_keys($fila)) : [];
        }

        $titulos = array_keys($titulos);
        $filas = [$titulos];

        foreach ($datos as $fila) {
            $filas[] = array_map(static fn ($t) => is_scalar($fila[$t] ?? null) ? (string) $fila[$t] : '', $titulos);
        }

        return $filas;
    }

    /** Primera hoja de un .xlsx, sin librerías: es un zip con XML adentro. */
    private static function xlsx(string $ruta): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($ruta) !== true) {
            throw new \RuntimeException('No se pudo abrir el Excel.');
        }

        $xml = static function (string $nombre) use ($zip): ?\SimpleXMLElement {
            $info = $zip->statName($nombre);

            if ($info === false) {
                return null;
            }

            if ($info['size'] > 20 * 1048576) {
                throw new \RuntimeException('El Excel es demasiado grande.');
            }

            return simplexml_load_string($zip->getFromName($nombre), \SimpleXMLElement::class, LIBXML_NONET) ?: null;
        };
        $texto = static function (\SimpleXMLElement $e): string {
            if (isset($e->t)) {
                return (string) $e->t;
            }

            $junto = '';

            foreach ($e->r as $r) {
                $junto .= (string) $r->t;
            }

            return $junto;
        };

        $compartidos = [];

        foreach ($xml('xl/sharedStrings.xml')?->si ?? [] as $si) {
            $compartidos[] = $texto($si);
        }

        $hoja = $xml('xl/worksheets/sheet1.xml') ?? throw new \RuntimeException('No encontré la primera hoja del Excel.');
        $filas = [];

        foreach ($hoja->sheetData->row as $row) {
            $fila = [];

            foreach ($row->c as $c) {
                $columna = 0;

                foreach (str_split(preg_replace('/\d/', '', (string) $c['r'])) as $letra) {
                    $columna = $columna * 26 + ord($letra) - 64;
                }

                $fila[$columna - 1] = match ((string) $c['t']) {
                    's' => $compartidos[(int) $c->v] ?? '',
                    'inlineStr' => $texto($c->is),
                    default => (string) $c->v,
                };
            }

            if (implode('', $fila) !== '') {
                $filas[] = $fila;
            }

            if (count($filas) > self::MAXIMO + 1) {
                break;
            }
        }

        $zip->close();

        return $filas;
    }
}
