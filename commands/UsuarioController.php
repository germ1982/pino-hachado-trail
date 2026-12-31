<?php

namespace app\commands;

use Yii;
use app\models\Usuario;
use yii\console\Controller;
use yii\console\ExitCode;

class UsuarioController extends Controller
{
    /** php yii usuario/crear <usuario> <clave>. Si el usuario existe, le cambia la clave. */
    public function actionCrear(string $username, string $clave)
    {
        if (strlen($clave) < 8) {
            $this->stderr("La clave debe tener al menos 8 caracteres.\n");

            return ExitCode::USAGE;
        }

        $usuario = Usuario::findOne(['username' => $username]) ?? new Usuario(['username' => $username]);
        $usuario->password_hash = Yii::$app->security->generatePasswordHash($clave);
        $usuario->auth_key = Yii::$app->security->generateRandomString();
        $usuario->save(false);
        $this->stdout("Usuario '$username' listo.\n");

        return ExitCode::OK;
    }
}
