<?php

namespace app\models;

use Yii;
use yii\base\Model;

class LoginForm extends Model
{
    public $username;
    public $password;

    private const MAX_INTENTOS = 5;

    public function rules()
    {
        return [
            [['username', 'password'], 'required'],
            ['password', 'validarClave'],
        ];
    }

    public function attributeLabels()
    {
        return ['username' => 'Usuario', 'password' => 'Contraseña'];
    }

    public function validarClave($atributo)
    {
        $clave = 'login-' . Yii::$app->request->userIP;
        $intentos = (int) Yii::$app->cache->get($clave);

        if ($intentos >= self::MAX_INTENTOS) {
            $this->addError($atributo, 'Demasiados intentos. Probá de nuevo en unos minutos.');
            return;
        }

        $usuario = Usuario::findOne(['username' => $this->username]);

        if ($usuario === null || !Yii::$app->security->validatePassword($this->password, $usuario->password_hash)) {
            Yii::$app->cache->set($clave, $intentos + 1, 600);
            $this->addError($atributo, 'Usuario o contraseña incorrectos.');
        }
    }

    public function login(): bool
    {
        return $this->validate() && Yii::$app->user->login(Usuario::findOne(['username' => $this->username]));
    }
}
